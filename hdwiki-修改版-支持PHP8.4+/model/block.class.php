<?php
!defined('IN_HDWIKI') && exit('Access Denied');

class blockmodel {

	var $db;
	var $base;
	var $cachetime;

	function __construct(&$base) {
		$this->base = $base;
		$this->db = $base->db;
		$this->cachetime = $this->base->setting['index_cache_time'];
	}

	function view($file){
		$theme=$GLOBALS['theme'];//得到模版的主题
		if($theme!='default' && !file_exists(HDWIKI_ROOT."/view/$theme/$file.htm")){
			$theme = 'default';
		}
		$blocklist=$this->load_block($theme,$file);//将本文件所需的block从数据库中取出来，分为两种组合形式，一种是按block名，一种是按区域名。
		$GLOBALS['blocklist']=$blocklist[1];//将按区域名排列的数组取出，赋给全局变量备用。
		$cachename='data_'.$theme.'_'.$file;
		$blockdata=$this->base->cache->getcache($cachename,$this->cachetime);
		if(!is_array($blockdata)){
			$blockdata=array();
			foreach($blocklist[0] as $key=>$blocks){
				$filename=$_ENV['global']->block_file($theme,"/$key/$key.php");
				if(is_file($filename)){
					include_once $filename;
					$obj=new $key($this->base);
					foreach($blocks as $block){
						if($block['fun'] && method_exists ($obj, $block['fun'])){
							// params 为空时原代码传 ''，各 block 内部会继续访问 $setting['style']，
							// 相当于对字符串取下标；PHP 5 仅 Notice，PHP 8 抛
							// "Cannot access offset of type string on string"。
							// 空参数应等价于"没有配置项"，用空数组表示。
							$block['params'] = $block['params'] ? hd_unserialize($block['params']) : array();
							if (!is_array($block['params'])) {
								$block['params'] = array();
							}
							// PHP 7 引入"统一变量语法"：$obj->$block['fun']() 会被解析成
							// $obj->{$block}['fun']()（先取数组再取下标），结果为 null，
							// 调用时报 "Value of type null is not callable"。
							// 必须显式加花括号指明取的是 $block['fun'] 这个值。
							$blockdata[$block['id']]=$obj->{$block['fun']}($block['params']);
						}
					}
				}
			}
			$this->base->cache->writecache($cachename,$blockdata);
		}
		$GLOBALS['blockdata']=$blockdata;//加载进block程序得到的数据到全局变量备用。
		$this->base->view->display($file);
	}
	
	function load_block($theme,$file){
		$cachename='block_'.$theme.'_'.$file;
		$cachedata=$this->base->cache->getcache($cachename,$this->cachetime);
		if(!is_array($cachedata)){
			$cachedata=array(array(),array());
			$sql="SELECT id,theme,fun,params,area,block,tpl FROM ".DB_TABLEPRE."block WHERE  theme='$theme' and file='$file' ORDER BY areaorder ASC";
			$query=$this->db->query($sql);
			if($query){
				while($data=$this->db->fetch_array($query)){
					//$cachedata[0][$data['block']][]=array_splice($data,0,3,$data['id']);
					$cachedata[0][$data['block']][]=$data;
					$cachedata[1][$data['area']][]=$data;
				}
				$this->base->cache->writecache($cachename,$cachedata);
			}
		}
		return $cachedata;
	}
	
}
?>
