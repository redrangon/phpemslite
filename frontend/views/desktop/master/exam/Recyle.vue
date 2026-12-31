<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>
			<span style="font-size:16px;font-weight:600">试题回收站</span>
		</template>
		<el-alert type="warning" :closable="false" show-icon title="回收站功能在前后端均未实现"
			description="原页面引用的 exam.clearRecyle / exam.finaldelQuestion / restoreQuestion / getRowsQuestionList 等接口在 framework/api/exam.js 与 Master 控制器中都不存在，题目删除为物理删除（只移除关系记录）。因此本页暂为占位，等功能补齐后再接入。" />
		<el-empty description="暂无可回收的试题" style="margin-top:20px" />
	</el-card>
</template>
<style scoped></style>
<script>
export default {
	data() {
		return {}
	}
}
</script>