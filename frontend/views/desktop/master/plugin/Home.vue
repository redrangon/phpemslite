<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>插件管理</template>
		<div class="introText">
			<p>插件就是一个普通模块（<code>app/&lt;Plugin&gt;</code>），通过在 <code>Service/ModuleConfig.php</code> 里把 <code>type</code> 声明为非 <code>system</code> 变成插件；启用状态唯一事实来源是 <code>x2_system_app.appstatus</code>。</p>
			<p>停用的插件整条路由返回 404，其声明的 Hook 也不会注册；删除只移入 <code>storage/plugin/trash</code>，不会物理删除代码。</p>
		</div>
		<el-divider />
		<div class="envBar">
			<div class="envItem">
				<span class="envLabel">PHP 版本</span>
				<el-tag type="primary">{{ overview.environment.php || '-' }}</el-tag>
			</div>
			<div class="envItem">
				<span class="envLabel">表前缀</span>
				<el-tag>{{ overview.environment.prefix || '-' }}</el-tag>
			</div>
			<div class="envItem">
				<span class="envLabel">缓存表</span>
				<el-tag :type="overview.environment.cacheTable ? 'success' : 'danger'">{{ overview.environment.cacheTable ? '已就绪' : '缺失' }}</el-tag>
			</div>
			<div class="envItem">
				<span class="envLabel">迁移表</span>
				<el-tag :type="overview.environment.migrationTable ? 'success' : 'warning'">{{ overview.environment.migrationTable ? '已就绪' : '未建表' }}</el-tag>
			</div>
		</div>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<el-row :gutter="20">
			<el-col :xs="12" :sm="6">
				<div class="stat">
					<div class="num">{{ overview.summary.modules || 0 }}</div>
					<div class="label">模块总数</div>
				</div>
			</el-col>
			<el-col :xs="12" :sm="6">
				<div class="stat">
					<div class="num">{{ overview.summary.plugins || 0 }}</div>
					<div class="label">插件数量</div>
				</div>
			</el-col>
			<el-col :xs="12" :sm="6">
				<div class="stat">
					<div class="num">{{ overview.summary.enabled || 0 }}</div>
					<div class="label">已启用插件</div>
				</div>
			</el-col>
			<el-col :xs="12" :sm="6">
				<div class="stat">
					<div class="num">{{ overview.summary.unregistered || 0 }}</div>
					<div class="label">未登记插件</div>
				</div>
			</el-col>
		</el-row>
		<el-alert v-if="overview.dbAvailable === false" type="warning" :closable="false" show-icon style="margin-top:16px"
			:title="`system_app 不可用：${overview.dbError || ''}`" />
	</el-card>
</template>
<script>
import pluginApi from '@/framework/api/admin/plugin.js';

export default {
	data() {
		return {
			overview: { environment: {}, summary: {} },
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		async getData() {
			try {
				const res = await pluginApi.getOverview();
				this.overview = res || { environment: {}, summary: {} };
			} catch (e) {
				// 错误提示由 http 拦截器统一处理
			}
		},
	},
};
</script>
<style scoped>
.introText {
	line-height: 32px;
	color: var(--el-text-color-regular);
}
.introText p {
	margin: 0;
}
.introText code {
	background: var(--el-fill-color-light);
	padding: 2px 6px;
	border-radius: 3px;
	font-size: 12px;
	color: var(--el-color-primary);
}
.envBar{
	display:flex;
	flex-wrap:wrap;
	gap:12px 28px;
}
.envItem{
	display:flex;
	align-items:center;
	gap:8px;
}
.envLabel{
	color:var(--el-text-color-secondary);
	font-size:13px;
}
.stat {
	text-align: center;
	padding: 20px 0;
	background: var(--el-fill-color-lighter);
	border-radius: 8px;
}
.stat .num {
	font-size: 30px;
	font-weight: 600;
	color: var(--el-color-primary);
}
.stat .label {
	margin-top: 8px;
	color: var(--el-text-color-secondary);
}
</style>
