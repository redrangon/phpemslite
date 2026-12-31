<template>
	<el-card shadow="never" class="pagecontent">
		<div class="statusBar">
			<div class="statusItems">
				<span class="statusItem">
					<span class="label">采集开关</span>
					<el-tag :type="meta.auditStatus?.enabled ? 'success' : 'info'" size="small">
						{{ meta.auditStatus?.enabled ? '已开启' : '已关闭' }}
					</el-tag>
				</span>
				<span class="statusItem">
					<span class="label">模式</span>
					<span class="value">{{ meta.auditStatus?.mode || '-' }}</span>
				</span>
				<span class="statusItem">
					<span class="label">保留</span>
					<span class="value">{{ meta.auditStatus?.retentionDays || 0 }} 天</span>
				</span>
				<span class="statusItem">
					<span class="label">日志总量</span>
					<span class="value">{{ page.total }}</span>
				</span>
			</div>
			<el-button type="primary" plain :loading="verifying" @click="doVerify">
				校验哈希链
			</el-button>
		</div>
		<el-alert v-if="verifyResult" class="verifyAlert" :type="verifyResult.status === 'ok' ? 'success' : 'error'"
			:closable="true" show-icon @close="verifyResult = null">
			<template #title>
				<span v-if="verifyResult.status === 'ok'">
					哈希链完整，已校验 {{ verifyResult.checked }} 条日志
				</span>
				<span v-else>
					哈希链校验未通过，发现 {{ verifyResult.bad.length }} 处异常
				</span>
			</template>
			<div v-if="verifyResult.bad.length" class="badList">
				<div v-for="(bad, i) in verifyResult.bad" :key="i">
					<span v-if="bad.logid">第 {{ bad.logid }} 条：</span>{{ bad.reason }}
				</div>
			</div>
		</el-alert>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-form inline @submit.prevent class="searchbar">
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable placeholder="用户 / 动作 / 目标 / IP" class="w220"
						@keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="模块">
					<el-select v-model="search.module" clearable placeholder="全部模块" class="w150">
						<el-option v-for="(label, key) in meta.modules" :key="key" :label="label" :value="key" />
					</el-select>
				</el-form-item>
				<el-form-item label="结果">
					<el-select v-model="search.result" clearable placeholder="全部" class="w120">
						<el-option v-for="(label, key) in meta.results" :key="key" :label="label" :value="key" />
					</el-select>
				</el-form-item>
				<el-form-item label="风险">
					<el-select v-model="search.risk" clearable placeholder="全部" class="w120">
						<el-option v-for="(label, key) in meta.risks" :key="key" :label="label" :value="key" />
					</el-select>
				</el-form-item>
				<el-form-item label="时间">
					<el-date-picker v-model="dateRange" type="daterange" value-format="YYYY-MM-DD"
						range-separator="至" start-placeholder="开始日期" end-placeholder="结束日期"
						class="w240" @change="getData" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
				<el-button @click="resetSearch">重置</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" v-loading="loading" border stripe>
			<el-table-column prop="time" label="时间" width="170" />
			<el-table-column label="用户" width="140" show-overflow-tooltip>
				<template #default="{ row }">
					<span v-if="row.username">{{ row.username }}</span>
					<span v-else class="muted">游客</span>
				</template>
			</el-table-column>
			<el-table-column label="模块" width="100">
				<template #default="{ row }">{{ meta.modules[row.module] || row.module }}</template>
			</el-table-column>
			<el-table-column prop="action" label="动作" min-width="180" show-overflow-tooltip>
				<template #default="{ row }"><span class="mono">{{ row.action }}</span></template>
			</el-table-column>
			<el-table-column label="目标" min-width="150" show-overflow-tooltip>
				<template #default="{ row }">
					<span class="muted">{{ row.targetType }}</span>
					<span v-if="row.targetId"> / {{ row.targetId }}</span>
				</template>
			</el-table-column>
			<el-table-column label="结果" width="90" align="center">
				<template #default="{ row }">
					<el-tag :type="resultTag(row.result)" size="small" effect="light">
						{{ meta.results[row.result] || row.result }}
					</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="风险" width="90" align="center">
				<template #default="{ row }">
					<el-tag :type="riskTag(row.risk)" size="small" effect="plain">
						{{ meta.risks[row.risk] || row.risk }}
					</el-tag>
				</template>
			</el-table-column>
			<el-table-column prop="ip" label="IP" width="130" />
			<el-table-column label="操作" width="90" fixed="right">
				<template #default="{ row }">
					<el-button size="small" type="primary" link @click="openDetail(row.logid)">详情</el-button>
				</template>
			</el-table-column>
			<template #empty>
				<el-empty description="暂无审计日志" :image-size="80" />
			</template>
		</el-table>
		<div class="tablefooter">
			<span class="footerHint">共 {{ page.total }} 条，哈希链校验可发现篡改与删除</span>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<el-drawer v-model="showDetail" title="审计详情" size="560px" destroy-on-close>
		<div v-loading="detailLoading" class="detailBody">
			<template v-if="detail">
				<el-descriptions :column="1" border size="small">
					<el-descriptions-item label="日志编号">{{ detail.logid }}</el-descriptions-item>
					<el-descriptions-item label="时间">{{ detail.time }}</el-descriptions-item>
					<el-descriptions-item label="用户">
						{{ detail.username || '游客' }}
						<span v-if="detail.userId" class="muted">（ID {{ detail.userId }}）</span>
					</el-descriptions-item>
					<el-descriptions-item label="角色">{{ detail.role || '-' }}</el-descriptions-item>
					<el-descriptions-item label="模块">{{ meta.modules[detail.module] || detail.module }}</el-descriptions-item>
					<el-descriptions-item label="动作"><span class="mono">{{ detail.action }}</span></el-descriptions-item>
					<el-descriptions-item label="目标">
						{{ detail.targetType }}<span v-if="detail.targetId"> / {{ detail.targetId }}</span>
					</el-descriptions-item>
					<el-descriptions-item label="结果">
						<el-tag :type="resultTag(detail.result)" size="small">
							{{ meta.results[detail.result] || detail.result }}
						</el-tag>
					</el-descriptions-item>
					<el-descriptions-item label="风险">
						<el-tag :type="riskTag(detail.risk)" size="small" effect="plain">
							{{ meta.risks[detail.risk] || detail.risk }}
						</el-tag>
					</el-descriptions-item>
					<el-descriptions-item label="IP">{{ detail.ip || '-' }}</el-descriptions-item>
					<el-descriptions-item label="UA">{{ detail.ua || '-' }}</el-descriptions-item>
					<el-descriptions-item label="追踪号">{{ detail.traceId || '-' }}</el-descriptions-item>
				</el-descriptions>

				<div class="sectionTitle">附加信息</div>
				<pre class="jsonBlock">{{ prettyDetail }}</pre>

				<div class="sectionTitle">
					哈希校验
					<el-tag :type="hashValid ? 'success' : 'danger'" size="small" class="hashTag">
						{{ hashValid ? '通过' : '不匹配' }}
					</el-tag>
				</div>
				<el-descriptions :column="1" border size="small">
					<el-descriptions-item label="算法">{{ detail.hashAlgo || '-' }}</el-descriptions-item>
					<el-descriptions-item label="当前哈希">
						<span class="mono break">{{ detail.hash || '-' }}</span>
					</el-descriptions-item>
					<el-descriptions-item label="前序哈希">
						<span class="mono break">{{ detail.prevHash || '-' }}</span>
					</el-descriptions-item>
				</el-descriptions>
			</template>
		</div>
	</el-drawer>
</template>

<script>
import auditApi from '@/framework/api/admin/audit.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	data() {
		return {
			meta: { auditStatus: {}, modules: {}, results: {}, risks: {} },
			dataSource: [],
			search: { keyword: '', module: '', result: '', risk: '' },
			dateRange: [],
			loading: false,
			verifying: false,
			verifyResult: null,
			page: { current: 1, limit: 20, total: 0 },
			showDetail: false,
			detailLoading: false,
			detail: null,
			hashValid: false,
		};
	},
	mixins: [baseMixin],
	computed: {
		prettyDetail() {
			const d = this.detail?.details;
			if (!d || (typeof d === 'object' && Object.keys(d).length === 0)) return '（无）';
			return JSON.stringify(d, null, 2);
		},
	},
	async mounted() {
		await this.getMeta();
		await this.getData();
	},
	methods: {
		getMeta: async function () {
			try {
				this.meta = await auditApi.getMeta();
			} catch (e) {
				// 拦截器已提示
			}
		},
		getData: async function () {
			this.loading = true;
			try {
				const data = await auditApi.getLogList({
					page: this.page.current,
					limit: this.page.limit,
					keyword: this.search.keyword,
					module: this.search.module,
					result: this.search.result,
					risk: this.search.risk,
					start: this.dateRange?.[0] || '',
					end: this.dateRange?.[1] || '',
				});
				this.dataSource = data.items || [];
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
			} catch (e) {
				this.dataSource = [];
			} finally {
				this.loading = false;
			}
		},
		resetSearch: function () {
			this.search = { keyword: '', module: '', result: '', risk: '' };
			this.dateRange = [];
			this.page.current = 1;
			this.getData();
		},
		onPageChange: function (current) {
			this.page.current = current;
			this.getData();
		},
		onSizeChange: function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		},
		openDetail: async function (logid) {
			this.detail = null;
			this.showDetail = true;
			this.detailLoading = true;
			try {
				const data = await auditApi.getLogDetail(logid);
				this.detail = data.item;
				this.hashValid = !!data.hashValid;
			} catch (e) {
				this.showDetail = false;
			} finally {
				this.detailLoading = false;
			}
		},
		doVerify: async function () {
			this.verifying = true;
			try {
				this.verifyResult = await auditApi.verifyChain();
			} catch (e) {
				this.verifyResult = null;
			} finally {
				this.verifying = false;
			}
		},
		resultTag: function (result) {
			return { success: 'success', failure: 'warning', denied: 'danger', error: 'danger' }[result] || 'info';
		},
		riskTag: function (risk) {
			return { low: 'info', medium: 'warning', high: 'danger', critical: 'danger' }[risk] || 'info';
		},
	},
};
</script>

<style scoped>
.statusBar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 16px;
	flex-wrap: wrap;
}
.statusItems {
	display: flex;
	align-items: center;
	gap: 28px;
	flex-wrap: wrap;
}
.statusItem {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	font-size: 13px;
}
.statusItem .label {
	color: var(--el-text-color-secondary);
}
.statusItem .value {
	color: var(--el-text-color-primary);
	font-weight: 600;
}
.verifyAlert {
	margin-top: 12px;
}
.badList {
	margin-top: 6px;
	font-size: 12px;
	line-height: 1.8;
}
.mono {
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
}
.break {
	word-break: break-all;
}
.muted {
	color: var(--el-text-color-secondary);
}
.footerHint {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.detailBody {
	min-height: 120px;
}
.sectionTitle {
	margin: 18px 0 8px;
	font-size: 13px;
	font-weight: 600;
	color: var(--el-text-color-primary);
	display: flex;
	align-items: center;
	gap: 8px;
}
.hashTag {
	font-weight: 400;
}
.jsonBlock {
	margin: 0;
	padding: 10px 12px;
	background: var(--el-fill-color-light);
	border-radius: 4px;
	font-size: 12px;
	line-height: 1.7;
	max-height: 260px;
	overflow: auto;
	white-space: pre-wrap;
	word-break: break-all;
}
</style>