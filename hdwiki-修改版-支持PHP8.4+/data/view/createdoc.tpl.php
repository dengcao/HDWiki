<?php if(!defined('HDWIKI_ROOT')) exit('Access Denied');?>
<?php include $this->gettpl('header');?>
<script type="text/javascript" src="js/popWindow.js"></script>
<script type="text/javascript">
	function verifydoc(){
		title=$.trim($('#title').val());
		if(title==""){
			$('#response').html('<label style="color:#FF0000">词条名称不能为空!</label>');
		}else if(title.length>80){
			$('#response').html('<label style="color:#FF0000">词条名称不能超过80个汉字或字母!</label>');
		}else{
			$.ajax({
				url: "index.php?doc-verify",
				cache: false,
				dataType: "xml",
				type:"post",
				//async:false, 
				data: {title:title},
				success: function(xml){
				   var message=xml.lastChild.firstChild.nodeValue;
					if(message=='1'){
						$('#response').html('<label>词条 "'+title+'" 可以创建!</label>');
					}else if(message=='-1'){
						$('#response').html('<label style="color:#FF0000">词条 "'+title+'" 含有违禁词!</label>');
					}else if(message=='-2'){
						$('#response').html('<label style="color:#FF0000">词条 含有危险代码</label>');
					}else if(message.length>'3'){
						var message=$.trim(message).split(/ +/);
						$('#response').html('<label style="color:#FF0000">词条"'+title+'"是<a href="<?php echo $setting["seo_prefix"]?>doc-view-'+message[0]+'">"'+message[1]+'"</a>的同义词。</label>');
					}else{
						$('#response').html('<label style="color:#FF0000">词条 "'+title+'" 已经存在!</label>');
					}
				}
			});
		}
	}

	function docheck(){
		title=$.trim($('#title').val());
		if(title==""){
			$('#response').html('<label style="color:#FF0000">词条名称不能为空!</label>');
			return false;
		}
		return true;
	}
	var catevalue = {
		input:null,
		scids:new Array(),
		scnames:new Array(),
		ajax:function(cateid, E){
			if(!cateid)cateid=0
			$.ajax({
				url: 'index.php?category-ajax-'+cateid,
				cache: false,
				dataType: "xml",
				type:"get",
				success: function(xml){
					var message=xml.lastChild.firstChild.nodeValue;
					if($('#dialog_category:visible').size()){
						$.dialog.content('category', '<div id="flsx" class="chose_cate">'+message+'</div>');
						catevalue.selectCategory();
					}else{
						$.dialog({
							id:'category',
							title:'词条分类',
							content: '<div id="flsx" class="chose_cate">'+message+'</div>',
							height:450,
							width:680,
							position:'c',
							resizable:0,
							resetTime:0,
							onOk:function(){
								$.dialog.close('category');
								catevalue.ok();
							},
							callback:function(){
								catevalue.selectCategory();
							},
							styleContent:{'text-align':'left', 'overflow-y':'scroll', 'padding-right':'0', height:'380px'}
						});
					}
				}
			});
		},
		
		cateOk:function(id,title,handle){
			var point;
			if(handle){
				this.scids.push(id);
				this.scnames.push(title);				
			}else{
				for(i=0;i<this.scids.length;i++){
					if(this.scids[i]==id){
						point=i;
					}
				}
				this.scids.splice(point,1);
				this.scnames.splice(point,1);
			}
			catevalue.pushCategory()
		},
		
		pushCategory:function(){
			$('#category').val(this.scids.toString());
			$('#scnames').text(this.scnames.toString());
			$('#columntitle').html(catevalue.getCatUrl());
		},
		
		getCatUrl:function(){
			var catstring='';
			for(i=0;i<this.scids.length;i++){
				catstring=catstring+'<a target="_blank" class="btn_inp gray" href="<?php echo $setting['seo_prefix']?>category-view-'+this.scids[i]+'">'+this.scnames[i]+'</a>';
			}
			catstring=catstring.substring(0, catstring.length-1);
			return catstring;
		},
		
		selectCategory:function(){
			var cb=$(":checkbox");
			catevalue.pushCategory();
			for(i=0;i<cb.length;i++){
				if(catevalue.inArray(cb[i].id, this.scids)){
					cb[i].checked = true; 
				}
			}		
		},
		
		inArray:function(stringToSearch, arrayToSearch) {
			for (s = 0; s <arrayToSearch.length; s++) {
				if (stringToSearch == arrayToSearch[s]) {			 
					 return true;
				}
			}
			return false;
		},
		
		removeCateTree:function(){
			$('#flsx').hide();
		},
		
		ok:function(){
			$('#flsx').hide();
		},		
		
		init:function(){
			if('<?php if(!empty($category['cid'])) { ?><?php echo $category['cid']?><?php } ?>'){
				this.scids.push('<?php if(!empty($category['cid'])) { ?><?php echo $category['cid']?><?php } ?>');
				this.scnames.push('<?php if(!empty($category['name'])) { ?><?php echo $category['name']?><?php } ?>');
			}
		}
	}
	function openclose(obj){
		var patrn=/close.gif$/;
		var s=obj.src;
		var id=obj.id;
		if(patrn.test(s)){
			obj.src='style/default/open.gif';
			var t=$('#'+id).find("dd");
			t.show();
		}else{
			obj.src='style/default/close.gif';
			var t=$('#'+id).find("dd");
			t.hide();
		}
	}
	catevalue.init();
</script>
<div class="wrap azmsx columns"><h2 class="col-h2">按字母顺序浏览:</h2>
	<ul class="col-ul clearfix"><li><a href="index.php?list-letter-A" >A</a></li><li><a href="index.php?list-letter-B" >B</a></li><li><a href="index.php?list-letter-C" >C</a></li><li><a href="index.php?list-letter-D" >D</a></li><li><a href="index.php?list-letter-E" >E</a></li><li><a href="index.php?list-letter-F" >F</a></li><li><a href="index.php?list-letter-G" >G</a></li><li><a href="index.php?list-letter-H" >H</a></li><li><a href="index.php?list-letter-I" >I</a></li><li><a href="index.php?list-letter-J" >J</a></li><li><a href="index.php?list-letter-K" >K</a></li><li><a href="index.php?list-letter-L" >L</a></li><li><a href="index.php?list-letter-M" >M</a></li><li><a href="index.php?list-letter-N" >N</a></li><li><a href="index.php?list-letter-O" >O</a></li><li><a href="index.php?list-letter-P" >P</a></li><li><a href="index.php?list-letter-Q" >Q</a></li><li><a href="index.php?list-letter-R" >R</a></li><li><a href="index.php?list-letter-S" >S</a></li><li><a href="index.php?list-letter-T" >T</a></li><li><a href="index.php?list-letter-U" >U</a></li><li><a href="index.php?list-letter-V" >V</a></li><li><a href="index.php?list-letter-W" >W</a></li><li><a href="index.php?list-letter-X" >X</a></li><li><a href="index.php?list-letter-Y" >Y</a></li><li><a href="index.php?list-letter-Z" >Z</a></li></ul>
</div>
<div id="map" class="wrap hd_map"><a href="<?php echo WIKI_URL?>"><?php echo $setting['site_name']?></a> &gt;&gt; 创建词条</div>
<section class="wrap clearfix">
<div class="l group1">
<form id="form1" name="form1" action="index.php?doc-create" method="post" onsubmit="return docheck();">
  <?php echo csrf_field(); ?>
  <div class="bor-ccc cre_main">
    <h2 class="col-h2">创建词条</h2>
      <ul class="ul_l_s" >
        <li><span>词条名称:</span>
          <input id="title" name="title" value="<?php if(isset($title)) { ?><?php echo $title?><?php } ?>" type="text" class="inp_txt" onblur="verifydoc();" maxlength="80"/>
          <label id="response" class="gray9 f12"></label><input type="hidden" id="category" name="category" value="<?php echo $category['cid']?>" /></li>
        <li><span>词条分类:</span>
          <input name="Button2" type="button" value="选择/修改" class="btn_sys ico-edit" onclick="javascript:catevalue.ajax(0,this);" />
          <label class="gray9 f12">请为您要创建的词条选择一个合适的分类。</label></li>
        <li><span>已选择分类:</span><p id="columntitle" name="columntitle">&nbsp;<a class="btn_inp gray" href="index.php?category-view-<?php echo $category['cid']?>" ><?php if(!empty($category['name'])) { ?> <?php echo $category['name']?><?php } ?></a></p></li>	
        <li>
		  <input name="hdwiki" type='text' style="display:none"><input name="create_submit" type="submit" value="创建词条" class="btn_inp blue"/>
        </li>
      </ul>
  </div>
  <div id="block_left"></div>
</form>
</div>
<div class="r group2">
  <div class="bor-ccc cre_r">
    <h2 class="col-h2">词条标准规范:</h2>
    <ul class="col-ul">
      <li class="disc">不可以是带修饰词的陈述性词语</li>
      <li class="disc">不可以是短语或句子</li>
      <li class="disc">不可以是讨论的话题</li>
      <li class="disc">不可以含有特殊符号和空格</li>
      <li class="disc">不可以含有错别字</li>
      <li class="disc">英译词必须是全称</li>
      <li class="disc">新闻类、技巧类文章不能做为百科词条</li>
    </ul>
  </div>
  <div id="block_right"></div>
</div>
</section>
<?php include $this->gettpl('footer');?>