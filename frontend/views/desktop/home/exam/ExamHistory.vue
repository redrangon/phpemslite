<template>
	<main class="frontLayBody">
		<frontBread tail="考试记录" back />
		<el-card shadow="never" class="pagecontent">
			<el-tabs v-model="tabCurrent">
			<el-tab-pane name="1">
				<template #label><span class="tabtitle">考试记录</span></template>

				<el-alert type="info" :closable="false" show-icon style="margin-bottom:12px;">
					<template #title>
						<span>您共进行了 <b>{{ page.total }}</b> 次考试。</span>
					</template>
				</el-alert>

				<el-table :data="histories" row-key="ehid" stripe class="w-full">
					<el-table-column prop="ehexam" label="试卷名称" min-width="180" show-overflow-tooltip />
					<el-table-column prop="ehstarttime" label="答题时间" width="170" />
					<el-table-column prop="ehendtime" label="交卷时间" width="170" />
					<el-table-column label="用时" width="100">
						<template #default="{ row }">{{ timeFormat(row.ehtime) }}</template>
					</el-table-column>
					<el-table-column label="得分" width="100">
						<template #default="{ row }">
							<span v-if="row.ehstatus === 1">{{ row.ehscore }}</span>
							<el-tag v-else type="warning" size="small">待评分</el-tag>
						</template>
					</el-table-column>
					<template #empty>
						<el-empty description="暂无考试记录"></el-empty>
					</template>
				</el-table>

				<div class="tablefooter" v-if="page.total > 0">
					<el-pagination
						v-model:current-page="page.current"
						v-model:page-size="page.limit"
						:total="page.total"
						:layout="'total, prev, pager, next'"
						background
						@current-change="getData"
					></el-pagination>
				</div>
			</el-tab-pane>
		</el-tabs>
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
				limit: 10,
				total: 0
			},
			basic: {}
		};
	},
	async mounted() {
		this.basic = await examApi.getExamBasic();
		if (!this.basic.basicexam || this.basic.basicexam.model !== 2) {
			this.$router.replace('/desktop/home/exam/exercise');
		} else {
			await this.getData();
		}
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamHistoryList({
					page: this.page.current,
					limit: this.page.limit
				});
				this.histories = data.data || [];
				this.page.current = Number(data.page) || 1;
				this.page.limit = Number(data.limit) || 10;
				this.page.total = Number(data.total) || 0;
			}, null, null);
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
		}
	}
};
</script>
<style scoped>
.tablefooter {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}
</style>