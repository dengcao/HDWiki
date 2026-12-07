<?php

!defined('IN_HDWIKI') && exit('Access Denied');

class commentmodel {

	var $db;
	var $base;

	function __construct(&$base) {
		$this->base = $base;
		$this->db = $base->db;
	}

	/**
	 * 评论是否需要验证码
	 *
	 * 后台新增独立开关 comment_checkcode：
	 *   1 = 评论必须验证码（即使全局验证码关闭）
	 *   0 = 评论不验证码（即使全局验证码开启）
	 *   留空/未配置 = 跟随全局 checkcode 设置（原行为）
	 *
	 * @return bool
	 */
	function need_checkcode() {
		$v = isset($this->base->setting['comment_checkcode'])
			? trim((string)$this->base->setting['comment_checkcode'])
			: '';

		if ($v === '1') return true;
		if ($v === '0') return false;

		// 跟随全局：checkcode == 3 表示"关闭验证码"
		return intval($this->base->setting['checkcode']) != 3;
	}

	/**
	 * 评论时间格式化（后台可配置）
	 *
	 * 后台「全局 → 基本设置 → 时间设置」中新增 comment_date_format 设置项，
	 * 以预设 key 的形式存储（见 admin_time.htm 的下拉选项），
	 * 这里映射为 PHP date() 的格式串。
	 *
	 * 未配置时回落到系统默认 date_format + time_format（保持原行为）。
	 *
	 * @param int $time  Unix 时间戳
	 * @return string
	 */
	function format_time($time) {
		$time = intval($time);
		if ($time <= 0) return '';

		$presets = array(
			'datetime'  => 'Y-m-d H:i:s',   // 2026-12-01 18:30:45  年月日时分秒
			'datetime2' => 'Y年n月j日 H:i:s', // 2026年12月1日 18:30:45
			'date'      => 'Y-m-d',         // 2026-12-01           年月日
			'date2'     => 'Y年n月j日',       // 2026年12月1日
			'mdtime'    => 'm-d H:i:s',     // 12-01 18:30:45       月日时分秒
			'md'        => 'm-d',           // 12-01                月日
			'time'      => 'H:i:s',         // 18:30:45             时分秒
			'timehm'    => 'H:i',           // 18:30                时分
			'auto'      => '',              // 智能：今年省略年份
			'system'    => null,            // 跟随系统设置（原行为）
		);

		$key = isset($this->base->setting['comment_date_format'])
			? trim((string)$this->base->setting['comment_date_format'])
			: 'system';

		// 未识别的值按 system 处理
		if (!array_key_exists($key, $presets)) {
			$key = 'system';
		}

		// system：沿用原站点 date_format + time_format
		if ($presets[$key] === null) {
			return $this->base->date($time);
		}

		$offset = intval($this->base->setting['time_offset']) * 3600
		        + intval($this->base->setting['time_diff']) * 60;
		$ts = $time + $offset;

		// auto：今年的显示「月-日 时:分」，往年的显示「年-月-日」
		if ($presets[$key] === '') {
			$sameYear = (gmdate('Y', $ts) === gmdate('Y', $this->base->time + $offset));
			return gmdate($sameYear ? 'm-d H:i' : 'Y-m-d', $ts);
		}

		return gmdate($presets[$key], $ts);
	}

	/*Description: This method has already expired*/
	function get_comment_by_id($id){
		$id = is_numeric($id) ? $id : 0;
		$comment=array();
		$comment=$this->db->fetch_first("SELECT * FROM ".DB_TABLEPRE."comment WHERE id='$id'");
		return $comment;
	}
	
	function isip($ip){
		if(!strcmp(long2ip(sprintf("%u",ip2long($ip))),$ip)){
			return true;
		}
		return false;
	}
	function get_sub_ip($ip){
		if($ip==''){
			$ip=$this->base->ip;
		}
		$reg = '/(\d+\.)(\d+\.)(\d+)\.(\d+)/';
		return preg_replace($reg, "$1$2*.*", $ip);;
	}
	
	function ip_show($username){
		return $this->isip($username)?$this->base->view->lang['commentAnonymity'].$this->get_sub_ip($username):$username;
	}
	
	function is_in_cookie($type,$id){
		$id = is_numeric($id) ? $id : 0;
		$ids=$this->base->hgetcookie($type);
		$already_ids=explode('|',$ids);
		if(in_array($id,$already_ids)){
			return true;
		}
		$this->base->hsetcookie($type,$ids.'|'.$id,24*3600);
		return false;
	}
	
	function get_re_comment_by_id($id){
		$id = is_numeric($id) ? $id : 0;
		$comment=$this->get_comment_by_id($id);
		$comment['author']=$this->ip_show($comment['author']);
		return "<div class='build'>".$comment['reply']."<p class='re_user'>".$comment['author']."&nbsp;&nbsp;".$this->format_time($comment['time'])."&nbsp;&nbsp;".$this->base->view->lang['commentCom'].":</p>"."&nbsp;".$comment['comment']."</div>";
	}

	function update_field($field,$value,$id,$type=1){
		$id = is_numeric($id) ? $id : 0;
		if($type){
			$sql="UPDATE ".DB_TABLEPRE."comment SET $field='$value' WHERE id= $id ";
		}else{
			$sql="UPDATE ".DB_TABLEPRE."comment SET $field=$field+$value WHERE id= $id ";
		}
		$this->db->query($sql);
	} 

	function get_comments($did,$start=0,$limit=10){
		$did = is_numeric($did) ? $did : 0;
		$comments=array();
		$query=$this->db->query("SELECT * FROM ".DB_TABLEPRE."comment WHERE did='$did' ORDER BY `time` DESC LIMIT $start,$limit");
		while($comment=$this->db->fetch_array($query)){
			$comment['time']=$this->format_time($comment['time']);
			$comment['author']=$this->ip_show($comment['author']);
			$comment['comment']=$comment['comment'];
			$comments[]=$comment;
		}
		return $comments;
	}
	
	function remove_comment_by_id($id){
		if(is_array($id)){
			$ids = @implode(',',$id);
			$sql="id IN ($ids)";
		}else{
			$sql="id =$id";
		}
		$query=$this->db->query("SELECT * FROM ".DB_TABLEPRE."comment WHERE ".$sql);
		while($comment=$this->db->fetch_array($query)){
			$sqladd.=" ('comment','".addslashes($comment['comment'])."','".addslashes(serialize($comment))."','N;','".$this->base->user['uid']."','".$this->base->user['username']."','".$this->base->time."'),";
		}
		$this->db->query("INSERT INTO ".DB_TABLEPRE."recycle (type,keyword,content,file,adminid,admin,dateline) values ".substr($sqladd,0,-1));
		
		$query="DELETE FROM ".DB_TABLEPRE."comment WHERE ".$sql;
		return $this->db->query($query);
	}
	
	function add_comment($did,$comment,$reply='',$anonymity=1){
		$did = is_numeric($did) ? $did : 0;
		if($anonymity){
			$sql="INSERT INTO ".DB_TABLEPRE."comment(did,comment,reply,author,authorid,time) VALUES($did,'$comment','$reply','".$this->base->ip."',".'0'.",".$this->base->time.")";
		}else{
			$sql="INSERT INTO ".DB_TABLEPRE."comment(did,comment,reply,author,authorid,time) VALUES($did,'$comment','$reply','".$this->base->user['username']."',".$this->base->user[uid].",".$this->base->time.")";
		}
		$this->db->query($sql);
		return $this->db->insert_id();
	}
	
	function edit_comment_by_id($id,$comment){
		$id = is_numeric($id) ? $id : 0;
		$this->db->query("UPDATE ".DB_TABLEPRE."comment SET comment='$comment' WHERE id=$id");
	}
	
	function search_comment_num($cid='', $did='',$author='', $starttime='', $endtime='' ){
		$cid = is_numeric($cid) ? $cid : 0;
		$did = is_numeric($did) ? $did : 0;
		$sql="SELECT  count(*)  FROM ".DB_TABLEPRE."comment m LEFT JOIN ".DB_TABLEPRE."doc d ON d.did = m.did WHERE 1=1 ";		
		if($cid){
			$query=$this->db->query("SELECT did FROM ".DB_TABLEPRE."categorylink  WHERE cid = $cid");
			while($ids=$this->db->fetch_array($query)){
				$dids[]=$ids['did'];
			}
			$dids=is_array($dids)?implode(',',$dids):'';
			if($dids){
				$sql=$sql." AND m.did IN ($dids) ";
			}else{
				$sql=$sql." AND 1!=1 ";
			}
		}
		if($did){
			$sql=$sql." AND m.did ='$did' ";
		}
		if($author){
			$sql=$sql." AND m.author='$author' ";
		}
		if($starttime){
			$sql=$sql." AND m.time>=$starttime ";
		}
		if($endtime){
			$sql=$sql." AND m.time<=$endtime ";
		}
		return $this->db->result_first($sql);
	}
	
	function search_comment($start=0,$limit=10, $cid='', $did='',$author='', $starttime='', $endtime='' ){
		$cid = is_numeric($cid) ? $cid : 0;
		$did = is_numeric($did) ? $did : 0;
		$commentlist=array();
		$sql="SELECT  m.id,m.did,m.comment,m.author,m.authorid,m.time,d.title title FROM ".DB_TABLEPRE."comment m LEFT JOIN ".DB_TABLEPRE."doc d ON d.did = m.did WHERE 1=1 ";
		if($cid){
			$query=$this->db->query("SELECT did FROM ".DB_TABLEPRE."categorylink  WHERE cid = $cid");
			while($ids=$this->db->fetch_array($query)){
				$dids[]=$ids['did'];
			}
			$dids=is_array($dids)?implode(',',$dids):'';
			if($dids){
				$sql=$sql." AND m.did IN ($dids) ";
			}else{
				$sql=$sql." AND 1!=1 ";
			}
		}
		if($did){
			$sql=$sql." AND m.did ='$did' ";
		}
		if($author){
			$sql=$sql." AND m.author='$author' ";
		}
		if($starttime){
			$sql=$sql." AND m.time>=$starttime ";
		}
		if($endtime){
			$sql=$sql." AND m.time<=$endtime ";
		}
		$sql=$sql." ORDER BY m.time DESC LIMIT $start,$limit ";
		$query=$this->db->query($sql);
		while($comment=$this->db->fetch_array($query)){
			$comment['time'] = $this->format_time($comment['time']);
			$comment['comment']=$comment['comment'];
			$comment['title']=htmlspecial_chars($comment['title']);
			$comment['partcomment']=(strlen($comment['comment'])>28)?hstring::substring($comment['comment'],0,28)."......":$comment['comment'];
			$commentlist[]=$comment;
		}
		return $commentlist;
	}
	
	function recent_comment($start=0,$limit=10){
		$comments=array();
		$query=$this->db->query('SELECT u.image,c.* FROM '.DB_TABLEPRE.'comment c LEFT JOIN '.DB_TABLEPRE.'user u ON c.authorid=u.uid ORDER BY `time` DESC LIMIT '."$start,$limit");
		while($comment=$this->db->fetch_array($query)){
			$comment['comment']=$comment['comment'];
			$comment['image'] = $comment['image'] ? $comment['image'] : 'style/default/user.jpg';
			$comment['image'] = $_ENV['global']->uc_api_avatar($comment['image'], $comment['authorid'], 'small');
			
			$comment['tipcomment']=(hstring::hstrlen($comment['comment'])>12)?hstring::substring($comment['comment'],0,12)."...":$comment['comment'];
			$comment['time']=$this->format_time($comment['time']);
			$comments[]=$comment;
		}
		return $comments;
	}
	
	function hot_comment_cache($num=20){
		$cache=$this->base->cache->getcache("hot_comment",$this->base->setting['list_cache_time']);
		if(!(bool)$cache){
			$cache=$this->get_hot_comment(0,$num);
			$this->base->cache->writecache("hot_comment",$cache);
		}
		return $cache;
	}

	function get_hot_comment($start=0,$limit=20){
		$doclist=array();
		$limit||$limit = 20;
		$sql=" SELECT d.title,c.did,count(*) num FROM ".DB_TABLEPRE."comment c left join ".DB_TABLEPRE."doc d ON c.did=d.did GROUP BY c.did ";
		$sql .=" ORDER BY num DESC LIMIT $start,$limit";
		$query = $this->db->query($sql);
		while($doc=$this->db->fetch_array($query)){
			$doc['rawtitle']=$doc['title'];
			$doc['title'] = htmlspecial_chars(stripslashes($doc['title']));
			$doclist[]=$doc;
		}
		return $doclist;
	}
	
	function recover($data){
		$data=hstring::haddslashes($data,1);
		$this->db->query("INSERT INTO  ".DB_TABLEPRE."comment (id,did,comment,reply,author,authorid,oppose,aegis,time) 
					VALUES ('".$data['id']."','".$data['did']."','".$data['comment']."','".$data['reply']."','".$data['author']."','".$data['authorid']."','".$data['oppose']."','".$data['aegis']."','".$data['time']."')");
	}
}
?>