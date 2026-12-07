# HDWiki 词条数据 API 使用说明

供外部站点远程**读取**或**写入**百科词条数据。只提供这两个接口，不含列表、删除、分类管理等功能。

- 接口地址：`http://你的域名/api/doc.php`
- 请求方式：`POST`（`write` 必须 POST，`read` 建议也用 POST）
- 返回格式：`JSON`（默认）或 `XML`（加 `format=xml`）

---

## 一、配置密钥

编辑 `api/apiconfig.php`：

```php
return array(
    'enabled' => true,                                    // 总开关
    'secret'  => '你的随机密钥',                            // 必填，至少 16 位
    'appid'   => '',                                      // 可选，用于签名方式
    'max_skew' => 300,                                    // 签名允许时间偏差（秒）
    'allow_unvisible' => false,                           // 是否允许读取未审核词条
    'allow_set_visible' => true,                          // 是否允许接口设置 visible
);
```

**生成密钥**（任选一种）：

```bash
# Linux / macOS
openssl rand -hex 24

# PHP
php -r "echo bin2hex(random_bytes(24));"
```

> 当前已预生成一个可用密钥（见 `api/apiconfig.php` 的 `secret` 字段），可以直接用，也可以换掉。

> ⚠️ 若 `secret` 仍是 `CHANGE_ME...` 占位符或少于 16 位，接口会直接拒绝所有请求（防部署忘改）。

---

## 二、认证方式

### 方式一：直接密钥（简单）

所有请求带上 `key=你的密钥`。

```
key=37b9a4611339c629273048ba197bcf80de903dd13a2588d2
```

### 方式二：HMAC 签名（推荐，防篡改防重放）

请求带 `appid`、`timestamp`、`signature` 三个参数：

```
signature = hash_hmac('sha256', appid + timestamp + action, secret)
```

- `timestamp` 为 Unix 秒级时间戳，与服务端偏差超过 `max_skew`（默认 300 秒）即拒绝
- 若 `apiconfig.php` 里的 `appid` 非空，则请求的 `appid` 必须与之一致

PHP 示例：

```php
$appid = 'site-a';
$ts    = time();
$action = 'read';
$secret = '你的密钥';
$sign = hash_hmac('sha256', $appid . $ts . $action, $secret);
```

---

## 三、接口 1：读取词条

### 请求参数

| 参数 | 必填 | 说明 |
|------|------|------|
| `action` | 是 | 固定 `read` |
| `did` | 二选一 | 词条 ID |
| `title` | 二选一 | 词条标题（精确匹配） |
| `key` | 见认证 | 直接密钥方式 |
| `format` | 否 | `json`（默认）/ `xml` |

### 示例

```bash
curl -X POST http://127.0.0.1:8085/api/doc.php \
  -d "action=read" \
  -d "title=wiki与Blog" \
  -d "key=你的密钥"
```

### 返回

```json
{
  "code": 0,
  "message": "ok",
  "data": {
    "did": 23,
    "title": "wiki与Blog",
    "content": "<P>Wiki与Blog有哪些区别？</P>...",
    "summary": "Wiki与Blog有哪些区别？",
    "tag": "",
    "author": "admin",
    "cid": 4,
    "categories": [
      { "cid": 4, "name": "wik相关" }
    ],
    "views": 81,
    "edits": 0,
    "comments": 0,
    "created": "2010-07-30 06:57:03",
    "updated": "2010-07-30 06:57:03",
    "url": "http://hdwiki:8085/index.php?doc-view-23"
  }
}
```

---


---

## 四、接口 2：获取词条列表

支持**分页**、**每页条数**、**多维度排序**、**分类/关键词筛选**。

### 请求参数

| 参数 | 必填 | 说明 |
|------|------|------|
| `action` | 是 | 固定 `list` |
| `page` | 否 | 第几页，从 1 开始，默认 1 |
| `limit` | 否 | 每页多少条，默认 20，上限见后台设置（默认 200） |
| `offset` | 否 | 起始位置，从 0 开始。填写时**优先于 page** |
| `sort` | 否 | 排序维度，见下表，默认 `time` |
| `order` | 否 | `desc` 降序（默认）/ `asc` 升序 |
| `category` | 否 | 分类 ID，筛选某个分类下的词条 |
| `keyword` | 否 | 标题关键词，模糊匹配 |
| `key` | 见认证 | 直接密钥方式 |
| `format` | 否 | `json` / `xml` |

### 支持的排序维度（sort）

| 值 | 含义 |
|----|------|
| `time` | 添加时间（默认） |
| `views` | 浏览量 |
| `comments` | 评论数 |
| `edits` | 编辑次数 |
| `lastedit` | 最后更新时间 |
| `did` | 词条 ID |

### 示例

```bash
# 第 1 页，每页 5 条，按浏览量降序
curl -X POST http://你的域名/api/doc.php \
  -d "action=list" \
  -d "page=1" \
  -d "limit=5" \
  -d "sort=views" \
  -d "order=desc" \
  -d "key=你的密钥"

# 第 3 页，每页 10 条，按添加时间倒序
curl -X POST http://你的域名/api/doc.php \
  -d "action=list" -d "page=3" -d "limit=10" -d "sort=time" -d "key=你的密钥"

# 某分类下按评论数排序
curl -X POST http://你的域名/api/doc.php \
  -d "action=list" -d "category=12" -d "sort=comments" -d "key=你的密钥"
```

### 返回

```json
{
  "code": 0,
  "message": "ok",
  "data": {
    "total": 33,        // 符合条件的总条数
    "page": 1,          // 当前页
    "limit": 5,         // 每页条数
    "offset": 0,        // 当前起始位置
    "pages": 7,         // 总页数
    "sort": "views",    // 实际使用的排序维度
    "order": "desc",    // 实际使用的排序方向
    "count": 5,         // 本次返回条数
    "items": [
      {
        "did": 37,
        "title": "词条名称总则",
        "summary": "...",
        "tag": "",
        "author": "admin",
        "views": 188,
        "edits": 2,
        "comments": 0,
        "created": "2010-08-01 05:07:52",
        "updated": "2010-08-01 05:07:52",
        "url": "http://你的域名/index.php?doc-view-37"
      }
    ]
  }
}
```

> 列表接口**不返回 content 正文**，避免响应体过大。需要正文请用 `action=read` 按 did 单独取。

### 翻页写法（PHP 示例）

```php
$page = 1;
$all  = [];
do {
    $r = wikiApi([
        'action' => 'list',
        'page'   => $page,
        'limit'  => 50,
        'sort'   => 'time',
        'order'  => 'desc',
    ]);
    if ($r['code'] !== 0) break;
    $all  = array_merge($all, $r['data']['items']);
    $totalPages = $r['data']['pages'];
    $page++;
} while ($page <= $totalPages);
```


---

## 五、接口 3：写入词条

按标题判断：**不存在则新建，存在则更新**。

### 请求参数

| 参数 | 必填 | 说明 |
|------|------|------|
| `action` | 是 | 固定 `write` |
| `title` | 是 | 词条标题，最长 80 字 |
| `content` | 是 | 词条正文，支持 HTML |
| `summary` | 否 | 摘要，留空自动取正文纯文本前 100 字 |
| `tag` | 否 | 标签，多个用英文逗号分隔 |
| `category` | 否 | 分类 ID；不传则用排序最靠前的分类 |
| `visible` | 否 | `1` 显示（默认）/ `0` 待审核 |
| `author` | 否 | 指定作者用户名；不传则用站点管理员 |
| `key` | 见认证 | 直接密钥方式 |
| `format` | 否 | `json` / `xml` |

### 示例

```bash
curl -X POST http://127.0.0.1:8085/api/doc.php \
  --data-urlencode "action=write" \
  --data-urlencode "title=测试词条" \
  --data-urlencode "content=<p>这是正文内容</p>" \
  --data-urlencode "tag=标签1,标签2" \
  --data-urlencode "category=1" \
  --data-urlencode "key=你的密钥"
```

### 返回

```json
{
  "code": 0,
  "message": "ok",
  "data": {
    "did": 78,
    "title": "测试词条",
    "created": true,
    "updated": false,
    "visible": 1,
    "cid": 1,
    "url": "http://hdwiki:8085/index.php?doc-view-78",
    "message": "词条创建成功"
  }
}
```

---

## 六、错误码

| code | error | 含义 |
|------|-------|------|
| 0 | — | 成功 |
| 1 | `AUTH_REQUIRED` | 缺少 key / signature |
| 1 | `AUTH_FAILED` | 密钥错误、签名错误、appid 不匹配 |
| 1 | `AUTH_EXPIRED` | 签名时间戳超出允许偏差 |
| 1 | `API_NOT_CONFIGURED` | 未配置密钥，或仍在用占位符 |
| 1 | `API_DISABLED` | 接口已关闭（`enabled=false`） |
| 1 | `MISSING_ACTION` | 缺少 action |
| 1 | `INVALID_ACTION` | action 不是 read / write |
| 1 | `MISSING_PARAM` | 缺少必填参数 |
| 1 | `INVALID_PARAM` | 参数不合法 |
| 1 | `INVALID_CATEGORY` | 指定的分类不存在 |
| 1 | `METHOD_NOT_ALLOWED` | write 用了 GET |
| 1 | `DOC_NOT_FOUND` | 词条不存在 |
| 1 | `DOC_NOT_PUBLIC` | 词条未审核通过（且未开启 allow_unvisible） |
| 1 | `DB_ERROR` | 数据库写入失败 |

---

## 七、安全说明

1. **密钥保护**：`api/apiconfig.php` 含明文密钥，生产环境建议设文件权限 `600`
2. **建议使用签名方式**：直接密钥方式一旦泄露即可长期使用；签名方式带时间戳，泄露后影响时间窗有限
3. **建议走 HTTPS**：密钥在传输中明文，HTTP 下可被抓包
4. **不支持删除**：接口刻意不提供删除功能，避免误操作
5. **写入会覆盖**：`write` 对已存在词条是**整篇覆盖**正文，不是追加

---

## 八、自测脚本

```bash
php .workbuddy/tools/api_test.php http://127.0.0.1:8085
```

覆盖 15 项：密钥验证（3）、签名验证（2）、读取（4）、写入（4）、安全边界（2）。

---

## 九、调用示例（PHP）

```php
function wikiApi($params) {
    $params['key'] = '你的密钥';
    $ch = curl_init('http://你的域名/api/doc.php');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_TIMEOUT        => 20,
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true);
}

// 读取
$r = wikiApi(['action' => 'read', 'title' => '测试词条']);
if ($r['code'] === 0) {
    echo $r['data']['content'];
}

// 写入
$r = wikiApi([
    'action'  => 'write',
    'title'   => '测试词条',
    'content' => '<p>正文</p>',
    'tag'     => '标签1,标签2',
]);
if ($r['code'] === 0) {
    echo $r['data']['created'] ? '新建成功' : '更新成功';
}
```
