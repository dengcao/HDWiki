<?php


/**
 * PHP 8 兼容 polyfill（必须在任何业务逻辑之前定义）
 *
 * get_magic_quotes_gpc() / get_magic_quotes_runtime() / set_magic_quotes_runtime()
 * 在 PHP 8.0 已被彻底移除。HDWiki 源码多处调用它们，且通过 MAGIC_QUOTES_GPC
 * 常量控制 addslashes/stripslashes 行为。这里统一提供兼容定义：
 *   - magic quotes 在 PHP 5.4 起就已默认关闭，PHP 8 永久关闭
 *   - 因此 get_magic_quotes_*() 应恒返回 false，MAGIC_QUOTES_GPC 恒为 false
 *     —— 这意味着 haddslashes() 会恒执行转义，与原系统默认行为一致
 */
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
    function set_magic_quotes_runtime($new_setting) { return false; }
}
/*the hdwiki entrance */
error_reporting(0);

@set_magic_quotes_runtime(0);
$mtime = explode(' ', microtime());
$starttime = $mtime[1] + $mtime[0];

define('IN_HDWIKI', TRUE);
define('HDWIKI_ROOT', dirname(__FILE__));

require_once HDWIKI_ROOT.'/lib/compat.php';
include_once HDWIKI_ROOT.'/model/hdwiki.class.php';

$hdwiki = new hdwiki();
$hdwiki->run();
?>