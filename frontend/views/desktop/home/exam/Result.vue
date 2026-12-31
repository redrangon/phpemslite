<template>
	<main class="frontLayBody">
		<frontBread tail="成绩单" back />
		<div class="pagecontent">
			<el-card v-if="history && history.ehid" shadow="never" class="blockCard">
				<template #header>
					<span class="cardTitle">{{ basic.basic }}</span>
				</template>
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="成绩单" name="1">
					<template v-if="history.ehstatus === 1">
						<div class="scoreHead">
							<h1 class="examName">{{ history.ehexam }}</h1>
							<div v-if="history.ehispass === 1" class="passTip pass">
								<el-icon :size="22"><IconFaceSmile /></el-icon><span>恭喜您通过考试！</span>
							</div>
							<div v-else class="passTip fail">
								<el-icon :size="22"><IconFaceCry /></el-icon><span>很遗憾，您没有通过考试！</span>
							</div>
							<div class="scoreMeta">
								<span>总分：{{ history.ehstats?.setting?.totalScore }}分</span>
								<span>合格分数线：{{ history.ehstats?.setting?.passMark }}分</span>
								<span>答卷耗时：{{ timeFormat(history.ehtime) }}</span>
							</div>
							<div class="paperScore">{{ Number(history.ehscore).toFixed(0) }}</div>
						</div>

						<h2 class="sectionTitle">试卷分析</h2>

						<el-table :data="typeRows" border style="width:100%;margin-bottom:18px">
							<el-table-column prop="questype" label="题型" min-width="140"></el-table-column>
							<el-table-column prop="total" label="总题数" width="110" align="center"></el-table-column>
							<el-table-column prop="right" label="答对题数" width="110" align="center"></el-table-column>
							<el-table-column prop="totalScore" label="总分" width="110" align="center"></el-table-column>
							<el-table-column prop="rightScore" label="得分" width="110" align="center"></el-table-column>
							<template #empty><el-empty description="暂无数据"></el-empty></template>
						</el-table>

						<el-table :data="pointRows" border class="w-full">
							<el-table-column prop="point" label="知识点" min-width="200" show-overflow-tooltip></el-table-column>
							<el-table-column prop="total" label="总题数" width="110" align="center"></el-table-column>
							<el-table-column prop="right" label="答对题数" width="110" align="center"></el-table-column>
							<el-table-column prop="rate" label="正确率" width="110" align="center"></el-table-column>
							<template #empty><el-empty description="暂无数据"></el-empty></template>
						</el-table>
					</template>

					<template v-else>
						<div class="scoreHead pending">
							<h1 class="examName">{{ history.ehexam }}</h1>
							<div class="scoreMeta">
								<span>总分：{{ history.ehstats?.setting?.totalScore }}分</span>
								<span>合格分数线：{{ history.ehstats?.setting?.passMark }}分</span>
								<span>答卷耗时：{{ timeFormat(history.ehtime) }}</span>
							</div>
						</div>
						<el-alert type="info" :closable="false" show-icon title="您已成功交卷，因本试卷包含主观题，请等待教师评卷后显示分数！"></el-alert>
					</template>
				</el-tab-pane>
			</el-tabs>
		</el-card>
		</div>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin],
	components: { frontBread },
	data() {
		return {
			tabCurrent: '1',
			ehid: 0,
			history: {},
			questionTypes: {},
			basic: {}
		};
	},
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	computed: {
		typeRows() {
			const a = this.history?.ehstats?.questionTypeAnalysis;
			if (!a || !a.totalTypeNumber) return [];
			const rows = [];
			Object.keys(a.totalTypeNumber).forEach((nid) => {
				const num = a.totalTypeNumber[nid];
				if (!(num > 0)) return;
				const rs = a.rightTypeScore?.[nid] ?? 0;
				rows.push({
					questype: this.questionTypes[nid]?.questype || ('题型' + nid),
					total: num,
					right: a.rightTypeNumber?.[nid] ?? 0,
					totalScore: a.totalTypeScore?.[nid] ?? 0,
					rightScore: Number(rs).toFixed(1)
				});
			});
			return rows;
		},
		pointRows() {
			const a = this.history?.ehstats?.pointAnalysis;
			if (!a || !a.totalPointNumber) return [];
			const rows = [];
			Object.keys(a.totalPointNumber).forEach((sid) => {
				const stat = a.totalPointNumber[sid];
				if (!(stat > 0)) return;
				const right = a.rightPointNumber?.[sid] ?? 0;
				rows.push({
					point: this.history?.points?.[sid] || ('知识点' + sid),
					total: stat,
					right: right,
					rate: ((100 * right) / stat).toFixed(1) + '%'
				});
			});
			return rows;
		}
	},
	async mounted() {
		this.ehid = this.$route.params.ehid;
		this.basic = this.authStore.basic;
		await Promise.all([this.getData(), this.getQuestionTypes()]);
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				this.history = await examApi.getHistoryStats(this.ehid);
			}, null, null);
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getQuestionTypes();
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
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.cardTitle {
	font-size: var(--pe-fs-lg);
	font-weight: 500;
	color: var(--el-text-color-primary);
}
.scoreHead {
	position: relative;
	padding: 6px 10px 10px;
}
.examName {
	margin: 0 0 12px;
	font-size: 24px;
	line-height: 1.6;
}
.passTip {
	display: flex;
	align-items: center;
	gap: 6px;
	font-size: 20px;
	font-weight: 700;
	margin-bottom: 14px;
}
.passTip.pass {
	color: var(--el-color-primary);
}
.passTip.fail {
	color: #ff5722;
}
.scoreMeta {
	display: flex;
	gap: 26px;
	color: #999999;
	flex-wrap: wrap;
}
.paperScore {
	position: absolute;
	top: 0;
	right: 10px;
	font-size: 96px;
	font-weight: bold;
	line-height: 1.2;
	color: #ff0000;
	letter-spacing: 5px;
	opacity: .85;
	pointer-events: none;
}
.scoreHead.pending {
	padding-bottom: 16px;
}
.sectionTitle {
	font-size: 18px;
	font-weight: 500;
	margin: 22px 0 12px;
}
</style>