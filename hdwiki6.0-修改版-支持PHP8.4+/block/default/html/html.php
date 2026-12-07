<?php
class html{
	
	var $db;
	var $base;

	function __construct(&$base) {
		$this->base = $base;
		$this->db = $base->db;
	}

	function myhtml($setting){
		return array('config'=>$setting);
	}
	
}
?>