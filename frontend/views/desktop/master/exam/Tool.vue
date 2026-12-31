<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>
			<span style="font-size:16px;font-weight:600">批量工具</span>
		</template>
		<el-alert type="warning" :closable="false" show-icon title="后端尚未提供批量清理接口"
			description="页面结构已迁移，但 exam 模块没有对应的清理 action（Session/History 控制器只有增删改查与导出），因此按钮暂为禁用状态。待后端补齐接口后再接入。" />

		<div class="groupTitle">清除考试会话</div>
		<el-space style="padding:0 0 10px 10px" wrap>
			<span>清除范围：</span>
			<el-date-picker v-model="examsession" type="daterange" value-format="YYYY-MM-DD"
				start-placeholder="开始日期" end-placeholder="结束日期" class="w260" />
			<el-button type="primary" disabled>清除</el-button>
			<el-button type="danger" disabled>清除全部</el-button>
		</el-space>

		<div class="groupTitle">清除考试记录</div>
		<el-space style="padding:0 0 10px 10px" wrap>
			<span>清除范围：</span>
			<el-date-picker v-model="examhistory" type="daterange" value-format="YYYY-MM-DD"
				start-placeholder="开始日期" end-placeholder="结束日期" class="w260" />
			<el-button type="primary" disabled>清除</el-button>
			<el-button type="danger" disabled>清除全部</el-button>
		</el-space>

		<div class="groupTitle">清理在线用户</div>
		<el-space style="padding:0 0 10px 10px" wrap>
			<span>清除范围：</span>
			<el-date-picker v-model="usersession" type="daterange" value-format="YYYY-MM-DD"
				start-placeholder="开始日期" end-placeholder="结束日期" class="w260" />
			<el-button type="primary" disabled>清除</el-button>
			<el-button type="danger" disabled>清除全部</el-button>
		</el-space>
	</el-card>
</template>
<style scoped>
.groupTitle {
	font-size: 14px;
	font-weight: 600;
	border-left: 3px solid var(--el-color-primary);
	padding-left: 8px;
	margin: 18px 0 12px;
}
</style>
<script>
export default {
	data() {
		return {
			examsession: {},
			examhistory: {},
			usersession: {}
		};
	}
}
</script>