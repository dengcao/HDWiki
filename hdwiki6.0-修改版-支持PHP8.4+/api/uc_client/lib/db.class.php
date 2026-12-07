<?php

/*
	[UCenter] (C)2001-2009 Comsenz Inc.
	This is NOT a freeware, use is subject to license terms

	$Id: db.class.php 753 2008-11-14 06:48:25Z cnteacher $
*/

/**
	CREATE TABLE `sqlcache` (
                `sqlid` char(6) NOT NULL default '',
                `data` char(100) NOT NULL,
                `expiry` int(10) unsigned NOT NULL,
                PRIMARY KEY  (`sqlid`),
                KEY(expiry)
               ) Type=MyISAM

*/

class db {
	var $querynum = 0;
	var $link;
	var $histories;

	var $dbhost;
	var $dbuser;
	var $dbpw;
	var $dbcharset;
	var $pconnect;
	var $tablepre;
	var $time;

	var $goneaway = 5;//note 最多重试几次

	function connect($dbhost, $dbuser, $dbpw, $dbname = '', $dbcharset = '', $pconnect = 0, $tablepre='', $time = 0) {
		$this->dbhost = $dbhost;
		$this->dbuser = $dbuser;
		$this->dbpw = $dbpw;
		$this->dbname = $dbname;
		$this->dbcharset = $dbcharset;
		$this->pconnect = $pconnect;
		$this->tablepre = $tablepre;
		$this->time = $time;

		if($pconnect) {
			// mysql_pconnect() 在 PHP 7 已移除，mysqli 对应 p: 前缀的持久连接
			$this->link = @mysqli_connect('p:'.$dbhost, $dbuser, $dbpw);
			if(!$this->link) {
				$this->halt('Can not connect to MySQL server');
			}
		} else {
			$this->link = @mysqli_connect($dbhost, $dbuser, $dbpw);
			if(!$this->link) {
				$this->halt('Can not connect to MySQL server');
			}
		}

		if($this->version() > '4.1') {
			if($dbcharset) {
				// 原用 SET character_set_* 拼接，现用 mysqli_set_charset（会同步影响转义行为）
				if(!@mysqli_set_charset($this->link, $dbcharset)) {
					@mysqli_set_charset($this->link, 'utf8');
				}
			}

			if($this->version() > '5.0.1') {
				@mysqli_query($this->link, "SET sql_mode=''");
			}
		}

		if($dbname) {
			@mysqli_select_db($this->link, $dbname);
		}

	}

	function fetch_array($query, $result_type = MYSQLI_ASSOC) {
		if(!($query instanceof mysqli_result)) return false;
		return mysqli_fetch_array($query, $result_type);
	}

	function result_first($sql) {
		$query = $this->query($sql);
		return $this->result($query, 0);
	}

	function fetch_first($sql) {
		$query = $this->query($sql);
		return $this->fetch_array($query);
	}

	function fetch_all($sql, $id = '') {
		$arr = array();
		$query = $this->query($sql);
		while($data = $this->fetch_array($query)) {
			$id ? $arr[$data[$id]] = $data : $arr[] = $data;
		}
		return $arr;
	}

	function cache_gc() {
		$this->query("DELETE FROM {$this->tablepre}sqlcaches WHERE expiry<$this->time");
	}

	function query($sql, $type = '', $cachetime = FALSE) {
		// mysql_unbuffered_query() 已移除，改用 mysqli_query + MYSQLI_USE_RESULT
		if($type == 'UNBUFFERED') {
			$query = @mysqli_query($this->link, $sql, MYSQLI_USE_RESULT);
		} else {
			$query = @mysqli_query($this->link, $sql);
		}
		if(!$query && $type != 'SILENT') {
			$this->halt('MySQL Query Error', $sql);
		}
		$this->querynum++;
		$this->histories[] = $sql;
		return $query;
	}

	function affected_rows() {
		return mysqli_affected_rows($this->link);
	}

	function error() {
		return $this->link ? mysqli_error($this->link) : mysqli_connect_error();
	}

	function errno() {
		return intval($this->link ? mysqli_errno($this->link) : mysqli_connect_errno());
	}

	function result($query, $row) {
		// mysql_result() 无直接对应，用 data_seek + fetch_row 模拟
		if(!($query instanceof mysqli_result)) return false;
		if(!@mysqli_data_seek($query, $row)) return false;
		$rowdata = mysqli_fetch_row($query);
		@mysqli_data_seek($query, 0);
		return $rowdata ? $rowdata[0] : false;
	}

	function num_rows($query) {
		if(!($query instanceof mysqli_result)) return 0;
		return mysqli_num_rows($query);
	}

	function num_fields($query) {
		if(!($query instanceof mysqli_result)) return 0;
		return mysqli_num_fields($query);
	}

	function free_result($query) {
		if(!($query instanceof mysqli_result)) return true;
		return mysqli_free_result($query);
	}

	function insert_id() {
		return ($id = mysqli_insert_id($this->link)) >= 0 ? $id : $this->result($this->query("SELECT last_insert_id()"), 0);
	}

	function fetch_row($query) {
		if(!($query instanceof mysqli_result)) return false;
		return mysqli_fetch_row($query);
	}

	function fetch_fields($query) {
		if(!($query instanceof mysqli_result)) return false;
		return mysqli_fetch_field($query);
	}

	function version() {
		return $this->link ? mysqli_get_server_info($this->link) : '0';
	}

	function close() {
		return $this->link ? mysqli_close($this->link) : true;
	}

	public $dbname; // PHP8 动态属性兼容声明
	function halt($message = '', $sql = '') {
		$error = $this->error();
		$errorno = $this->errno();
		if($errorno == 2006 && $this->goneaway-- > 0) {
			$this->connect($this->dbhost, $this->dbuser, $this->dbpw, $this->dbname, $this->dbcharset, $this->pconnect, $this->tablepre, $this->time);
			$this->query($sql);
		} else {
			$s = '<b>Error:</b>'.$error.'<br />';
			$s .= '<b>Errno:</b>'.$errorno.'<br />';
			$s .= '<b>SQL:</b>:'.$sql;
			exit($s);
		}
	}
}

?>