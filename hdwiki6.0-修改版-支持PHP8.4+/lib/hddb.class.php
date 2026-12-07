<?php
/**
 * HDWiki 数据库抽象层 - PHP 8.4 兼容版本
 *
 * 原始版本基于 mysql_* 扩展（PHP 7.0 已移除）。
 * 本版本基于 mysqli 重写，对外保持完全相同的 API，业务代码无需改动。
 *
 * 兼容要点：
 *  - 全部使用 mysqli_* 过程式接口，行为与原 mysql_* 一致
 *  - MYSQL_ASSOC 等常量已不存在，改用 MYSQLI_ASSOC
 *  - mysql_result() 无直接对应，用 mysqli_data_seek + fetch_row 模拟
 *  - mysql_escape_string() 已移除，统一用 mysqli_real_escape_string()
 *  - 连接与查询错误统一走 halt() / errorlog()
 */

// PHP 7+ 已不再提供 mysql_* 常量，这里做前置定义，避免业务代码引用时报错
if (!defined('MYSQL_ASSOC')) {
    define('MYSQL_ASSOC', MYSQLI_ASSOC);
}
if (!defined('MYSQL_NUM')) {
    define('MYSQL_NUM', MYSQLI_NUM);
}
if (!defined('MYSQL_BOTH')) {
    define('MYSQL_BOTH', MYSQLI_BOTH);
}

/*
 * 关键兼容点（PHP 8.1+）：
 * 自 PHP 8.1 起 mysqli 的默认错误模式变为 MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT，
 * 任何 SQL 失败都会抛出 mysqli_sql_exception，而不是像 mysql_* / 旧版 mysqli 那样返回 false。
 *
 * HDWiki 全站代码都建立在"失败返回 false + 手动检查"的假设上
 * （例如安装程序用 mysql_query() 探测表是否存在、用 mysql_error() 判断建表结果），
 * 一旦抛异常就会直接 500 中断，安装流程在第 4 步即崩溃。
 *
 * 因此这里显式关闭异常上报，恢复原有的"返回 false"语义。
 */
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

class hddb {

    /** @var mysqli|null 数据库连接 */
    var $mlink;

    /** @var bool 是否已成功连接 */
    var $connected = false;

    /**
     * 构造函数
     * 原为 PHP4 风格 hddb()，PHP 8 下类名方法不再作为构造函数，故改为 __construct
     */
    function __construct($dbhost, $dbuser, $dbpw, $dbname = '', $dbcharset = 'utf8', $pconnect = 0) {
        // mysqli 连接失败默认会抛 Warning 而非返回 false，用 @ 抑制并自行处理
        $this->mlink = @mysqli_connect($dbhost, $dbuser, $dbpw);

        if (!$this->mlink) {
            $this->halt('Can not connect to MySQL');
        }
        $this->connected = true;

        // ---- 字符集设置 ----
        // 原逻辑依赖 mysql_query("SET character_set_connection=...")，
        // 现改用 mysqli_set_charset()，这是唯一正确且能同步客户端转义行为的方式。
        if ('utf-8' == strtolower($dbcharset)) {
            $dbcharset = 'utf8';
        }
        if ($dbcharset) {
            // MySQL 5.7+ 对 utf8mb4 支持完善，但为兼容既有数据仍保持调用方传入的值
            if (!@mysqli_set_charset($this->mlink, $dbcharset)) {
                // 回退到 utf8，避免因不支持的字符集名导致连接不可用
                @mysqli_set_charset($this->mlink, 'utf8');
            }
        }

        // ---- SQL 模式 ----
        // 原代码强制 sql_mode=''（宽松模式）。迁移到 MySQL 5.7+
        // 若使用默认严格模式，大量历史 SQL 会报错（如空字符串插入 int 字段）。
        // 这里保持与原系统一致的行为，确保数据层兼容。
        @mysqli_query($this->mlink, "SET sql_mode=''");

        if ($dbname) {
            if (!@mysqli_select_db($this->mlink, $dbname)) {
                $this->halt('Can not select database `' . $dbname . '`');
            }
        }
    }

    function select_db($dbname) {
        return mysqli_select_db($this->mlink, $dbname);
    }

    function get_array($sql) {
        $list = array();
        $query = $this->query($sql);
        if (!$query) {
            return $list;
        }
        while ($row = $this->fetch_array($query)) {
            $list[] = $row;
        }
        return $list;
    }

    /**
     * 兼容原 mysql_fetch_array 的资源判断。
     * 原代码用 is_resource() 判断，PHP 8 中 mysqli_result 是对象，
     * is_resource() 恒为 false，导致所有查询结果为空 —— 这是极易遗漏的致命点。
     */
    function fetch_array($query, $result_type = MYSQLI_ASSOC) {
        if ($query instanceof mysqli_result) {
            return mysqli_fetch_array($query, $result_type);
        }
        return false;
    }

    function result_first($sql) {
        $query = $this->query($sql);
        return $this->result($query, 0);
    }

    function fetch_first($sql) {
        $query = $this->query($sql);
        return $this->fetch_array($query);
    }

    function fetch_by_field($table, $field, $value, $select_fields = '*') {
        $query = $this->query("SELECT $select_fields FROM " . DB_TABLEPRE . "$table WHERE $field='$value'");
        return $this->fetch_array($query);
    }

    function update_field($table, $field, $value, $where) {
        return $this->query("UPDATE " . DB_TABLEPRE . "$table SET $field='$value' WHERE $where");
    }

    function fetch_total($table, $where = '1') {
        return $this->result_first("SELECT COUNT(*) num FROM " . DB_TABLEPRE . "$table WHERE $where");
    }

    function query($sql, $type = 'SILENT') {
        global $mquerynum;
        if (!isset($mquerynum)) {
            $mquerynum = 0;
        }

        if ($type == 'UNBUFFERED' && function_exists('mysqli_query')) {
            $query = @mysqli_query($this->mlink, $sql, MYSQLI_USE_RESULT);
        } else {
            $query = @mysqli_query($this->mlink, $sql);
        }

        if (!$query && $type != 'SILENT') {
            $this->halt("MySQL Query Error", 'TRUE', $sql);
        }
        $mquerynum++;
        return $query;
    }

    function affected_rows() {
        return mysqli_affected_rows($this->mlink);
    }

    function error() {
        return $this->mlink ? mysqli_error($this->mlink) : mysqli_connect_error();
    }

    function errno() {
        return intval($this->mlink ? mysqli_errno($this->mlink) : mysqli_connect_errno());
    }

    /**
     * 模拟 mysql_result()：取结果集指定行、第一列的值。
     * PHP 7+ 无对应函数，用 data_seek + fetch_row 实现，并复位指针。
     */
    function result($query, $row) {
        if (!($query instanceof mysqli_result)) {
            return false;
        }
        if (!@mysqli_data_seek($query, $row)) {
            return false;
        }
        $rowdata = mysqli_fetch_row($query);
        // 复位指针，避免影响后续 fetch_array 遍历
        @mysqli_data_seek($query, 0);
        return $rowdata ? $rowdata[0] : false;
    }

    function num_rows($query) {
        if (!($query instanceof mysqli_result)) {
            return 0;
        }
        return mysqli_num_rows($query);
    }

    function num_fields($query) {
        if (!($query instanceof mysqli_result)) {
            return 0;
        }
        return mysqli_num_fields($query);
    }

    function free_result($query) {
        if ($query instanceof mysqli_result) {
            return mysqli_free_result($query);
        }
        return true;
    }

    function insert_id() {
        $id = mysqli_insert_id($this->mlink);
        return $id >= 0 ? $id : 0;
    }

    function fetch_row($query) {
        if ($query instanceof mysqli_result) {
            return mysqli_fetch_row($query);
        }
        return false;
    }

    /**
     * 模拟 mysql_fetch_field()。
     * mysqli 对应为 mysqli_fetch_field，同样返回对象。
     */
    function fetch_fields($query) {
        if ($query instanceof mysqli_result) {
            return mysqli_fetch_field($query);
        }
        return false;
    }

    function version() {
        return $this->mlink ? mysqli_get_server_info($this->mlink) : '0';
    }

    function close() {
        if ($this->mlink) {
            return mysqli_close($this->mlink);
        }
        return true;
    }

    /**
     * 转义字符串。替代已移除的 mysql_escape_string()。
     */
    function escape_string($str) {
        return mysqli_real_escape_string($this->mlink, $str);
    }

    function halt($msg, $debug = true, $sql = '') {
        @ini_set("date.timezone", "Asia/Shanghai");
        if ($debug) {
            $output = "<html>\n<head>\n";
            $output .= "<meta http-equiv=\"Content-Type\" content=\"text/html; charset=" . WIKI_CHARSET . "\">\n";
            $output .= "<title>$msg</title>\n";
            $output .= "</head>\n<body><table>";
            $output .= "<b>HDwiki Error Info</b><table><tr><td width='100px'><b>Message</b></td><td>$msg</td></tr>\n";
            $output .= "<tr><td><b>Time</b></td><td>" . date("Y-m-d H:i:s") . "<br /></td></tr>\n";
            $output .= "<tr><td><b>Script</b></td><td> " . ($_SERVER['PHP_SELF'] ?? '') . "<br /></td></tr>\n\n";
            $output .= "<tr><td><b>SQL</b></td><td> " . htmlspecial_chars($sql) . "<br />\n</td></tr><tr><td><b>Error</b></td><td>  " . $this->error() . "</td></tr><br />\n";
            $output .= "<tr><td><b>Errno.</b></td><td>  " . $this->errno() . "</td></tr></table>";
            $output .= "\n</body></html>";
            echo $output;
            exit();
        }
        $this->errorlog($msg, $sql);
    }

    function errorlog($msg, $sql) {
        $error = "<?php exit;?>" . "\t" . time() . "\t" . util::getip() . "\tMysql\t" . ($_SERVER['PHP_SELF'] ?? '') . "\t" . $this->errno() . "\t" . $this->error() . "\t$sql\n";
        file::forcemkdir(HDWIKI_ROOT . "/data/logs");
        $fp = @fopen(HDWIKI_ROOT . "/data/logs/" . date('Ym') . "_errorlog.php", "a");
        if ($fp) {
            @flock($fp, 2);
            @fwrite($fp, $error);
            @fclose($fp);
        }
    }

    function cond_handle($conditions) {
        if (empty($conditions)) return '1';
        if (is_string($conditions)) return $conditions;
        if (is_array($conditions)) {
            $return = '1';
            foreach ($conditions as $key => $val) {
                $return .= " AND `$key`='" . $this->escape_string(stripcslashes($val)) . "'";
            }
            return $return;
        }
        return '1';
    }
}
