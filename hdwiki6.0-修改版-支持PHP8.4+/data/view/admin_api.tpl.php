<?php if(!defined('HDWIKI_ROOT')) exit('Access Denied');?>
<?php include $this->gettpl('admin_header');?>
<p class="map">全局：API 接口</p>
<p class="sec_nav">基本设置：<a href="index.php?admin_setting-base"><span>站点设置</span></a> <a href="index.php?admin_setting-sec"><span>扩展设置</span></a> <a href="index.php?admin_setting-index"><span>内容设置</span></a> <a href="index.php?admin_setting-api" class="on"><span>API 接口</span></a></p>

<h3 class="col-h3">词条数据 API</h3>
<div class="col-p f-14" style="line-height:22px;padding:8px 0;">
  供外部站点远程读取、列表查询、写入百科词条。所有请求需密钥验证。
</div>

<?php if($apinewkey) { ?>
<div style="border:1px solid #f0c36d;background:#fcf8e3;padding:10px 14px;margin-bottom:12px;line-height:22px;">
  <strong>已生成新密钥（尚未保存）：</strong><br />
  <code style="background:#fff;padding:4px 8px;border:1px solid #ddd;display:inline-block;margin:6px 0;"><?php echo $apinewkey?></code><br />
  请点击下方「保存设置」使之生效。保存后本页只显示打码版本。
</div>
<?php } ?>

<h4 style="margin:16px 0 8px;">一、接口状态自检</h4>
<table class="table" style="width:auto;min-width:600px;">
  <?php foreach((array)$apicheck as $item) {?>
  <tr>
    <td style="width:220px;"><?php echo $item['name']?></td>
    <td style="width:80px;">
      <?php if($item['ok']) { ?><span style="color:#0a0;">正常</span><?php } else { ?><span style="color:#c00;">异常</span><?php } ?>
    </td>
    <td><?php echo $item['tip']?></td>
  </tr>
  <?php } ?>
</table>

<h4 style="margin:20px 0 8px;">二、接口设置</h4>
<form method="POST" action="index.php?admin_setting-api">
  <table class="table" style="width:auto;min-width:760px;">
    <tr>
      <td style="width:200px;">接口开关</td>
      <td>
        <label><input type="radio" name="api_enabled" value="1" <?php if($apiconf['enabled']) { ?>checked<?php } ?> /> 开启</label>
        &nbsp;&nbsp;
        <label><input type="radio" name="api_enabled" value="0" <?php if(!$apiconf['enabled']) { ?>checked<?php } ?> /> 关闭</label>
        <div class="gray9" style="margin-top:4px;">关闭后外部所有请求都会返回 API_DISABLED</div>
      </td>
    </tr>
    <tr>
      <td>接口密钥</td>
      <td>
        <input type="text" name="api_secret" class="inp_txt" style="width:420px;" value="{<?php echo $apinewkey?> ? <?php echo $apinewkey?> : <?php echo $apiconf['secret']?>}" />
        <a href="index.php?admin_setting-api-genkey" class="m-lr10">随机生成</a>
        <div class="gray9" style="margin-top:4px;">
          至少 16 位，建议 32 位以上。当前生效：<code><?php echo $apimasked?></code>
          <?php if(!$apiconf['secret']) { ?><span style="color:#c00;">（未设置，接口无法使用）</span><?php } ?>
        </div>
      </td>
    </tr>
    <tr>
      <td>appid（可选）</td>
      <td>
        <input type="text" name="api_appid" class="inp_txt" style="width:420px;" value="<?php echo $apiconf['appid']?>" />
        <div class="gray9" style="margin-top:4px;">使用签名方式调用时，若此处填写，则请求的 appid 必须与之一致。留空则不校验</div>
      </td>
    </tr>
    <tr>
      <td>签名有效期（秒）</td>
      <td>
        <input type="text" name="api_max_skew" class="inp_txt" style="width:100px;" value="<?php echo $apiconf['max_skew']?>" />
        <div class="gray9" style="margin-top:4px;">签名方式允许的时间偏差，超出则拒绝（防重放）。范围 30-3600，默认 300</div>
      </td>
    </tr>
    <tr>
      <td>列表单次最多条数</td>
      <td>
        <input type="text" name="api_list_max_limit" class="inp_txt" style="width:100px;" value="<?php echo $apiconf['list_max_limit']?>" />
        <div class="gray9" style="margin-top:4px;">list 接口 limit 参数的上限，超出按此值截断。范围 1-500，默认 200</div>
      </td>
    </tr>
    <tr>
      <td colspan="2">
        <input class="inp_btn" type="submit" name="apisubmit" value="保存设置" />
      </td>
    </tr>
  </table>
</form>

<h4 style="margin:24px 0 8px;">三、接口地址</h4>
<table class="table" style="width:auto;min-width:760px;">
  <tr>
    <td style="width:200px;">接口入口</td>
    <td><code style="background:#f5f5f5;padding:4px 8px;"><?php echo $apiurl?></code> <span class="gray9">（POST 请求）</span></td>
  </tr>
</table>

<h4 style="margin:24px 0 8px;">四、接口调用说明</h4>

<div style="border:1px solid #ddd;padding:0;margin-bottom:16px;">
  <div style="background:#f5f5f5;padding:8px 14px;font-weight:bold;">1. 读取单个词条 &nbsp;<span class="gray9" style="font-weight:normal;">action=read</span></div>
  <div style="padding:12px 14px;">
    <table class="table" style="width:auto;">
      <tr><td style="width:120px;">did</td><td>词条 ID（与 title 二选一）</td></tr>
      <tr><td>title</td><td>词条标题，精确匹配（与 did 二选一）</td></tr>
    </table>
    <div style="margin-top:10px;"><strong>curl 示例</strong></div>
    <pre style="background:#f7f7f7;border:1px solid #e5e5e5;padding:10px;overflow:auto;font-size:12px;line-height:18px;">curl -X POST <?php echo $apiurl?> \
  -d "action=read" \
  -d "title=词条标题" \
  -d "key=你的密钥"</pre>
    <div style="margin-top:8px;"><strong>PHP 示例</strong></div>
    <pre style="background:#f7f7f7;border:1px solid #e5e5e5;padding:10px;overflow:auto;font-size:12px;line-height:18px;"><?php echo $ch?> = curl_init('<?php echo $apiurl?>');
curl_setopt_array(<?php echo $ch?>, [
    CURLOPT_RETURNTRANSFER =&gt; true,
    CURLOPT_POST           =&gt; true,
    CURLOPT_POSTFIELDS     =&gt; http_build_query([
        'action' =&gt; 'read',
        'title'  =&gt; '词条标题',
        'key'    =&gt; '你的密钥',
    ]),
]);
<?php echo $res?> = json_decode(curl_exec(<?php echo $ch?>), true);
if (<?php echo $res['code']?> === 0) {
    echo <?php echo $res['data']['content']?>;
}</pre>
  </div>
</div>

<div style="border:1px solid #ddd;padding:0;margin-bottom:16px;">
  <div style="background:#f5f5f5;padding:8px 14px;font-weight:bold;">2. 获取词条列表 &nbsp;<span class="gray9" style="font-weight:normal;">action=list</span></div>
  <div style="padding:12px 14px;">
    <table class="table" style="width:auto;">
      <tr><td style="width:120px;">sort</td><td>排序字段：<code>views</code> 浏览量 / <code>time</code> 添加时间 / <code>lastedit</code> 更新时间 / <code>comments</code> 评论量 / <code>edits</code> 编辑数 / <code>did</code> ID。默认 <code>time</code></td></tr>
      <tr><td>order</td><td><code>desc</code> 降序（默认）/ <code>asc</code> 升序</td></tr>
      <tr><td>limit</td><td>本次获取条数，默认 20，上限 <?php echo $apiconf['list_max_limit']?> 条</td></tr>
      <tr><td>page</td><td>页码，从 1 开始（与 offset 二选一）</td></tr>
      <tr><td>offset</td><td>起始位置，从 0 开始（优先于 page）</td></tr>
      <tr><td>category</td><td>分类 ID，可选，用于筛选某个分类下的词条</td></tr>
      <tr><td>keyword</td><td>标题关键词，可选，模糊匹配</td></tr>
    </table>
    <div style="margin-top:10px;"><strong>curl 示例（按浏览量取前 10 条）</strong></div>
    <pre style="background:#f7f7f7;border:1px solid #e5e5e5;padding:10px;overflow:auto;font-size:12px;line-height:18px;">curl -X POST <?php echo $apiurl?> \
  -d "action=list" \
  -d "sort=views" \
  -d "order=desc" \
  -d "limit=10" \
  -d "key=你的密钥"</pre>
    <div class="gray9" style="margin-top:8px;">返回包含 total（总条数）、page、limit、pages（总页数）、count（本次条数）、items（词条摘要数组）</div>
  </div>
</div>

<div style="border:1px solid #ddd;padding:0;margin-bottom:16px;">
  <div style="background:#f5f5f5;padding:8px 14px;font-weight:bold;">3. 写入词条 &nbsp;<span class="gray9" style="font-weight:normal;">action=write（必须 POST）</span></div>
  <div style="padding:12px 14px;">
    <table class="table" style="width:auto;">
      <tr><td style="width:120px;">title</td><td><strong>必填</strong>，词条标题。按标题判断：不存在则新建，存在则更新</td></tr>
      <tr><td>content</td><td><strong>必填</strong>，词条正文，支持 HTML</td></tr>
      <tr><td>summary</td><td>摘要，留空自动取正文前 100 字</td></tr>
      <tr><td>tag</td><td>标签，多个用英文逗号分隔</td></tr>
      <tr><td>category</td><td>分类 ID，不填则用排序最靠前的分类</td></tr>
      <tr><td>visible</td><td>1 显示（默认）/ 0 待审核</td></tr>
      <tr><td>author</td><td>指定作者用户名，不填则用站点管理员</td></tr>
    </table>
    <div style="margin-top:10px;"><strong>curl 示例</strong></div>
    <pre style="background:#f7f7f7;border:1px solid #e5e5e5;padding:10px;overflow:auto;font-size:12px;line-height:18px;">curl -X POST <?php echo $apiurl?> \
  --data-urlencode "action=write" \
  --data-urlencode "title=测试词条" \
  --data-urlencode "content=&lt;p&gt;正文内容&lt;/p&gt;" \
  --data-urlencode "tag=标签1,标签2" \
  --data-urlencode "category=1" \
  --data-urlencode "key=你的密钥"</pre>
  </div>
</div>

<div style="border:1px solid #ddd;padding:0;margin-bottom:16px;">
  <div style="background:#f5f5f5;padding:8px 14px;font-weight:bold;">4. 签名方式调用（推荐，防重放）</div>
  <div style="padding:12px 14px;">
    <div style="line-height:22px;">
      不使用 <code>key</code> 参数，改为传 <code>appid</code>、<code>timestamp</code>、<code>signature</code>：<br />
      <code>signature = hash_hmac('sha256', appid + timestamp + action, 密钥)</code><br />
      时间偏差超过「签名有效期」即拒绝。
    </div>
    <pre style="background:#f7f7f7;border:1px solid #e5e5e5;padding:10px;overflow:auto;font-size:12px;line-height:18px;"><?php echo $appid?>  = '你的appid';
<?php echo $ts?>     = time();
<?php echo $action?> = 'read';
<?php echo $secret?> = '你的密钥';
<?php echo $sign?>   = hash_hmac('sha256', <?php echo $appid?> . <?php echo $ts?> . <?php echo $action?>, <?php echo $secret?>);

// 请求时带：appid=<?php echo $appid?> &amp; timestamp=<?php echo $ts?> &amp; signature=<?php echo $sign?></pre>
  </div>
</div>

<h4 style="margin:24px 0 8px;">五、返回格式与错误码</h4>
<table class="table" style="width:auto;min-width:600px;">
  <tr><td style="width:200px;">成功</td><td><code>{"code":0,"message":"ok","data":{...}}</code></td></tr>
  <tr><td>失败</td><td><code>{"code":1,"error":"AUTH_FAILED","message":"...","data":null}</code></td></tr>
  <tr><td>XML 格式</td><td>请求加 <code>format=xml</code></td></tr>
</table>
<table class="table" style="width:auto;min-width:600px;margin-top:10px;">
  <tr><th style="width:220px;">error</th><th>含义</th></tr>
  <tr><td>AUTH_REQUIRED</td><td>缺少 key / signature</td></tr>
  <tr><td>AUTH_FAILED</td><td>密钥错误、签名错误、appid 不匹配</td></tr>
  <tr><td>AUTH_EXPIRED</td><td>签名时间戳超出允许偏差</td></tr>
  <tr><td>API_DISABLED</td><td>接口已关闭</td></tr>
  <tr><td>API_NOT_CONFIGURED</td><td>未配置密钥或密钥不合规</td></tr>
  <tr><td>INVALID_PARAM</td><td>参数不合法（如 sort 值不在白名单）</td></tr>
  <tr><td>INVALID_CATEGORY</td><td>指定的分类不存在</td></tr>
  <tr><td>METHOD_NOT_ALLOWED</td><td>write 用了 GET</td></tr>
  <tr><td>DOC_NOT_FOUND</td><td>词条不存在</td></tr>
  <tr><td>DOC_NOT_PUBLIC</td><td>词条未审核通过</td></tr>
  <tr><td>DB_ERROR</td><td>数据库写入失败</td></tr>
</table>

<div class="col-p gray9 f-12" style="margin-top:20px;line-height:20px;">
  提示：完整的调用文档见 <code>api/README.md</code>。生产环境建议走 HTTPS，并把 <code>api/apiconfig.php</code> 权限设为 600。
</div>

<?php include $this->gettpl('admin_footer');?>
