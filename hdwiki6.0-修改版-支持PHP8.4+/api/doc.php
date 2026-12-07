<?php
/**
 * HDWiki 词条数据 API
 *
 * 仅提供两个接口，供外部站点远程调用：
 *   1. 读取词条  action=read   （按标题或 ID）
 *   2. 写入词条  action=write  （新建 or 更新）
 *
 * 全部请求使用密钥验证（HMAC-SHA256 签名或直接密钥）。
 * 不做增删改查之外的功能（无列表、无删除、无分类管理），保持精简。
 *
 * ── 调用方式 ────────────────────────────────────────────────
 * POST http://站点/api/doc.php
 *   action  : read | write        必填
 *   key     : 接口密钥            必填（也可用 signature 方式，见下）
 *   format  : json | xml          选填，默认 json
 *
 * 读取（action=read）
 *   title 或 did 二选一
 *
 * 写入（action=write）
 *   title    : 词条标题  必填
 *   content  : 词条正文  必填
 *   summary  : 摘要      选填，留空自动截取正文前 100 字
 *   tag      : 标签      选填，多个用英文逗号分隔
 *   category : 分类 ID   选填，新建时默认取最小分类
 *   visible  : 1 显示 / 0 待审  选填，默认 1
 *
 * ── 密钥方式 ────────────────────────────────────────────────
 * 方式一（简单）：直接传 key=你的密钥
 * 方式二（签名，推荐）：传 appid + timestamp + signature
 *   signature = hash_hmac('sha256', appid . timestamp . action, secret)
 *   允许时间偏差 300 秒，防重放
 *
 * 密钥配置见 api/apiconfig.php，或后台「全局 → API 接口」生成。
 */

/* ─────────────────── 引导：复用主站初始化 ─────────────────── */

if (!defined('IN_HDWIKI')) {
    define('IN_HDWIKI', TRUE);
}
if (!defined('HDWIKI_ROOT')) {
    define('HDWIKI_ROOT', dirname(__DIR__));
}

// 与 index.php 保持一致的 PHP 8 兼容层
if (!defined('MAGIC_QUOTES_GPC')) {
    define('MAGIC_QUOTES_GPC', false);
}
if (!function_exists('get_magic_quotes_gpc')) {
    function get_magic_quotes_gpc() { return false; }
}
if (!function_exists('get_magic_quotes_runtime')) {
    function get_magic_quotes_runtime() { return false; }
}
if (!function_exists('set_magic_quotes_runtime')) {
    function set_magic_quotes_runtime($n) { return false; }
}

error_reporting(0);
ini_set('display_errors', '0');

require_once HDWIKI_ROOT . '/config.php';
require_once HDWIKI_ROOT . '/lib/compat.php';
require_once HDWIKI_ROOT . '/lib/string.class.php';
require_once HDWIKI_ROOT . '/lib/hddb.class.php';
require_once HDWIKI_ROOT . '/lib/functions.php';   // htmlspecial_chars() 等工具函数

/* ─────────────────── API 主体 ─────────────────── */

class WikiDocApi
{
    /** @var hddb */
    private $db;

    /** @var array 接口配置 */
    private $conf;

    /** @var int */
    private $now;

    public function __construct()
    {
        $this->now = time();

        // 1) 先读取文件配置（作为兜底与默认值）
        $confFile = __DIR__ . '/apiconfig.php';
        $fileConf = is_file($confFile) ? require $confFile : array();
        if (!is_array($fileConf)) {
            $fileConf = array();
        }
        $this->conf = array_merge(array(
            'enabled'           => true,
            'secret'            => '',
            'appid'             => '',
            'max_skew'          => 300,
            'allow_unvisible'   => false,
            'allow_set_visible' => true,
            'list_max_limit'    => 200,
        ), $fileConf);

        if (!file_exists(HDWIKI_ROOT . '/data/install.lock')) {
            $this->fail('NOT_INSTALLED', '站点尚未安装');
        }

        $this->db = new hddb(DB_HOST, DB_USER, DB_PW, DB_NAME, DB_CHARSET);

        // 2) 数据库中的后台配置优先（后台「全局 → API 接口」可改）
        $this->loadDbConf();

        if (empty($this->conf['enabled'])) {
            $this->fail('API_DISABLED', '接口已关闭');
        }
        if (empty($this->conf['secret'])) {
            $this->fail('API_NOT_CONFIGURED', '密钥未设置，请在后台「全局 → API 接口」中配置');
        }
        // 拒绝使用默认占位符，避免部署时忘记修改导致接口裸奔
        if (strpos((string)$this->conf['secret'], 'CHANGE_ME') !== false) {
            $this->fail('API_NOT_CONFIGURED', '请在后台「全局 → API 接口」中把密钥改成你自己的随机密钥');
        }
        // 密钥过短也拒绝（建议 32 位十六进制以上）
        if (strlen((string)$this->conf['secret']) < 16) {
            $this->fail('API_NOT_CONFIGURED', '密钥长度不足，请至少使用 16 位随机字符');
        }
    }

    /**
     * 从 setting 表读取后台配置，覆盖文件配置
     * 涉及的 setting 项：api_enabled / api_secret / api_appid / api_max_skew / api_list_max_limit
     */
    private function loadDbConf()
    {
        $map = array(
            'api_enabled'        => 'enabled',
            'api_secret'         => 'secret',
            'api_appid'          => 'appid',
            'api_max_skew'       => 'max_skew',
            'api_list_max_limit' => 'list_max_limit',
        );
        $q = $this->db->query(
            "SELECT variable,value FROM " . DB_TABLEPRE . "setting
             WHERE variable IN ('" . implode("','", array_keys($map)) . "')"
        );
        while ($r = $this->db->fetch_array($q)) {
            $key = $map[$r['variable']];
            $val = $r['value'];
            switch ($key) {
                case 'enabled':
                    $this->conf['enabled'] = ($val === '1' || $val === 1 || $val === true);
                    break;
                case 'max_skew':
                case 'list_max_limit':
                    if (trim((string)$val) !== '') {
                        $this->conf[$key] = intval($val);
                    }
                    break;
                default:
                    // secret / appid 允许空字符串覆盖（后台清空=不使用）
                    $this->conf[$key] = (string)$val;
                    break;
            }
        }
    }

    /* ═════════════ 入口 ═════════════ */

    public function run()
    {
        $action = $this->param('action');
        if ($action === '') {
            $this->fail('MISSING_ACTION', '缺少 action 参数（read / list / write）');
        }

        $this->verifyKey($action);

        switch ($action) {
            case 'read':
                $this->doRead();
                break;
            case 'list':
                $this->doList();
                break;
            case 'write':
                $this->doWrite();
                break;
            default:
                $this->fail('INVALID_ACTION', '不支持的 action：' . $action . '（仅支持 read / list / write）');
        }
    }

    /* ═════════════ 密钥验证 ═════════════ */

    /**
     * 两种验证方式：
     *   A. 直接密钥：key=secret
     *   B. 签名：appid + timestamp + signature=HMAC-SHA256(appid.timestamp.action, secret)
     */
    private function verifyKey($action)
    {
        $secret = (string)$this->conf['secret'];

        // 方式 B：签名
        $signature = $this->param('signature');
        if ($signature !== '') {
            $appid     = $this->param('appid');
            $timestamp = $this->param('timestamp');

            if ($appid === '' || $timestamp === '') {
                $this->fail('AUTH_FAILED', '签名方式需要 appid 与 timestamp');
            }
            if (!ctype_digit((string)$timestamp)) {
                $this->fail('AUTH_FAILED', 'timestamp 必须为 Unix 时间戳');
            }

            $skew = isset($this->conf['max_skew']) ? intval($this->conf['max_skew']) : 300;
            if (abs($this->now - intval($timestamp)) > $skew) {
                $this->fail('AUTH_EXPIRED', '请求已过期（允许偏差 ' . $skew . ' 秒）');
            }

            $allowAppid = isset($this->conf['appid']) ? (string)$this->conf['appid'] : '';
            if ($allowAppid !== '' && !hash_equals($allowAppid, (string)$appid)) {
                $this->fail('AUTH_FAILED', 'appid 不匹配');
            }

            $expect = hash_hmac('sha256', $appid . $timestamp . $action, $secret);
            if (!hash_equals($expect, (string)$signature)) {
                $this->fail('AUTH_FAILED', '签名校验失败');
            }
            return;
        }

        // 方式 A：直接密钥
        $key = $this->param('key');
        if ($key === '') {
            $this->fail('AUTH_REQUIRED', '缺少 key 或 signature 参数');
        }
        if (!hash_equals($secret, (string)$key)) {
            $this->fail('AUTH_FAILED', '密钥错误');
        }
    }

    /* ═════════════ 接口 1：读取词条 ═════════════ */

    private function doRead()
    {
        $did   = intval($this->param('did'));
        $title = trim($this->param('title'));

        if ($did <= 0 && $title === '') {
            $this->fail('MISSING_PARAM', '需要提供 did 或 title');
        }

        if ($did > 0) {
            $doc = $this->fetchDoc('did', $did);
        } else {
            $doc = $this->fetchDoc('title', $title);
        }

        if (!$doc) {
            $this->fail('DOC_NOT_FOUND', '词条不存在');
        }

        if (intval($doc['visible']) !== 1 && empty($this->conf['allow_unvisible'])) {
            $this->fail('DOC_NOT_PUBLIC', '该词条尚未通过审核');
        }

        $categories = $this->fetchDocCategories($doc['did']);

        $this->ok(array(
            'did'        => intval($doc['did']),
            'title'      => $doc['title'],
            'content'    => $doc['content'],
            'summary'    => $doc['summary'],
            'tag'        => $doc['tag'],
            'author'     => $doc['author'],
            'cid'        => $categories ? $categories[0]['cid'] : 0,
            'categories' => $categories,
            'views'      => intval($doc['views']),
            'edits'      => intval($doc['edits']),
            'comments'   => intval($doc['comments']),
            'created'    => $this->fmtTime($doc['time']),
            'updated'    => $this->fmtTime($doc['lastedit']),
            'url'        => $this->docUrl($doc),
        ));
    }

    /* ═════════════ 接口 2：词条列表 ═════════════ */

    /**
     * 支持排序：views（浏览量）、time（添加时间）、lastedit（更新时间）、
     *          comments（评论量）、edits（编辑数）、did（ID）
     * 支持方向：desc（默认）/ asc
     * 支持分页：limit（最多取多少条，1-200）、page
     * 支持筛选：category（分类ID）、keyword（标题关键词）
     */
    private function doList()
    {
        // 允许排序的字段白名单（防 SQL 注入）
        $sortMap = array(
            'views'    => 'd.views',
            'time'     => 'd.time',
            'lastedit' => 'd.lastedit',
            'comments' => 'd.comments',
            'edits'    => 'd.edits',
            'did'      => 'd.did',
        );

        $sort = strtolower(trim($this->param('sort')));
        if ($sort === '') $sort = 'time';
        if (!isset($sortMap[$sort])) {
            $this->fail('INVALID_PARAM', 'sort 仅支持：' . implode(' / ', array_keys($sortMap)));
        }
        $orderField = $sortMap[$sort];

        $order = strtolower(trim($this->param('order')));
        $order = ($order === 'asc') ? 'ASC' : 'DESC';

        // 数量限制：默认 20，最多 200（防止一次拉全站）
        $maxLimit = isset($this->conf['list_max_limit']) ? intval($this->conf['list_max_limit']) : 200;
        if ($maxLimit < 1) $maxLimit = 200;

        $limit = intval($this->param('limit'));
        if ($limit <= 0) $limit = 20;
        if ($limit > $maxLimit) $limit = $maxLimit;

        $page = max(1, intval($this->param('page')));

        // 起始位置：支持 offset 直接指定（优先），否则按 page 计算
        $offset = $this->param('offset');
        if ($offset !== '' && ctype_digit((string)$offset)) {
            $start = intval($offset);
        } else {
            $start = ($page - 1) * $limit;
        }

        // 筛选条件
        $where = "d.visible='1'";
        $join  = '';

        $cid = intval($this->param('category'));
        if ($cid > 0) {
            $join = " INNER JOIN " . DB_TABLEPRE . "categorylink cl ON cl.did = d.did ";
            $where .= " AND cl.cid='" . $cid . "'";
        }

        $keyword = trim($this->param('keyword'));
        if ($keyword !== '') {
            $where .= " AND d.title LIKE '%" . $this->db->escape_string($keyword) . "%'";
        }

        // 总数
        $cntSql = "SELECT COUNT(*) AS num FROM " . DB_TABLEPRE . "doc d " . $join . " WHERE " . $where;
        if ($join !== '') {
            // 有关联表时需去重（一个词条可能关联同一分类仅一条，但保险处理）
            $cntSql = "SELECT COUNT(DISTINCT d.did) AS num FROM " . DB_TABLEPRE . "doc d " . $join . " WHERE " . $where;
        }
        $row = $this->db->fetch_array($this->db->query($cntSql));
        $total = $row ? intval($row['num']) : 0;

        // 取数据（列表不返回 content，避免响应过大）
        $sql = "SELECT d.did, d.title, d.summary, d.tag, d.author, d.time, d.lastedit,
                       d.views, d.edits, d.comments, d.visible
                FROM " . DB_TABLEPRE . "doc d " . $join . "
                WHERE " . $where . "
                ORDER BY " . $orderField . " " . $order . ", d.did DESC
                LIMIT " . intval($start) . ", " . intval($limit);
        $q = $this->db->query($sql);

        $items = array();
        while ($r = $this->db->fetch_array($q)) {
            $items[] = array(
                'did'      => intval($r['did']),
                'title'    => $r['title'],
                'summary'  => $r['summary'],
                'tag'      => $r['tag'],
                'author'   => $r['author'],
                'views'    => intval($r['views']),
                'edits'    => intval($r['edits']),
                'comments' => intval($r['comments']),
                'created'  => $this->fmtTime($r['time']),
                'updated'  => $this->fmtTime($r['lastedit']),
                'url'      => $this->docUrl($r),
            );
        }

        $this->ok(array(
            'total'    => $total,
            'page'     => $page,
            'limit'    => $limit,
            'offset'   => $start,
            'sort'     => $sort,
            'order'    => strtolower($order),
            'pages'    => $limit > 0 ? (int)ceil($total / $limit) : 0,
            'count'    => count($items),
            'items'    => $items,
        ));
    }

    /* ═════════════ 接口 3：写入词条 ═════════════ */

    private function doWrite()
    {
        if (strtoupper($_SERVER['REQUEST_METHOD']) !== 'POST') {
            $this->fail('METHOD_NOT_ALLOWED', 'write 接口必须使用 POST');
        }

        $title   = trim($this->param('title'));
        $content = $this->param('content');

        if ($title === '') {
            $this->fail('MISSING_PARAM', '缺少 title');
        }
        if (trim(strip_tags($content)) === '') {
            $this->fail('MISSING_PARAM', '缺少 content');
        }

        // 标题：去标签、限 80 字，与原站规则一致
        $title = hstring::substring(hstring::stripscript($title), 0, 80);
        if ($title === '') {
            $this->fail('INVALID_PARAM', '标题不合法');
        }

        $summary = trim($this->param('summary'));
        $tag     = trim($this->param('tag'));
        $cid     = intval($this->param('category'));
        $visible = $this->param('visible');
        $visible = ($visible === '') ? 1 : (intval($visible) === 1 ? 1 : 0);

        // 摘要：留空则取正文纯文本前 100 字
        if ($summary === '') {
            $plain = trim(preg_replace('/\s+/', ' ', strip_tags($content)));
            $summary = hstring::substring($plain, 0, 100);
        } else {
            $summary = hstring::substring(trim(strip_tags($summary)), 0, 250);
        }

        $tag = htmlspecial_chars(hstring::stripscript($tag));

        // 分类：未指定则取第一个分类
        if ($cid <= 0) {
            $row = $this->db->fetch_array($this->db->query(
                "SELECT cid FROM " . DB_TABLEPRE . "category ORDER BY displayorder ASC, cid ASC LIMIT 1"
            ));
            $cid = $row ? intval($row['cid']) : 0;
        } else {
            $chk = $this->db->fetch_array($this->db->query(
                "SELECT cid FROM " . DB_TABLEPRE . "category WHERE cid='" . $cid . "' LIMIT 1"
            ));
            if (!$chk) {
                $this->fail('INVALID_CATEGORY', '分类不存在：' . $cid);
            }
        }

        $exist = $this->fetchDoc('title', $title);
        $isNew = !$exist;

        // 作者：可指定，默认取站点管理员
        $author   = trim($this->param('author'));
        $authorid = 0;
        if ($author !== '') {
            $u = $this->db->fetch_array($this->db->query(
                "SELECT uid,username FROM " . DB_TABLEPRE . "user WHERE username='" . $this->db->escape_string($author) . "' LIMIT 1"
            ));
            if ($u) {
                $authorid = intval($u['uid']);
                $author   = $u['username'];
            } else {
                $author = '';
            }
        }
        if ($author === '') {
            $u = $this->db->fetch_array($this->db->query(
                "SELECT uid,username FROM " . DB_TABLEPRE . "user ORDER BY groupid DESC, uid ASC LIMIT 1"
            ));
            $author   = $u ? $u['username'] : 'admin';
            $authorid = $u ? intval($u['uid']) : 0;
        }

        $esc = function ($s) {
            return $this->db->escape_string($s);
        };

        $contentSql = $esc($content);
        $summarySql = $esc($summary);
        $tagSql     = $esc($tag);
        $titleSql   = $esc($title);
        $authorSql  = $esc($author);
        $letter     = hstring::getfirstletter($title);

        if ($isNew) {
            $sql = "INSERT INTO " . DB_TABLEPRE . "doc
                    (cid,letter,title,tag,summary,content,author,authorid,time,lastedit,lasteditor,lasteditorid,visible)
                    VALUES ('$cid','" . $esc($letter) . "','$titleSql','$tagSql','$summarySql','$contentSql',
                    '$authorSql','$authorid',{$this->now},{$this->now},'$authorSql','$authorid','$visible')";
            $this->db->query($sql);
            $did = intval($this->db->insert_id());

            if ($did <= 0) {
                $this->fail('DB_ERROR', '写入失败：' . $this->db->error());
            }
            $this->linkCategory($did, $cid);
        } else {
            $did = intval($exist['did']);
            $sql = "UPDATE " . DB_TABLEPRE . "doc SET
                    cid='$cid',
                    letter='" . $esc($letter) . "',
                    title='$titleSql',
                    tag='$tagSql',
                    summary='$summarySql',
                    content='$contentSql',
                    lastedit={$this->now},
                    lasteditor='$authorSql',
                    lasteditorid='$authorid',
                    edits=edits+1,
                    visible='$visible'
                    WHERE did='$did' LIMIT 1";
            $this->db->query($sql);

            // 分类变更：先清旧关联再写新关联
            $this->db->query("DELETE FROM " . DB_TABLEPRE . "categorylink WHERE did='$did'");
            $this->linkCategory($did, $cid);
        }

        // 维护分类词条计数
        $this->refreshCategoryCount($cid);

        $doc = $this->fetchDoc('did', $did);

        $this->ok(array(
            'did'      => $did,
            'title'    => $doc ? $doc['title'] : $title,
            'created'  => $isNew,
            'updated'  => !$isNew,
            'visible'  => $visible,
            'cid'      => $cid,
            'url'      => $doc ? $this->docUrl($doc) : '',
            'message'  => $isNew ? '词条创建成功' : '词条更新成功',
        ));
    }

    /* ═════════════ 数据辅助 ═════════════ */

    private function fetchDoc($field, $value)
    {
        if ($field === 'did') {
            $where = "did='" . intval($value) . "'";
        } else {
            $where = "title='" . $this->db->escape_string($value) . "'";
        }
        $q = $this->db->query("SELECT * FROM " . DB_TABLEPRE . "doc WHERE $where LIMIT 1");
        $r = $this->db->fetch_array($q);
        return $r ? $r : null;
    }

    private function fetchDocCategories($did)
    {
        $list = array();
        $q = $this->db->query(
            "SELECT c.cid,c.name FROM " . DB_TABLEPRE . "categorylink l
             INNER JOIN " . DB_TABLEPRE . "category c ON c.cid=l.cid
             WHERE l.did='" . intval($did) . "' ORDER BY c.displayorder ASC"
        );
        while ($r = $this->db->fetch_array($q)) {
            $list[] = array('cid' => intval($r['cid']), 'name' => $r['name']);
        }
        return $list;
    }

    private function linkCategory($did, $cid)
    {
        if ($cid <= 0) return;
        $this->db->query(
            "INSERT INTO " . DB_TABLEPRE . "categorylink (did,cid) VALUES ('" . intval($did) . "','" . intval($cid) . "')"
        );
    }

    private function refreshCategoryCount($cid)
    {
        if ($cid <= 0) return;
        $this->db->query(
            "UPDATE " . DB_TABLEPRE . "category
             SET docs=(SELECT COUNT(*) FROM " . DB_TABLEPRE . "categorylink WHERE cid='" . intval($cid) . "')
             WHERE cid='" . intval($cid) . "'"
        );
    }

    private function docUrl($doc)
    {
        $prefix = defined('WIKI_URL') ? rtrim(WIKI_URL, '/') : '';
        return $prefix . '/index.php?doc-view-' . intval($doc['did']);
    }

    private function fmtTime($ts)
    {
        $ts = intval($ts);
        return $ts > 0 ? date('Y-m-d H:i:s', $ts) : '';
    }

    /* ═════════════ 输入 / 输出 ═════════════ */

    private function param($name)
    {
        if (isset($_POST[$name])) return is_string($_POST[$name]) ? $_POST[$name] : '';
        if (isset($_GET[$name]))  return is_string($_GET[$name])  ? $_GET[$name]  : '';
        return '';
    }

    private function format()
    {
        $f = strtolower($this->param('format'));
        return $f === 'xml' ? 'xml' : 'json';
    }

    private function ok($data)
    {
        $this->send(array(
            'code'    => 0,
            'message' => 'ok',
            'data'    => $data,
        ));
    }

    private function fail($code, $message)
    {
        $this->send(array(
            'code'    => 1,
            'error'   => $code,
            'message' => $message,
            'data'    => null,
        ));
    }

    private function send($payload)
    {
        // 清除可能存在的输出缓冲，保证返回纯数据
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if ($this->format() === 'xml') {
            header('Content-Type: application/xml; charset=' . WIKI_CHARSET);
            echo '<?xml version="1.0" encoding="' . WIKI_CHARSET . '"?>' . "\n";
            echo "<response>\n" . $this->toXml($payload, 1) . "</response>\n";
        } else {
            header('Content-Type: application/json; charset=' . WIKI_CHARSET);
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        exit;
    }

    private function toXml($arr, $level = 0)
    {
        $pad = str_repeat('  ', $level);
        $out = '';
        foreach ($arr as $k => $v) {
            $tag = is_int($k) ? 'item' : preg_replace('/[^a-zA-Z0-9_\-]/', '', $k);
            if ($tag === '') $tag = 'item';
            if (is_array($v)) {
                $out .= $pad . '<' . $tag . ">\n" . $this->toXml($v, $level + 1) . $pad . '</' . $tag . ">\n";
            } else {
                $val = $v === null ? '' : (string)$v;
                $val = htmlspecialchars($val, ENT_QUOTES | ENT_XML1, WIKI_CHARSET);
                $out .= $pad . '<' . $tag . '>' . $val . '</' . $tag . ">\n";
            }
        }
        return $out;
    }
}

$api = new WikiDocApi();
$api->run();
