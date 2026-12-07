<?php
class category{
	var $db;
	function __construct(&$base) {
	  $this->base = $base;
	}
	public $base; // PHP8 动态属性兼容声明
	function viewcategory($setting){
		$this->base->load('category');
		$allcategory=$_ENV['category']->get_category_cache();
		$subcategory=$_ENV['category']->get_site_category(0,$allcategory);
		return array('config'=>$setting, 'subcategory'=>$subcategory);
	}
}
?>