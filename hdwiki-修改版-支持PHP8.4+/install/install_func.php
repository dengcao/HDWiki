<?php
function gd_version() {
	if (function_exists('gd_info')) {
		$GDArray = gd_info();
		if ($GDArray['GD Version']) {
			$gd_version_number = $GDArray['GD Version'];
		} else {
			$gd_version_number = "Off";
		}
		unset ($GDArray);
	} else {
		$gd_version_number = "Off";
	}
	return $gd_version_number;
}

function result($result = 1, $output = 1) {
	if ($result) {
		$text = '... <font color="#0000EE">Yes</font><br />';
		if (!$output) {
			return $text;
		}
		echo $text;
	} else {
		$text = '... <font color="#FF0000">No</font><br />';
		if (!$output) {
			return $text;
		}
		echo $text;
	}
}

function runquery($sql) {
	global $db, $tablenum, $lang, $strCreateTable;
	$sql = str_replace("\r", "\n", str_replace('wiki_', ' ' .DB_TABLEPRE, $sql));
	$ret = array ();
	$num = 0;
	foreach (explode(";\n", trim($sql)) as $query) {
		$queries = explode("\n", trim($query));
		$ret[$num] = '';
		foreach ($queries as $query) {
			// 原写法直接取 $query[0] / $query[1]，空行时 PHP 8 会报
			// "Uninitialized string offset"，这里先做长度判断。
			$c0 = isset($query[0]) ? $query[0] : '';
			$c1 = isset($query[1]) ? $query[1] : '';
			$ret[$num] .= ($c0 == '#' || $c0 . $c1 == '--') ? '' : $query;
		}
		$num++;
	}
	unset ($sql);
	$strtip = "";
	foreach ($ret as $query) {
		$query = trim($query);
		if ($query) {
			if (substr($query, 0, 12) == 'CREATE TABLE') {
				$name = preg_replace("/CREATE TABLE\s*([a-z0-9_]+)\s*.*/is", "\\1", $query);
				$res = $db->query(createtable($query, DB_CHARSET));
				$strtip .= $strCreateTable . $name . " ... <font color=\"#0000EE\">{$lang['commonSuccess']}</font><br />";
				$tablenum++;
			} else {
				$res = $db->query($query);
			}
		}
	}
	return $strtip;
}

function createtable($sql, $dbcharset) {
	$type = strtoupper(preg_replace("/^\s*CREATE TABLE\s+.+\s+\(.+?\).*(ENGINE|TYPE)\s*=\s*([a-z]+?).*$/isU", "\\2", $sql));
	$type = in_array($type, array (
		'MYISAM',
		'HEAP'
	)) ? $type : 'MYISAM';
	// 原为 mysql_get_server_info()，PHP 7 起已移除；迁移版统一用 mysqli。
	// MySQL 5.7 必然 > 4.1，直接走 ENGINE= 分支。
	return preg_replace("/^\s*(CREATE TABLE\s+.+\s+\(.+?\)).*$/isU", "\\1", $sql) .
	 " ENGINE=$type DEFAULT CHARSET=".DB_CHARSET;
}

function replace_string($str_content) {
	if (strpos($str_content, "var") > 0) {
		$string = str_replace("[var]", "", $str_content);
		$string = str_replace("[/var]", "", $string);
		global $$string;
		$return = $$string;
	} else {
		$return = $str_content;
	}
	return $return;
}

function encode($string) {
	$string = trim($string);
	$string = str_replace("&", "&amp;", $string);
	$string = str_replace("'", "&#39;", $string);
	$string = str_replace("&amp;amp;", "&amp;", $string);
	$string = str_replace("&amp;quot;", "&quot;", $string);
	$string = str_replace("\"", "&quot;", $string);
	$string = str_replace("&amp;lt;", "&lt;", $string);
	$string = str_replace("<", "&lt;", $string);
	$string = str_replace("&amp;gt;", "&gt;", $string);
	$string = str_replace(">", "&gt;", $string);
	$string = str_replace("&amp;nbsp;", "&nbsp;", $string);

	$string = nl2br($string);
	return $string;
}

function check_email($email) {
	if ($email != "") {
		if (preg_match("/^.+@.+\\..+$/", $email)) {
			return 1;
		} else {
			return 0;
		}
	} else {
		return 1;
	}
}

function check_user($username) {
	if ($username == "") {
		return 0;
	} else {
		if (preg_match("/[\s\'\"\\\]+/is", $username)) {
			return 0;
		}
		elseif (strlen(str_replace("/[^\x00-\xff]/g", "**", $username)) < 3) {
			return 0;
		} else {
			return 1;
		}
	}
}

function check_nickname($username) {
	if ($username == "") {
		return 0;
	} else {
		if (preg_match("/[\'\"\\\]+/is", $username)) {
			return 0;
		}
		elseif (strlen(str_replace("/[^\x00-\xff]/g", "**", $username)) < 3) {
			return 0;
		} else {
			return 1;
		}
	}
}

function check_password($password) {
	if ($password == "") {
		return 0;
	} else {
		if (preg_match("/[\'\"\\\]+/", $password) || strlen($password) < 5) {
			return 0;
		} else {
			return 1;
		}
	}
}

function hstrtoupper($str) {
	$i = 0;
	$total = strlen($str);
	$restr = '';
	for ($i = 0; $i < $total; $i++) {
		$str_acsii_num = ord($str[$i]);
		if ($str_acsii_num >= 97 AND $str_acsii_num <= 122) {
			$restr .= chr($str_acsii_num -32);
		} else {
			$restr .= chr($str_acsii_num);
		}
	}
	return $restr;
}

function subString($text, $start = 0, $limit = 12) {
	global $g_db_charset;
		if (strtolower($g_db_charset) == 'gbk') {
			$strlen = strlen($text);
			if ($start >= $strlen)return $text;
			$clen = 0;
			for ($i = 0; $i < $strlen; $i++, $clen++) {
				if (ord(substr($text, $i, 1)) > 0xa0) {
					if ($clen >= $start)
						$tmpstr .= substr($text, $i, 2);
					$i++;
				} else {
					if ($clen >= $start)
						$tmpstr .= substr($text, $i, 1);
				}
				if ($clen >= $start + $limit)
					break;
			}
			$text = $tmpstr;
		}else{
			$patten = "/[\x01-\x7f]|[\xc2-\xdf][\x80-\xbf]|\xe0[\xa0-\xbf][\x80-\xbf]|[\xe1-\xef][\x80-\xbf][\x80-\xbf]|\xf0[\x90-\xbf][\x80-\xbf][\x80-\xbf]|[\xf1-\xf7][\x80-\xbf][\x80-\xbf][\x80-\xbf]/";
			preg_match_all($patten, $text, $regs);
			$v = 0;
			$s = '';
			for ($i = 0; $i < count($regs[0]); $i++) {
				(ord($regs[0][$i]) > 129) ? $v += 2 : $v++;
				$s .= $regs[0][$i];
				if ($v >= $limit * 2) {
					break;
				}
			}
			$text = $s;
	}
	return $text;
}

function cleardir($dir) {
	if(!is_dir($dir))return;
	$directory = dir($dir);
	while ($entry = $directory->read()) {
		$filename = $dir . '/' . $entry;
		if (is_file($filename)) {
			@ unlink($filename);
		}
	}
	$directory->close();
}

function  file_writeable($file){
  if(is_dir($file)){
        $dir=$file;
		if($fp = @fopen("$dir/test.txt", 'w')) {
			@fclose($fp);
			@unlink("$dir/test.txt");
			$writeable = 1;
		} else {
			$writeable = 0;
		}
  }else{
  	  if(file_exists($file)){
	  	  if($fp = @fopen($file, 'a+')) {
				@fclose($fp);
				$writeable = 1;
			}else {
				$writeable = 0;
			}
  	  }
  }
  return $writeable;
}


function forceMkdir($path) {
  if (!file_exists($path))
	{
		forceMkdir(dirname($path));
	   mkdir($path, 0777);
	}
}

function random($length=32) {
	$hash = '';
	$chars='ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789abcdefghijklmnopqrstuvwxyz';
	$max = strlen($chars) - 1;
	PHP_VERSION < '4.2.0' && mt_srand((double)microtime() * 1000000);
	for($i = 0; $i < $length; $i++) {
		$hash .= $chars[mt_rand(0, $max)];
	}
	return $hash;
}
	
function generate_key(){
	$random = random(32);
	// $_SERVER 的某些键（如 SERVER_ADDR）在 CLI/部分环境下可能不存在，
	// 用 isset 兜底避免 PHP 8 的 "Undefined array key" 警告。
	$info = md5(
		(isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '') .
		(isset($_SERVER['SERVER_NAME']) ? $_SERVER['SERVER_NAME'] : '') .
		(isset($_SERVER['SERVER_ADDR']) ? $_SERVER['SERVER_ADDR'] : '') .
		(isset($_SERVER['SERVER_PORT']) ? $_SERVER['SERVER_PORT'] : '') .
		(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '') .
		time()
	);
	// 原写法把 $return 当数组逐字符赋值，最后 implode('', $return)；
	// 但 $return 初始是字符串，PHP 7 会静默容忍，PHP 8 直接抛 TypeError。
	// 改为直接字符串拼接，语义完全一致。
	$return = '';
	for($i = 0; $i < 64; $i++) {
		$p = intval($i / 2);
		$return .= ($i % 2) ? $random[$p] : $info[$p];
	}
	return $return;
}

function copydir($srcdir, $dstdir) {
	if(!is_dir($dstdir)) mkdir($dstdir);
	if($curdir = opendir($srcdir)) {
		while($file = readdir($curdir)) {
			if($file != '.' && $file != '..') {
				$srcfile = $srcdir . '/' . $file;
				$dstfile = $dstdir . '/' . $file;
				if(is_file($srcfile)) {
					copy($srcfile, $dstfile);
				}
				else if(is_dir($srcfile)) {
					copydir($srcfile, $dstfile);
				}
			}
		}
		closedir($curdir);
	}
}

require_once HDWIKI_ROOT.'/model/plugin.class.php';
class pluginbase {
	var $db;
	var $model;
	function __construct(&$db){
		$this->db = $db;
		$this->model = new pluginmodel($this);
	}
	
	function install($identifier){
		require_once HDWIKI_ROOT."/plugins/$identifier/model/$identifier.class.php";
		$identifiermodel=$identifier.'model';
		$themodel = new $identifiermodel($this);
		$plugin=$themodel->install();
		$this->model->add_plugin($plugin);
	}
}

function clode_register_install(){
	include_once HDWIKI_ROOT.'/config.php';
	include_once HDWIKI_ROOT.'/lib/json.class.php';
	include_once HDWIKI_ROOT.'/lib/util.class.php';
	include_once HDWIKI_ROOT.'/lib/string.class.php';
	$json = new Services_JSON(SERVICES_JSON_LOOSE_TYPE);
	$site_url="http://".$_SERVER['HTTP_HOST'].substr($_SERVER['PHP_SELF'],0,-20);
	$site_name='我的HDWiki';
	$privateip = util::is_private_ip();
	if($privateip) {
		 // 内网IP  不开启
		$flag = 0;
	}else{
		if ('gbk' == strtolower(WIKI_CHARSET)){
			$sitename = hstring::hiconv($site_name, 'utf-8', 'gbk');
		} else {
			$sitename = $site_name;
		}
		$sitename = urlencode($sitename);
		$jsondata = array('siteName'=>$sitename,'siteUrl'=>$site_url);
		$jsondata='json='.$json->encode($jsondata);
		
		$flag = util::hfopen('http://union.hudong.com/sitelist/registerSite', '',$jsondata,'','','',2);;
	}
	if(empty($flag)) {
		require_once HDWIKI_ROOT.'/config.php';
		require_once HDWIKI_ROOT.'/lib/hddb.class.php';
		$db = new hddb(DB_HOST, DB_USER, DB_PW, DB_NAME, DB_CHARSET);
		$db->query("REPLACE INTO `".DB_TABLEPRE."setting` (`variable`, `value`) values ('cloud_search', '0')");
	}
	return $flag;
}

function get_db_config(){
	$return_arr = array();
	$hdwiki_root = dirname(dirname(__FILE__));
	$root_path = dirname($hdwiki_root);

	$path = array(
		$hdwiki_root.'/config.php',	// hdwiki
		$root_path.'/data/common.inc.php',	// dedecms
		$root_path.'/include/config.inc.php', // phpcms
		$root_path.'/data/config.inc.php',		// ucenter
		$root_path.'/ucenter/data/config.inc.php',		// ucenter
		$root_path.'/config.inc.php',		// DZ
		$root_path.'/config/config_global.php',		// DZX
		$root_path.'/data/sql_config.php',		// phpwind
	);

	// 每个候选来源对应的取值方式。
	// 原实现会为"所有 8 个来源"一次性构造配置数组，即使只命中第 1 个，
	// 也会去读 $cfg_dbhost / UC_DBNAME / $_config 等不存在的变量与常量。
	// PHP 5 仅报 Notice，PHP 8 对未定义常量直接抛 Error，安装程序在此中断。
	foreach ($path as $k => $v) {
		if (!file_exists($v)) {
			continue;
		}
		include_once($v);

		$host = $name = $user = $pass = $prefix = '';

		switch ($k) {
			case 0: // hdwiki
				$host   = defined('DB_HOST') ? DB_HOST : '';
				$name   = defined('DB_NAME') ? DB_NAME : '';
				$user   = defined('DB_USER') ? DB_USER : '';
				$pass   = defined('DB_PW') ? DB_PW : '';
				$prefix = defined('DB_TABLEPRE') ? DB_TABLEPRE : '';
				break;
			case 1: // dedecms
				$host = isset($cfg_dbhost) ? $cfg_dbhost : '';
				$name = isset($cfg_dbname) ? $cfg_dbname : '';
				$user = isset($cfg_dbuser) ? $cfg_dbuser : '';
				$pass = isset($cfg_dbpwd) ? $cfg_dbpwd : '';
				break;
			case 2: // phpcms
				$host = defined('DB_HOST') ? DB_HOST : '';
				$name = defined('DB_NAME') ? DB_NAME : '';
				$user = defined('DB_USER') ? DB_USER : '';
				$pass = defined('DB_PW') ? DB_PW : '';
				break;
			case 3: // ucenter (data/config.inc.php)
			case 4: // ucenter (ucenter/data/config.inc.php)
				$host = defined('UC_DBHOST') ? UC_DBHOST : '';
				$name = defined('UC_DBNAME') ? UC_DBNAME : '';
				$user = defined('UC_DBUSER') ? UC_DBUSER : '';
				$pass = defined('UC_DBPW') ? UC_DBPW : '';
				break;
			case 5: // DZ
			case 7: // phpwind
				$host = isset($dbhost) ? $dbhost : '';
				$name = isset($dbname) ? $dbname : '';
				$user = isset($dbuser) ? $dbuser : '';
				$pass = isset($dbpw) ? $dbpw : '';
				break;
			case 6: // DZX
				$host = isset($_config['db']['1']['dbhost']) ? $_config['db']['1']['dbhost'] : '';
				$name = isset($_config['db']['1']['dbname']) ? $_config['db']['1']['dbname'] : '';
				$user = isset($_config['db']['1']['dbuser']) ? $_config['db']['1']['dbuser'] : '';
				$pass = isset($_config['db']['1']['dbpw']) ? $_config['db']['1']['dbpw'] : '';
				break;
		}

		if (!empty($host)) {
			$return_arr['dbhost']     = $host;
			$return_arr['dbname']     = $name;
			$return_arr['dbuser']     = $user;
			$return_arr['dbpassword'] = $pass;
			if ($prefix !== '') {
				$return_arr['table_prefix'] = $prefix;
			}
			break;
		}
	}

	if(empty($return_arr['dbhost'])) $return_arr['dbhost'] = 'localhost';//为兼容微软 Webmatrix，此处去掉默认端口号
	if(empty($return_arr['dbuser'])) $return_arr['dbuser'] = '';
	if(empty($return_arr['dbpassword'])) $return_arr['dbpassword'] = '';
	if(empty($return_arr['dbname'])) $return_arr['dbname'] = 'wiki';
	if(empty($return_arr['table_prefix'])) $return_arr['table_prefix'] = 'wiki_';
	return $return_arr;
}
?>
