<template>
	<main class="frontLayBody">
		<frontBread tail="答题记录" back />
		<el-card shadow="never" class="pagecontent pagecard-white">
			<el-tabs v-model="tabCurrent" @tab-change="onTabChange">
			<el-tab-pane name="1">
				<template #label><span class="tabtitle">模拟考试</span></template>
			</el-tab-pane>
			<el-tab-pane name="2">
				<template #label><span class="tabtitle">正式考试</span></template>
			</el-tab-pane>
		</el-tabs>

		<el-alert type="info" :closable="false" show-icon style="margin-bottom:12px;">
			<template #title>
				<span>您共进行了 <b>{{ page.total }}</b> 次考试。</span>
			</template>
		</el-alert>

		<el-table :data="histories" row-key="ehid" stripe class="w-full">
			<el-table-column prop="ehexam" label="试卷名称" min-width="180" show-overflow-tooltip />
			<el-table-column prop="ehstarttime" label="答题时间" width="165" />
			<el-table-column prop="ehendtime" label="交卷时间" width="165" />
			<el-table-column label="用时" width="95">
				<template #default="{ row }">{{ timeFormat(row.ehtime) }}</template>
			</el-table-column>
			<el-table-column label="得分" width="90">
				<template #default="{ row }">
					<span v-if="row.ehstatus === 1">{{ row.ehscore }}</span>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="230" fixed="right">
				<template #default="{ row }">
					<template v-if="row.ehstatus === 1">
						<el-button link type="primary" size="small" @click="toStats(row.ehid)">统计</el-button>
						<el-button link type="primary" size="small" @click="toView(row.ehid)">解析</el-button>
						<el-button link type="warning" size="small" @click="toRedo(row.ehid)">重做</el-button>
						<el-button v-if="row.ehtype !== 2" link type="danger" size="small" @click="delData(row.ehid)">删除</el-button>
					</template>
					<span v-else class="waitText">等待教师评分</span>
				</template>
			</el-table-column>
			<template #empty>
				<el-empty description="暂无答题记录"></el-empty>
			</template>
		</el-table>

		<div class="tablefooter" v-if="page.total > 0">
			<el-pagination
				v-model:current-page="page.current"
				v-model:page-size="page.limit"
				:total="page.total"
				layout="total, prev, pager, next"
				background
				@current-change="getData"
			></el-pagination>
		</div>
		</el-card>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	name: 'examHistory',
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	mixins: [baseMixin],
	components: { frontBread },
	data() {
		return {
			tabCurrent: '1',
			histories: [],
			page: {
				current: 1,
				limit: 20,
				total: 0
			},
			basic: {}
		};
	},
	async mounted() {
		this.basic = this.authStore.basic || {};
		if (this.basic.basicexam?.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
		} else {
			await this.getData();
		}
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getHistoryList({
					page: this.page.current,
					limit: this.page.limit,
					examType: this.tabCurrent
				});
				this.histories = data.data || [];
				this.page.current = Number(data.page) || 1;
				this.page.limit = Number(data.limit) || 20;
				this.page.total = Number(data.total) || 0;
			}, null, null);
		},
		onTabChange() {
			this.page.current = 1;
			this.getData();
		},
		toStats: function (ehid) {
			this.$router.push('/desktop/home/exam/result/' + ehid);
		},
		delData: function (ehid) {
			this.confirmDelete(async () => {
				await examApi.delHistory(ehid);
			}, this.getData);
		},
		timeFormat: function (time) {
			let format = 0;
			if (time >= 60) {
				if (time % 60) {
					format = parseInt(time / 60) + '分' + (time % 60) + '秒';
				} else {
					format = parseInt(time / 60) + '分';
				}
			} else {
				format = time + '秒';
			}
			return format;
		},
		toRedo: async function (ehid) {
			await this.execute(async () => {
				const data = await examApi.getReTestExamSession(ehid);
				this.$router.push({ path: '/desktop/home/exam/paper/' + data.sessionid });
			}, null, null);
		},
		toView: function (ehid) {
			this.$router.push('/desktop/home/exam/historyview/' + ehid);
		}
	}
};
</script>
<style scoped>
.waitText {
	color: #909399;
	font-size: 13px;
}

.tablefooter {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}
</style>