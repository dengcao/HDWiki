<?php
class links{
	var $db;
	function __construct(&$base) {
	  $this->base = $base;
	}
	public $base; // PHP8 动态属性兼容声明
	function friendlinks($setting){
		$this->base->load('friendlink');
		return array('config'=>$setting, 'links'=>$_ENV['friendlink']->get_link_list());
	}
}
?>