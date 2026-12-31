<template>
	<el-card shadow="never" class="pagecontent">
		<div class="pageHead">
			<el-breadcrumb separator="/">
				<el-breadcrumb-item :to="{ path: '/desktop/home/exam' }">考试</el-breadcrumb-item>
				<el-breadcrumb-item>成绩排行</el-breadcrumb-item>
			</el-breadcrumb>
		</div>
		<el-alert
			type="warning"
			:closable="false"
			show-icon
			title="本页尚未接入"
			description="此页原实现依赖 v10 的 /exam.php（api=getscores）与 papermenu 组件，v12 后端未提供对应接口，暂无数据来源。是否重做待确认。"
			style="margin-bottom:14px;"
		></el-alert>
		<el-empty description="成绩排行暂无数据来源"></el-empty>
	</el-card>
</template>
<script>
export default {
	name: 'examScore',
	data() {
		return {};
	}
};
</script>
<style scoped>
.pageHead {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding-bottom: 12px;
}
</style>