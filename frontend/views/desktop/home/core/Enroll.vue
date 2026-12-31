<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<div class="deadHead">
				<el-icon :size="18" color="#e6a23c"><WarningFilled /></el-icon>
				<span>我的报名（功能尚未接入）</span>
			</div>
			<el-alert type="warning" :closable="false" show-icon
				title="本页原有实现已不可用"
				description="原页面依赖的 framework/api/plan.js 模块在项目中不存在，且引用了未定义的 user / plan 变量、字段名与 data 不一致，同时没有任何路由挂在它上面。按 Element Plus 迁移规范先保留占位，待报名（Plan）模块补齐后端接口后再接入。">
			</el-alert>
			<el-empty description="暂无可报名的培训计划"></el-empty>
		</el-card>
	</div>
</template>
<script setup>
</script>
<style scoped>
.blockCard {
	border-radius: 10px;
}
.deadHead {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 16px;
	font-weight: 600;
	padding: 2px 0 14px;
}
</style>