<script setup lang="ts">
</script>
<template>
	<div class="login_container">
		<el-row class="login_inner">
			<el-col :span="15" class="brand_col">
				<h1 class="login_title">PHPEMS 12 LITE</h1>
				<p class="login_subtitle">基于PHP + VUE开发的开源在线考试学习系统</p>
				<el-row :gutter="30">
					<el-col :span="8"><img class="login_pic" src="../../../../assets/images/pic1.png" alt=""></el-col>
					<el-col :span="8" class="login_pic_center"><img class="login_pic" src="../../../../assets/images/pic2.png" alt=""></el-col>
					<el-col :span="8" class="login_pic_right"><img class="login_pic" src="../../../../assets/images/pic3.png" alt=""></el-col>
				</el-row>
				<div class="textinfo">
					<p>推荐浏览器 ： Firefox、 Chrome、 Edge</p>
					<p>推荐分辨率 ： 1366 * 768 及以上</p>
				</div>
			</el-col>
			<el-col :span="1" class="space_col"></el-col>
			<el-col :span="8" class="form_col">
				<router-view />
			</el-col>
		</el-row>
		<div class="footer">
			Copyright&nbsp;&nbsp;2024-2026&nbsp;&nbsp;新乡市落笔千言网络技术有限公司
		</div>
	</div>
</template>
<style scoped>
@import "@/assets/css/desktop/auth.css";
.login_inner{
	width:1100px;
	max-width:100%;
	padding:20vh 15px 0 15px;
	box-sizing:border-box;
	margin-left:auto;
	margin-right:auto;
}
.login_title{
	margin:0;
	line-height:80px;
	color:#FFFFFF;
	font-weight:600;
	font-size:36px;
}
.login_subtitle{
	margin:0 0 40px;
	font-size:20px;
	color:#FFFFFF;
	font-weight:600;
}
.login_pic{
	width:100%;
}
.login_pic_center{
	text-align:center;
}
.login_pic_right{
	text-align:right;
}
.textinfo{
	margin-top:24px;
	padding:10px 0px;
	background-color: rgba(0,0,0,0.3);
	color:#FFFFFF;
	text-align: center;
}
.textinfo p{
	margin:2px 0;
	font-size:13px;
}
/* 窄屏（<1100px）隐藏左侧品牌区，表单占满整行 */
@media (max-width: 1100px){
	.brand_col,
	.space_col{
		display:none;
	}
	.form_col{
		max-width:440px;
		flex:0 0 100%;
		margin:0 auto;
	}
	.textinfo{
		display:none;
	}
}
</style>