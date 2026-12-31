<template>
	<el-card shadow="never" class="pagecontent">
		<el-alert type="warning" :closable="false" show-icon class="tip">
			<template #title>附件管理尚未接入后端</template>
			<div class="tipText">
				当前 <code>app/Attach</code> 只有上传接口（<code>App/Upload</code>），既没有后台控制器，数据库里也没有
				<code>x2_attach</code> 相关表。本页保留占位，等后端补齐 <code>getAttachList / delAttach</code> 与数据表后，
				再按本页占位处接回列表。
			</div>
		</el-alert>
		<el-empty description="暂无数据（接口未接入）" />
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
		},{
			title:'附件管理',
			path:'/attach/type'
		}]});
	}
}
</script>
<style scoped>
.tip {
	margin-bottom: 12px;
}
.tipText {
	margin-top: 4px;
	line-height: 1.7;
	font-size: 13px;
}
.tipText code {
	padding: 1px 5px;
	border-radius: 3px;
	background: rgba(0, 0, 0, 0.06);
}
</style>