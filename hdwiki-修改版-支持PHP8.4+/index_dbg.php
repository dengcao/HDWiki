<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors','1');
ini_set('log_errors','1');
ini_set('error_log','D:/phpstudy_pro/WWW/hdwiki/data/php_err.log');
if (!defined('MAGIC_QUOTES_GPC')) define('MAGIC_QUOTES_GPC', false);
if (!function_exists('get_magic_quotes_gpc')) { function get_magic_quotes_gpc() { return false; } }
if (!function_exists('get_magic_quotes_runtime')) { function get_magic_quotes_runtime() { return false; } }
if (!function_exists('set_magic_quotes_runtime')) { function set_magic_quotes_runtime($n) { return false; } }
register_shutdown_function(function(){
  $e=error_get_last();
  if($e && in_array($e['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR])){
    echo "\n<!-- FATAL: {$e['message']} @ {$e['file']}:{$e['line']} -->\n";
  }
});
$mtime = explode(' ', microtime());
$starttime = $mtime[1] + $mtime[0];
define('IN_HDWIKI', TRUE);
define('HDWIKI_ROOT', dirname(__FILE__));
require_once HDWIKI_ROOT.'/lib/compat.php';
include_once HDWIKI_ROOT.'/model/hdwiki.class.php';
$hdwiki = new hdwiki();
$hdwiki->run();
