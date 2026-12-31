<template>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">
			<p>安全审计以系统模块运行，不受插件启停开关影响，避免被一键关闭。</p>
			<p>是否真正采集日志由 <code>lib/Config/Audit/Audit.php</code> 的 <code>enabled</code> 开关控制，也可用环境变量 <code>AUDIT_ENABLED</code> 覆盖。</p>
			<p>所有日志按写入顺序串成哈希链，可在日志列表中一键校验，任何一条被改动或删除都会被发现。</p>
		</div>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<el-descriptions title="当前采集状态" :column="3" border v-loading="loading">
			<el-descriptions-item label="采集开关">
				<el-tag :type="status.enabled ? 'success' : 'info'">
					{{ status.enabled ? '已开启' : '已关闭' }}
				</el-tag>
			</el-descriptions-item>
			<el-descriptions-item label="采集模式">{{ status.mode || '-' }}</el-descriptions-item>
			<el-descriptions-item label="日志保留">{{ status.retentionDays || 0 }} 天</el-descriptions-item>
			<el-descriptions-item label="记录后台访问">{{ status.logAdminAccess ? '是' : '否' }}</el-descriptions-item>
			<el-descriptions-item label="记录模型变更">{{ status.logModelChanges ? '是' : '否' }}</el-descriptions-item>
			<el-descriptions-item label="日志总量">
				<el-button type="primary" link @click="$router.push('/desktop/master/audit/log')">查看日志</el-button>
			</el-descriptions-item>
		</el-descriptions>
	</el-card>
</template>

<script>
import auditApi from '@/framework/api/admin/audit.js';

export default {
	data() {
		return {
			loading: false,
			status: {},
		};
	},
	async mounted() {
		this.loading = true;
		try {
			const data = await auditApi.getMeta();
			this.status = data.auditStatus || {};
		} catch (e) {
			// 拦截器已提示，这里保持页面可用的空状态
		} finally {
			this.loading = false;
		}
	},
};
</script>

<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	color: var(--el-text-color-regular);
	line-height: 1.9;
}
.quoteBlock p {
	margin: 0;
}
.quoteBlock code {
	background: rgba(0, 0, 0, .06);
	padding: 1px 5px;
	border-radius: 3px;
	font-size: 12px;
}
</style>