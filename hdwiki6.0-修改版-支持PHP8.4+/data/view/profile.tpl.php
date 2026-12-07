<?php if(!defined('HDWIKI_ROOT')) exit('Access Denied');?>
<?php include $this->gettpl('header');?>
<script type="text/javascript">
	function expand(id){
		if(id=='usermanage'){
			$("ul#usermanage").toggle(); 
		}else{
			$('ul#userpms').toggle();
		}
	}
</script>
<div class="wrap hd_map">
	<a href="<?php echo WIKI_URL?>"><?php echo $setting['site_name']?></a> &gt; <a href="index.php?user-profile">个人管理</a> &gt; 个人资料</div>
<section class="wrap clearfix">
<div class="r group1 gl_manage_main bor-ccc">
	<h2 class="col-h2">个人资料</h2>
	<dl class="col-dl gr_info">
	<dd><a href="#" target="_blank" class="a-img2 l"><img id="userimage" alt="" src="<?php if($user['image'] == '') { ?>style/default/user.jpg<?php } else { ?><?php echo $user['image']?><?php } ?>"/></a></dd>
	<dd><span class="tl gray9">用户名:</span><?php echo $user['username']?> (<?php if($user['gender']==1) { ?>男<?php } else { ?>女<?php } ?>)</dd>
	<dd><span class="tl gray9">人气指数:</span><?php echo $user['views']?></dd>
	<dd><span class="tl gray9">总经验:</span><?php echo $user['credits']?>
	<?php if(isset($iscredit)) { ?> <a href="index.php?user-exchange">UC积分兑换</a><?php } ?>
	</dd>
	<dd><span class="tl gray9">头衔: </span><font color="<?php echo $user['color']?>"><?php echo $user['grouptitle']?></font>
	<?php for($i=0; $i<$user['editorstar'][3]; $i++) {?><img src="style/default/star_level3.gif"/><?php } ?>
	<?php for($i=0; $i<$user['editorstar'][2]; $i++) {?><img src="style/default/star_level2.gif"/><?php } ?>
	<?php for($i=0; $i<$user['editorstar'][1]; $i++) {?><img src="style/default/star_level1.gif"/><?php } ?></dd>
	<dd><span class="tl gray9">所在地: </span><?php echo $user['location']?></dd>
	<dd><span class="tl gray9">生日: </span><?php echo $user['birthday']?></dd>
	<dd><span class="tl gray9">注册时间: </span><?php echo $user['regtime']?></dd>
	<dd><span class="tl gray9">个人介绍:</span> <?php echo $user['signature']?></dd>
	</dl>
<div class="info_other">
	<h3 class="col-h2" >积分明细</h3>
	<table class="table" width="830">
	<thead>
	<tr>
		<td>总经验</td>
		<td>经验</td>
		<td>金币</td>
		<td>日常操作</td>
		<td>创建词条</td>
		<td>编辑</td>
		<td>删除词条</td>
		<td>宣传中心</td>
	</tr>
	</thead>
	<tbody>
	<tr>
		<td><?php echo $creditDetail['creditTotal']?> </td>
		<td><?php echo $user['credit2']?> </td>
		<td><?php echo $user['credit1']?> </td>
		<td><?php echo $creditDetail['dailyOperate']?> </td>
		<td><?php echo $creditDetail['createDoc']?></td>
		<td><?php echo $creditDetail['editDoc']?></td>
		<td><?php echo $creditDetail['removedDoc']?></td>
		<td><?php echo $creditDetail['promotion-visit']+$creditDetail['promotion-register']?></td>
	</tr>
	</tbody>
	</table>
</div>
</div>
<aside class="l group2">
<div class="sidebar bor-ccc gl_manage">
	<h2 class="col-h2 cblue"><span onclick="expand('usermanage');">个人资料</span></h2>	
	<ul id="usermanage">
		<li class="on"><a href="index.php?user-profile" target="_self">个人资料</a></li>
		<li><a href="index.php?user-editprofile" target="_self" >个人资料设置</a></li>
		<li><a href="index.php?user-editpass" target="_self">修改密码</a></li>
		<li><a href="index.php?user-editimage" target="_self">修改头像</a></li>
		<li><a href="index.php?doc-managesave" target="_self">词条保存草稿箱</a></li>
		<li><a href="index.php?user-invite" target="_self">邀请注册</a></li>
	</ul>
</div><div class="sidebar columns gl_manage">
	<h2 class="col-h2 cblue"><span onclick="expand('userpms');">短消息</span></h2>		
	<ul id="userpms">
		<li><a href="index.php?pms-box-inbox" target="_self">收件箱</a></li>
		<li><a href="index.php?pms-box-outbox" target="_self" >发件箱</a></li>
		<li><a href="index.php?pms-sendmessage" target="_self" >发消息</a></li>
		<li><a href="index.php?pms-box-drafts" target="_self">草稿箱</a></li>
		<li><a href="index.php?pms-blacklist" target="_self">忽略列表</a></li>
	</ul>
</div>
<div id="block_left"></div>
</aside>
</section>
<script type="text/javascript">
	$('#userimage').attr('src',$('#userimage').attr('src')+'?'+Math.random());
</script>
<?php include $this->gettpl('footer');?>