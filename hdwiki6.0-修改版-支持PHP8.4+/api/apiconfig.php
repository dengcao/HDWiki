<?php
/**
 * HDWiki 词条 API 配置
 *
 * ⚠️ 此文件包含密钥，请勿提交到公开仓库。
 * ⚠️ 生产环境建议把文件权限设为 600（仅 Web 进程可读）。
 *
 * 修改配置后立即生效，无需重启。
 */

return array(

    // 总开关。false = 接口完全关闭（返回 API_DISABLED）
    'enabled' => true,

    // 密钥（必填，请改成你自己的随机字符串，建议 32 位以上）
    // 生成方式：
    //   Linux/macOS:  openssl rand -hex 32
    //   PHP:          php -r "echo bin2hex(random_bytes(32));"
    'secret'  => '37b9a4611339c629273048ba197bcf80de903dd13a2588d2',

    // 可选：指定 appid。留空则不校验 appid（仅校验签名）
    // 用于区分多个调用方，方便日后单独吊销
    'appid'   => '',

    // 签名方式允许的时间偏差（秒）。用于防重放攻击
    'max_skew' => 300,

    // 是否允许通过 API 读取未审核（visible=0）的词条
    'allow_unvisible' => false,

    // 是否允许通过 API 写入时直接设定 visible（false 则强制按站点审核设置）
    'allow_set_visible' => true,

    // 列表接口单次最多返回多少条（1-500）。用于防止一次拉走全站数据。
    'list_max_limit' => 200,
);
