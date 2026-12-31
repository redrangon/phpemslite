<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable placeholder="插件标识/名称/供应方" class="w220" @keyup.enter="refresh" />
				</el-form-item>
				<el-form-item label="类型">
					<el-select v-model="search.type" clearable placeholder="全部" class="w140">
						<el-option value="system" label="系统功能" />
						<el-option value="plugin" label="插件" />
					</el-select>
				</el-form-item>
				<el-form-item label="状态">
					<el-select v-model="search.status" clearable placeholder="全部" class="w150">
						<el-option value="system" label="系统功能" />
						<el-option value="enabled" label="已启用" />
						<el-option value="disabled" label="已停用" />
						<el-option value="unregistered" label="未登记" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="refresh">搜索</el-button>
				<el-button @click="doScan">扫描插件</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" row-key="key" stripe>
			<el-table-column prop="key" label="标识" width="140" />
			<el-table-column prop="name" label="名称" min-width="160" show-overflow-tooltip />
			<el-table-column label="类型" width="110">
				<template #default="{ row }">
					<el-tag :type="row.isSystem ? 'primary' : 'info'">{{ row.typeText }}</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="状态" width="100">
				<template #default="{ row }">
					<el-tag :type="statusColor(row.status)">{{ row.statusText }}</el-tag>
				</template>
			</el-table-column>
			<el-table-column prop="version" label="版本" width="90" />
			<el-table-column prop="hookCount" label="Hook 数" width="90" />
			<el-table-column label="安装信息" width="170">
				<template #default="{ row }">
					<span v-if="row.isSystem" class="muted">-</span>
					<span v-else>{{ row.installStateText }}（{{ row.migrationTotal - row.migrationPending }}/{{ row.migrationTotal }}）</span>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="250" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showDetail(row)">详情</el-button>
					<template v-if="row.isPlugin">
						<!-- 插件类型模块的管理入口：页面没做完时按钮仍可点，点了给出明确说明 -->
						<el-tooltip :content="hasAdminPage(row) ? '进入该插件的后台管理' : '后台页面尚未完成'" placement="top">
							<el-button link type="success" size="small" @click="enterModule(row)">管理</el-button>
						</el-tooltip>
						<el-button v-if="!row.enabled" link type="primary" size="small" @click="doEnable(row)">启用</el-button>
						<el-button v-else link type="warning" size="small" @click="doDisable(row)">停用</el-button>
						<el-button v-if="row.canDelete" link type="danger" size="small" @click="doRemove(row)">回收站</el-button>
					</template>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<span></span>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="getData" />
		</div>
	</el-card>
	<el-dialog v-model="showDetailPage" title="插件详情" width="760px" top="8vh" destroy-on-close>
		<div v-if="detail" class="detailBody">
			<el-descriptions :column="2" border size="small">
				<el-descriptions-item label="标识">{{ detail.key }}</el-descriptions-item>
				<el-descriptions-item label="名称">{{ detail.name }}</el-descriptions-item>
				<el-descriptions-item label="类型">{{ detail.typeText }}</el-descriptions-item>
				<el-descriptions-item label="状态">{{ detail.statusText }}</el-descriptions-item>
				<el-descriptions-item label="版本">{{ detail.version || '-' }}</el-descriptions-item>
				<el-descriptions-item label="供应方">{{ detail.vendor }}</el-descriptions-item>
				<el-descriptions-item label="目录">{{ detail.path }}</el-descriptions-item>
				<el-descriptions-item label="后台入口">{{ detail.adminUrl || '-' }}</el-descriptions-item>
				<el-descriptions-item label="Hook 注册类">{{ detail.hookRegistrar || '-' }}</el-descriptions-item>
				<el-descriptions-item label="安装状态">{{ detail.installStateText }}</el-descriptions-item>
			</el-descriptions>
			<el-tabs v-model="detailTab" style="margin-top:16px">
				<el-tab-pane label="监听器" name="hooks">
					<el-table v-if="detail.listeners.length" :data="detail.listeners" size="small" border>
						<el-table-column prop="type" label="类型" width="80" />
						<el-table-column prop="tag" label="标签" min-width="180" />
						<el-table-column prop="priority" label="优先级" width="90" />
						<el-table-column prop="callback" label="回调" min-width="180" show-overflow-tooltip />
					</el-table>
					<el-empty v-else description="没有注册监听器" />
				</el-tab-pane>
				<el-tab-pane label="依赖" name="deps">
					<el-table v-if="detail.dependencies.length" :data="detail.dependencies" size="small" border>
						<el-table-column prop="key" label="标识" width="140" />
						<el-table-column prop="name" label="名称" min-width="140" />
						<el-table-column prop="enabled" label="启用" width="100" />
						<el-table-column prop="missing" label="缺失" width="100" />
					</el-table>
					<el-empty v-else description="无依赖" />
				</el-tab-pane>
				<el-tab-pane label="迁移" name="migrations">
					<el-table v-if="detail.migrations.length" :data="detail.migrations" size="small" border>
						<el-table-column prop="name" label="文件" min-width="220" show-overflow-tooltip />
						<el-table-column prop="statusText" label="状态" width="100" />
						<el-table-column prop="drift" label="漂移" width="80" />
					</el-table>
					<el-empty v-else description="没有数据库迁移" />
				</el-tab-pane>
			</el-tabs>
		</div>
		<template #footer>
			<el-button @click="showDetailPage = false">关闭</el-button>
		</template>
	</el-dialog>
</template>
<script>
import pluginApi from '@/framework/api/admin/plugin.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ElMessage } from 'element-plus';

export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			search: { keyword: '', type: '', status: '' },
			page: { current: 1, limit: 20, total: 0 },
			detail: null,
			detailTab: 'hooks',
			showDetailPage: false,
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		/**
		 * 插件在前端是否有管理页。
		 *
		 * 路由兜底是 `/ :catchAll(.*)` → redirect 到 Error 页（name='NotFound'），
		 * 所以命中 NotFound 就说明没做页面。插件后台约定挂在 /desktop/master/<key>。
		 */
		hasAdminPage(row) {
			const resolved = this.$router.resolve('/desktop/master/' + row.key);
			const last = resolved.matched[resolved.matched.length - 1];
			return !!(last && last.name !== 'NotFound');
		},
		enterModule(row) {
			if (!this.hasAdminPage(row)) {
				ElMessage.warning(`「${row.name}」的后台页面还没做，补齐后才能从这里进入`);
				return;
			}
			this.$router.push('/desktop/master/' + row.key);
		},
		refresh() {
			this.page.current = 1;
			this.getData();
		},
		async getData() {
			try {
				const res = await pluginApi.getModules({
					...this.search,
					page: this.page.current,
					limit: this.page.limit,
				});
				this.dataSource = res.data || [];
				this.page.total = res.total || 0;
			} catch (e) {
				// 统一错误提示
			}
		},
		statusColor(status) {
			return { system: 'primary', enabled: 'success', disabled: 'warning', unregistered: 'danger' }[status] || 'info';
		},
		async showDetail(row) {
			try {
				this.detail = await pluginApi.getDetail(row.key);
				this.detailTab = 'hooks';
				this.showDetailPage = true;
			} catch (e) {
				// 统一错误提示
			}
		},
		async doScan() {
			try {
				const res = await pluginApi.scan();
				ElMessage.success(res.msg || '扫描完成');
				this.refresh();
			} catch (e) {
				// 统一错误提示
			}
		},
		doEnable(row) {
			this.confirmOperate(`确定启用插件「${row.name}」？`, async () => {
				await pluginApi.enable(row.key);
				ElMessage.success('插件已启用');
				this.getData();
			});
		},
		doDisable(row) {
			this.confirmOperate(`停用后「${row.name}」的路由与 Hook 立即失效，确定继续？`, async () => {
				await pluginApi.disable(row.key);
				ElMessage.success('插件已停用');
				this.getData();
			});
		},
		doRemove(row) {
			this.confirmOperate(`将把「${row.name}」目录移入回收站并删除登记记录，确定继续？`, async () => {
				const res = await pluginApi.remove(row.key);
				ElMessage.success(res.msg || '已移入回收站');
				this.getData();
			});
		},
	},
};
</script>
<style scoped>
.detailBody {
	line-height: 28px;
}
.muted {
	color: var(--el-text-color-placeholder);
}
</style>
