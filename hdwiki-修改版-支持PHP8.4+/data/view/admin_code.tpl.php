<?php if(!defined('HDWIKI_ROOT')) exit('Access Denied');?>
<?php include $this->gettpl('admin_header');?>
<p class="map">全局：基本设置</p>
<p class="sec_nav">基本设置：<a href="index.php?admin_channel"> <span>频道管理</span></a> <a href="index.php?admin_setting-cache"> <span>缓存设置</span></a> <a href="index.php?admin_setting-seo"><span>SEO设置</span></a> <a href="index.php?admin_setting-code" class="on"><span>验证码</span></a> <a href="index.php?admin_setting-time" ><span>时间设置</span></a> <a href="index.php?admin_setting-cookie" ><span>COOKIE设置</span></a> <a href="index.php?admin_setting-credit" ><span>经验金币设置</span></a> <a href="index.php?admin_setting-logo" ><span>LOGO设置</span></a> <a href="index.php?admin_setting-api"><span>API 接口</span></a></p>
<h3 class="col-h3">验证码</h3>
<form method="POST" action="index.php?admin_setting-code">
	<table class="table">
		<tr>
			<td width="180px;"><span>验证码</span>设置验证码字符组合</td>
			<td>
				<label><input type="radio"  name="checkcode" value="0" <?php if($checkcode=='0') { ?>checked<?php } ?>/>数字+英文</label>
				&nbsp;&nbsp;&nbsp;&nbsp;
				<label><input type="radio"  name="checkcode" value="1" <?php if($checkcode=='1') { ?>checked<?php } ?>/>数字</label>
				&nbsp;&nbsp;&nbsp;&nbsp;
				<label><input type="radio"  name="checkcode" value="2" <?php if($checkcode=='2') { ?>checked<?php } ?>/>英文</label>
				&nbsp;&nbsp;&nbsp;&nbsp;
				<label><input type="radio"  name="checkcode" value="3" <?php if($checkcode=='3') { ?>checked<?php } ?>/>关闭</label>
			</td>
		</tr>
		<tr>
			<td colspan="2">
				<input class="inp_btn" name="codesubmit" type="submit" value="保 存" />&nbsp;&nbsp;
				<input class="inp_btn" type="reset" value="重置" />
			</td>
		</tr>
	</table>
</form>
<?php include $this->gettpl('admin_footer');?>