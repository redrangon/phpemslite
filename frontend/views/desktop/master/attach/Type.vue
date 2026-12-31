<template>
	<el-card shadow="never" class="pagecontent">
		<el-alert type="warning" :closable="false" show-icon class="tip">
			<template #title>附件类型尚未接入后端</template>
			<div class="tipText">
				本页原来依赖 <code>attach.getAttachTypes / addAttachType / modifyAttachType / delAttachType</code> 与
				<code>attach.columns.exts</code>，这些在 <code>framework/api/attach.js</code> 里都不存在，后端也没有对应接口。
				本页保留占位，等后端补齐后再接回列表与编辑弹层。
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
			title:'附件类型',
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