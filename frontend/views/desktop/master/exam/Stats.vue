<template>
	<div class="examStats">
		<el-card shadow="never" class="pagecontent">
			<el-form :inline="true" class="searchbar">
				<el-form-item label="考场">
					<el-select v-model="filter.basicId" clearable placeholder="全部考场" style="width: 200px">
						<el-option v-for="b in options.basics" :key="b.basicid" :label="b.basic" :value="b.basicid" />
					</el-select>
				</el-form-item>
				<el-form-item label="科目">
					<el-select v-model="filter.subjectId" clearable placeholder="全部科目" style="width: 180px">
						<el-option v-for="s in options.subjects" :key="s.subjectid" :label="s.subject" :value="s.subjectid" />
					</el-select>
				</el-form-item>
				<el-form-item label="关键字">
					<el-input v-model="filter.keyword" clearable placeholder="题目/知识点/学员" />
				</el-form-item>
				<el-checkbox v-model="includeLow" label="包含低样本" />
				<el-button type="primary" @click="loadAll">查询</el-button>
			</el-form>
		</el-card>

		<el-row :gutter="12" class="statCards">
			<el-col :span="8">
				<el-card shadow="never"><div class="label">练习次数</div><div class="value">{{ overview.practice?.attempts || 0 }}</div></el-card>
			</el-col>
			<el-col :span="8">
				<el-card shadow="never"><div class="label">练习正确率</div><div class="value">{{ rate(overview.practice) }}</div></el-card>
			</el-col>
			<el-col :span="8">
				<el-card shadow="never"><div class="label">正式考试场次</div><div class="value">{{ overview.formal?.count || overview.formal?.total || 0 }}</div></el-card>
			</el-col>
		</el-row>

		<el-card shadow="never" class="pagecontent">
			<el-tabs v-model="tab" @tab-change="loadTab">
				<el-tab-pane label="题目错误榜" name="questions">
					<el-table :data="rows" v-loading="loading" size="small" border>
						<el-table-column prop="eanswerquestionid" label="题目ID" width="80" />
						<el-table-column prop="question" label="题目" min-width="260" show-overflow-tooltip />
						<el-table-column prop="typeName" label="题型" width="100" />
						<el-table-column prop="attempts" label="作答次数" width="90" />
						<el-table-column prop="wrong" label="错误次数" width="90" />
						<el-table-column label="错误率" width="90"><template #default="{row}">{{ percent(row.wrongrate) }}</template></el-table-column>
					</el-table>
				</el-tab-pane>
				<el-tab-pane label="知识点错误榜" name="points">
					<el-table :data="rows" v-loading="loading" size="small" border>
						<el-table-column prop="eanswerpointid" label="知识点ID" width="90" />
						<el-table-column prop="point" label="知识点" min-width="220" show-overflow-tooltip />
						<el-table-column prop="attempts" label="作答次数" width="90" />
						<el-table-column prop="wrong" label="错误次数" width="90" />
						<el-table-column label="错误率" width="90"><template #default="{row}">{{ percent(row.wrongrate) }}</template></el-table-column>
					</el-table>
				</el-tab-pane>
				<el-tab-pane label="题型分析" name="types">
					<el-table :data="rows" v-loading="loading" size="small" border>
						<el-table-column prop="typeName" label="题型" width="140" />
						<el-table-column prop="attempts" label="作答次数" width="100" />
						<el-table-column prop="wrong" label="错误次数" width="100" />
						<el-table-column prop="questions" label="题目数" width="90" />
						<el-table-column label="错误率" width="100"><template #default="{row}">{{ percent(row.wrongrate) }}</template></el-table-column>
					</el-table>
				</el-tab-pane>
				<el-tab-pane label="学员分析" name="users">
					<el-table :data="rows" v-loading="loading" size="small" border>
						<el-table-column prop="eansweruserid" label="用户ID" width="80" />
						<el-table-column prop="username" label="学员" min-width="140" />
						<el-table-column prop="attempts" label="作答次数" width="100" />
						<el-table-column prop="wrong" label="错误次数" width="100" />
						<el-table-column label="正确率" width="100"><template #default="{row}">{{ percent(row.rightrate ?? row.correctrate) }}</template></el-table-column>
						<el-table-column label="操作" width="80" fixed="right">
							<template #default="{ row }">
								<el-button link type="primary" @click="showUserDetail(row.eansweruserid ?? row.userId)">详情</el-button>
							</template>
						</el-table-column>
					</el-table>
				</el-tab-pane>
				<el-tab-pane label="趋势分析" name="trend">
					<el-table :data="trend" v-loading="loading" size="small" border>
						<el-table-column prop="date" label="日期" width="130" />
						<el-table-column prop="count" label="考试场次" width="110" />
						<el-table-column prop="avgScore" label="平均分" width="110" />
						<el-table-column label="通过率" width="110"><template #default="{row}">{{ row.passRate }}%</template></el-table-column>
					</el-table>
					<div class="subTitle">最近考试记录</div>
					<el-table :data="recent" size="small" border>
						<el-table-column prop="exam" label="试卷" min-width="160" show-overflow-tooltip />
						<el-table-column prop="passport" label="学员" width="150" show-overflow-tooltip />
						<el-table-column prop="score" label="分数" width="80" />
						<el-table-column label="是否通过" width="90"><template #default="{row}"><el-tag :type="row.isPass ? 'success' : 'danger'" size="small">{{ row.isPass ? '通过' : '未通过' }}</el-tag></template></el-table-column>
						<el-table-column label="开考时间" width="170"><template #default="{row}">{{ formatTime(row.time) }}</template></el-table-column>
					</el-table>
				</el-tab-pane>
				<el-tab-pane label="复核统计" name="reviews">
					<el-table :data="rows" v-loading="loading" size="small" border>
						<el-table-column prop="username" label="学员" width="120" />
						<el-table-column prop="point" label="知识点" min-width="130" show-overflow-tooltip />
						<el-table-column prop="question" label="题目" min-width="220" show-overflow-tooltip />
						<el-table-column prop="stage" label="阶段" width="70" />
						<el-table-column prop="streak" label="连对" width="70" />
						<el-table-column prop="wrongcount" label="错误次数" width="90" />
						<el-table-column label="下次复核" width="170"><template #default="{row}">{{ formatTime(row.nexttime) }}</template></el-table-column>
						<el-table-column label="状态" width="90"><template #default="{row}"><el-tag :type="row.overdue ? 'danger' : 'info'" size="small">{{ row.overdue ? '已到期' : '待复核' }}</el-tag></template></el-table-column>
					</el-table>
				</el-tab-pane>
			</el-tabs>
			<div v-if="tab !== 'trend'" class="pager">
				<el-pagination background layout="total, prev, pager, next" :total="total" v-model:current-page="page"
					:page-size="20" @current-change="loadTab" />
			</div>
		</el-card>

		<el-drawer v-model="detailVisible" title="学员统计详情" size="760px" destroy-on-close>
			<div v-loading="detailLoading">
				<template v-if="detail.user">
					<el-descriptions :column="2" border size="small">
						<el-descriptions-item label="账号">{{ detail.user.username }}</el-descriptions-item>
						<el-descriptions-item label="姓名">{{ detail.user.displayName }}</el-descriptions-item>
						<el-descriptions-item label="分组">{{ detail.user.groupName || '-' }}</el-descriptions-item>
						<el-descriptions-item label="用户ID">{{ detail.user.userId }}</el-descriptions-item>
					</el-descriptions>
					<div class="subTitle">练习概览</div>
					<el-row :gutter="12">
						<el-col :span="6"><el-card shadow="never"><div class="label">作答次数</div><div class="value small">{{ detail.summary?.attempts || 0 }}</div></el-card></el-col>
						<el-col :span="6"><el-card shadow="never"><div class="label">正确率</div><div class="value small">{{ rate(detail.summary) }}</div></el-card></el-col>
						<el-col :span="6"><el-card shadow="never"><div class="label">正式考试</div><div class="value small">{{ detail.formal?.count || 0 }}</div></el-card></el-col>
						<el-col :span="6"><el-card shadow="never"><div class="label">待复核</div><div class="value small">{{ detail.review?.count || 0 }}</div></el-card></el-col>
					</el-row>
					<div class="subTitle">薄弱题型</div>
					<el-table :data="detail.weakTypes || []" size="small" border>
						<el-table-column prop="typeName" label="题型" min-width="140" />
						<el-table-column prop="attempts" label="作答次数" width="100" />
						<el-table-column prop="wrong" label="错误次数" width="100" />
						<el-table-column label="正确率" width="100"><template #default="{row}">{{ percent(row.rightrate ?? row.correctrate ?? row.accuracy) }}</template></el-table-column>
					</el-table>
					<div class="subTitle">薄弱知识点</div>
					<el-table :data="detail.weakPoints || []" size="small" border>
						<el-table-column prop="point" label="知识点" min-width="180" show-overflow-tooltip />
						<el-table-column prop="attempts" label="作答次数" width="100" />
						<el-table-column prop="wrong" label="错误次数" width="100" />
						<el-table-column label="正确率" width="100"><template #default="{row}">{{ percent(row.rightrate ?? row.correctrate ?? row.accuracy) }}</template></el-table-column>
					</el-table>
					<div class="subTitle">最近正式考试</div>
					<el-table :data="detail.formalRecent || []" size="small" border>
						<el-table-column prop="exam" label="试卷" min-width="160" show-overflow-tooltip />
						<el-table-column prop="score" label="分数" width="80" />
						<el-table-column label="是否通过" width="90"><template #default="{row}"><el-tag :type="row.isPass ? 'success' : 'danger'" size="small">{{ row.isPass ? '通过' : '未通过' }}</el-tag></template></el-table-column>
						<el-table-column label="开考时间" width="170"><template #default="{row}">{{ formatTime(row.time) }}</template></el-table-column>
					</el-table>
				</template>
				<el-empty v-else description="暂无详情" />
			</div>
		</el-drawer>
	</div>
</template>

<script>
import examApi from '@/framework/api/admin/exam.js';

export default {
	name: 'ExamStats',
	data() {
		return {
			loading: false,
			tab: 'questions',
			options: { basics: [], subjects: [] },
			filter: { basicId: '', subjectId: '', keyword: '' },
			includeLow: false,
			overview: {},
			rows: [],
			trend: [],
			recent: [],
			detailVisible: false,
			detailLoading: false,
			detail: {},
			total: 0,
			page: 1
		};
	},
	mounted() {
		this.init();
	},
	methods: {
		params() {
			return {
				...this.filter,
				includeLow: this.includeLow ? 1 : 0,
				page: this.page,
				limit: 20
			};
		},
		async init() {
			try {
				const data = await examApi.getStatsFilters();
				this.options = { basics: data?.basics || [], subjects: data?.subjects || [] };
				await this.loadAll();
			} catch (e) {
				this.$message?.error?.(e?.message || '统计数据加载失败');
			}
		},
		async loadAll() {
			this.page = 1;
			try {
				this.overview = await examApi.getStatsOverview(this.params()) || {};
			} catch (e) {
				this.overview = {};
			}
			await this.loadTab();
		},
		async loadTab() {
			this.loading = true;
			try {
				if (this.tab === 'trend') {
					const data = await examApi.getStatsTrend(this.params());
					this.trend = data?.trend || [];
					this.recent = data?.recent || [];
					this.rows = [];
					this.total = 0;
					return;
				}
				const fn = {
					questions: examApi.getStatsQuestions,
					points: examApi.getStatsPoints,
					types: examApi.getStatsTypes,
					users: examApi.getStatsUsers,
					reviews: examApi.getStatsReviews
				}[this.tab] || examApi.getStatsQuestions;
				const data = await fn(this.params());
				this.rows = data?.data || [];
				this.total = Number(data?.total || 0);
			} catch (e) {
				this.rows = [];
				this.total = 0;
				this.$message?.error?.(e?.message || '统计列表加载失败');
			} finally {
				this.loading = false;
			}
		},
		async showUserDetail(id) {
			if (!id) return;
			this.detailVisible = true;
			this.detailLoading = true;
			this.detail = {};
			try {
				this.detail = await examApi.getStatsUserDetail(id, {
					basicId: this.filter.basicId,
					subjectId: this.filter.subjectId
				}) || {};
			} catch (e) {
				this.$message?.error?.(e?.message || '学员详情加载失败');
			} finally {
				this.detailLoading = false;
			}
		},
		formatTime(v) {
			const n = Number(v || 0);
			if (!n) return '-';
			const d = new Date(n * 1000);
			const p = (x) => String(x).padStart(2, '0');
			return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())} ${p(d.getHours())}:${p(d.getMinutes())}`;
		},
		percent(v) {
			const n = Number(v || 0);
			return `${(n <= 1 ? n * 100 : n).toFixed(1)}%`;
		},
		rate(summary) {
			if (!summary) return '-';
			const v = summary.rate ?? summary.rightrate ?? summary.accuracy;
			return v === undefined ? '-' : this.percent(v);
		}
	}
};
</script>
<style scoped>
.statCards { margin-bottom: 12px; }
.statCards .label { color: #909399; font-size: 13px; }
.statCards .value { font-size: 24px; font-weight: 600; margin-top: 6px; }
.pager { display: flex; justify-content: flex-end; margin-top: 12px; }
.subTitle { margin: 16px 0 8px; font-weight: 600; color: #303133; }
.statCards .value.small { font-size: 20px; }
</style>