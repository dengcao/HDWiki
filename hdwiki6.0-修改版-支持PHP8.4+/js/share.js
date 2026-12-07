	//分享到显示
	var partakehover = null;
	$("#share_link").hover(function(){
		clearTimeout(partakehover);
		$("#share_btn").show();
	}, function(){
		clearTimeout(partakehover);
		partakehover = setTimeout(function(){
			$("#share_btn").fadeOut("normal");
		}, 500);
	});
	$("#share_btn").hover(function(){
		clearTimeout(partakehover);
		$("#share_btn").show();
	}, function(){
		partakehover = setTimeout(function(){
			$("#share_btn").fadeOut("normal");
		}, 500);
	});

	/*
	 * 分享按钮本地备用实现（QQ空间 / 微信）
	 *
	 * 背景：页面按钮由百度分享（bdimg.share.baidu.com）驱动。该服务虽仍可访问，
	 *       但属于外部依赖；且原按钮中的腾讯微博、开心网、人人网、印象笔记等
	 *       渠道均已停止服务，已从模板中删除，只保留 QQ空间 与 微信。
	 *
	 * 策略：百度分享加载成功时，它会接管按钮点击（data-cmd 生效）。
	 *       这里仅在其未接管时兜底：
	 *         - QQ空间：直接打开腾讯分享页（不依赖百度）
	 *         - 微信：弹出当前页面二维码浮层（复制链接供手机扫码）
	 */
	$(function(){
		function pageInfo(){
			var t = $.trim($('#doctitle').text() || document.title);
			var s = $.trim($("meta[name='description']").attr('content') || '');
			return {title: t, summary: s, url: location.href};
		}

		// QQ空间分享（本地实现，走腾讯官方分享地址）
		$('#share_btn').on('click', 'a.bds_qzone', function(e){
			// 若百度分享已接管（按钮被其注入处理），则不重复处理
			if ($(this).attr('data-bdshare-bound') === '1') { return; }
			e.preventDefault();
			var p = pageInfo();
			var img = ($('#firstimg').val() || '').replace(/^https?:/, location.protocol);
			var u = 'https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey'
				+ '?url=' + encodeURIComponent(p.url)
				+ '&title=' + encodeURIComponent(p.title)
				+ '&summary=' + encodeURIComponent(p.summary)
				+ (img ? '&pics=' + encodeURIComponent(img) : '');
			window.open(u, '', 'width=760,height=620,top=0,left=0,toolbar=no,menubar=no,scrollbars=yes,resizable=yes');
		});

		// 微信分享：二维码 + 可复制链接（二维码来自第三方，加载失败时只显示链接）
		$('#share_btn').on('click', 'a.bds_weixin', function(e){
			if ($(this).attr('data-bdshare-bound') === '1') { return; }
			e.preventDefault();
			var p = pageInfo();
			var qr = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' + encodeURIComponent(p.url);
			var safeUrl = p.url.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
			var html = ''
				+ '<div style="text-align:center;padding:10px;">'
				+   '<div style="margin-bottom:8px;font-size:13px;color:#666;">用微信「扫一扫」打开本页</div>'
				+   '<img src="' + qr + '" width="180" height="180" alt="二维码" '
				+        'onerror="this.style.visibility=\'hidden\';" />'
				+   '<div style="margin-top:6px;font-size:12px;color:#999;">或复制链接发送给微信好友</div>'
				+   '<div style="margin-top:6px;">'
				+     '<input type="text" readonly value="' + safeUrl + '" '
				+            'style="width:230px;padding:5px;border:1px solid #ddd;font-size:12px;text-align:center;" '
				+            'onclick="this.select();" />'
				+   '</div>'
				+ '</div>';
			if ($.dialog) {
				$.dialog({id:'hd_share_weixin', title:'分享到微信', width:300, content:html});
			} else {
				var w = window.open('', '', 'width=340,height=420');
				if (w) {
					w.document.write('<meta charset="utf-8"><title>分享到微信</title>' + html);
					w.document.close();
				}
			}
		});
	});

	//点击转帖到Kaixin001
	/*	$url = "http://www.kaixin001.com/repaste/share.php?rtitle="+encodeURI($.trim($("#doctitle").html()))+"&rurl="+encodeURI(document.location.href)+"&rcontent="+encodeURI($("meta[name='description']").attr("content"));
		$('.kaixin001').attr('href',$url).attr('target','_blank');

	//点击人人分享
	$(".renren").bind("click", function(){
		$("body").append("<div id=\"renren_repaste_div\" style=\"display:none;\"><form name=\"renren_repaste\" id=\"renren_repaste\" action=\"http://share.renren.com/share/buttonshare.do\" method=\"get\" target=\"_blank\"><input type=\"hidden\" name=\"link\" value=\"" + location.href + "\"></form></div>");
		$("#renren_repaste").submit();
		$("#renren_repaste").remove();	
		return false;
	});*/
	
	//新浪微博
	/*
	新浪微博分享后默认显示来自【新浪网内容分享】，如想修改来自 *** 信息，
	则修改下面代码当中 <input type="hidden" name="appkey" value=""> 的 value 值即可。
	
	方法1：新浪微博 【工具】 -> 【分享按钮】获取appkey，分享后显示来自【分享按钮】，
	方法2：http://open.t.sina.com.cn/ 申请appkey，需新浪认证，在认证之前显示来自【微博开放平台接口】。
	方法3：保持appkey的value值为空，那么将显示来自【新浪网内容分享】
	*/
	/*$(".sina_blog").bind("click", function(){
		var sinaminblogurl = location.href;
		var maxlength = 140;
		var ablelength = maxlength - sinaminblogurl.length / 2 - $("#doctitle").html().length - 7;
		var summary = $.trim($("meta[name='description']").attr("content"));
		if (ablelength > 50) {
			ablelength = 50;
		}
		if (summary.length > ablelength) {
			summary = summary.substr(0, ablelength - 2) + "……";
		}
		var content = $("#doctitle").val() + "  " + summary;
		var html = '<form name="sinaminblogform" id="sinaminblogform" action="http://v.t.sina.com.cn/share/share.php" method="get" target="_blank">' +'<input type="hidden" name="title" value="' +content +'"><input type="hidden" name="url" value="' +sinaminblogurl +'"><input type="hidden" name="content" value="utf-8"><input type="hidden" name="appkey" value=""></form>';
		$("body").append(html);
		$("#sinaminblogform").submit();
		$("#sinaminblogform").remove();
		return false;
	});*/