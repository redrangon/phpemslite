<template>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">本模块用于对上传文件的配置及管理</div>
	</el-card>
</template>
<script>
export default {
	data() {
		return {
		}
	},
	emits: ['setVal'],
	created() {
		this.$emit('setVal',{bcmus:[{
			title:'首页',
			path:'/'
		},{
			title:'附件',
			path:'/attach'
		}]});
	}
}
</script>
<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	color: var(--el-text-color-regular);
}
</style>