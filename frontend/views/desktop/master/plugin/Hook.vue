<template>
	<el-card shadow="never" class="pagecontent">
		<el-space wrap>
			<el-tag :type="check.healthy ? 'success' : 'danger'" effect="light">
				{{ check.healthy ? '清单与调用点一致' : '存在未登记或类型不一致的标签' }}
			</el-tag>
			<el-tag>清单 {{ check.catalog.length }} 个</el-tag>
			<el-tag>调用点 {{ check.calls.length }} 处</el-tag>
			<el-tag>运行期监听器 {{ check.runtime.length }} 个</el-tag>
			<el-button type="primary" size="small" @click="getData">重新核对</el-button>
		</el-space>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<el-tabs v-model="tab">
			<el-tab-pane label="清单" name="catalog">
				<el-table :data="check.catalog" size="small" stripe>
					<el-table-column prop="tag" label="标签" width="210" />
					<el-table-column label="类型" width="90">
						<template #default="{ row }">
							<el-tag :type="row.type === 'filter' ? 'info' : 'primary'">{{ row.type === 'filter' ? 'Filter' : 'Action' }}</el-tag>
						</template>
					</el-table-column>
					<el-table-column prop="summary" label="说明" min-width="200" show-overflow-tooltip />
					<el-table-column label="参数" width="240">
						<template #default="{ row }">
							<span v-for="p in row.params" :key="p.name" class="param">{{ p.name }}: {{ p.type }}</span>
						</template>
					</el-table-column>
					<el-table-column prop="source" label="触发位置" width="240" show-overflow-tooltip />
				</el-table>
			</el-tab-pane>
			<el-tab-pane label="问题" name="issues">
				<div v-if="check.undocumented.length" class="issueBlock">
					<div class="issueTitle">未登记标签（代码有、清单没有）</div>
					<el-table :data="check.undocumented" size="small" border>
						<el-table-column prop="tag" label="标签" width="200" />
						<el-table-column prop="sites" label="调用位置" />
					</el-table>
				</div>
				<div v-if="check.mismatched.length" class="issueBlock">
					<div class="issueTitle">类型不一致（Action / Filter 用错）</div>
					<el-table :data="check.mismatched" size="small" border>
						<el-table-column prop="tag" label="标签" width="200" />
						<el-table-column prop="expected" label="清单类型" width="100" />
						<el-table-column prop="kinds" label="实际用法" width="160" />
						<el-table-column prop="sites" label="位置" />
					</el-table>
				</div>
				<div v-if="check.pluginTags.length" class="issueBlock">
					<div class="issueTitle">插件自有标签（不纳入基线清单）</div>
					<el-table :data="check.pluginTags" size="small" border>
						<el-table-column prop="tag" label="标签" width="200" />
						<el-table-column prop="sites" label="调用位置" />
					</el-table>
				</div>
				<div v-if="check.unused.length" class="issueBlock">
					<div class="issueTitle">清单有、代码无调用点</div>
					<el-table :data="check.unused" size="small" border>
						<el-table-column prop="tag" label="标签" width="220" />
						<el-table-column prop="source" label="文档标注的位置" />
					</el-table>
				</div>
				<el-empty
					v-if="!check.undocumented.length && !check.mismatched.length && !check.unused.length"
					description="没有发现问题" />
			</el-tab-pane>
			<el-tab-pane label="调用点" name="calls">
				<el-table :data="check.calls" size="small" stripe>
					<el-table-column prop="file" label="文件" min-width="240" show-overflow-tooltip />
					<el-table-column prop="line" label="行" width="70" />
					<el-table-column prop="kind" label="用法" width="110" />
					<el-table-column prop="tag" label="标签" width="220" />
				</el-table>
			</el-tab-pane>
			<el-tab-pane label="运行期监听器" name="runtime">
				<el-table v-if="check.runtime.length" :data="check.runtime" size="small" stripe>
					<el-table-column prop="type" label="类型" width="80" />
					<el-table-column prop="tag" label="标签" width="220" />
					<el-table-column prop="priority" label="优先级" width="90" />
					<el-table-column prop="source" label="来源" width="110" />
					<el-table-column prop="callback" label="回调" min-width="200" show-overflow-tooltip />
				</el-table>
				<el-empty v-else description="当前没有已注册的监听器（插件都未启用时正常）" />
			</el-tab-pane>
		</el-tabs>
	</el-card>
</template>
<script>
import pluginApi from '@/framework/api/admin/plugin.js';

export default {
	data() {
		return {
			tab: 'catalog',
			check: { catalog: [], calls: [], runtime: [], undocumented: [], pluginTags: [], unused: [], mismatched: [], healthy: true },
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		async getData() {
			try {
				const res = await pluginApi.getHookCheck();
				this.check = {
					...this.check,
					...res,
					catalog: res.catalog || [],
					calls: res.calls || [],
					runtime: res.runtime || [],
					undocumented: (res.undocumented || []).map(this.joinSites),
					pluginTags: (res.pluginTags || []).map(this.joinSites),
					mismatched: (res.mismatched || []).map(this.joinSites),
					unused: res.unused || [],
				};
			} catch (e) {
				// 统一错误提示
			}
		},
		joinSites(row) {
			return { ...row, sites: (row.sites || []).join('\n'), kinds: (row.kinds || []).join(', ') };
		},
	},
};
</script>
<style scoped>
.param {
	display: inline-block;
	margin-right: 8px;
	color: var(--el-text-color-secondary);
	font-size: 12px;
}
.issueBlock {
	margin-bottom: 16px;
}
.issueTitle {
	font-weight: 600;
	margin-bottom: 8px;
	color: var(--el-text-color-primary);
}
:deep(.el-table .cell) {
	white-space: pre-line;
}
</style>