<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableTitle">试卷批改</div>
		<el-table :data="dataSource" row-key="ehid" class="w-full">
			<el-table-column prop="ehid" label="ID" width="70" />
			<el-table-column prop="ehexam" label="试卷名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="类型" width="110">
				<template #default="{ row }">
					<span v-if="row.ehtype === 2">正式考试</span>
					<span v-else>模拟考试</span>
				</template>
			</el-table-column>
			<el-table-column prop="ehstarttime" label="开考时间" width="180" />
			<el-table-column prop="ehtime" label="耗时（秒）" width="110" />
			<el-table-column label="操作" width="90" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showDecide(row.ehid)">评分</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showDecidePage" title="评分" width="800px" append-to-body>
		<div class="decideBox">
			<div v-for="(question, qid) in subjectiveQuestions" :key="qid" class="qBlock">
				<div class="qTitle">第{{ qid + 1 }}题</div>
				<div v-if="question.parent" class="question" v-html="question.parent"></div>
				<div class="question" v-html="question.question"></div>
				<div class="quoteBlock">标准答案：</div>
				<div class="question" v-html="question.questionanswer"></div>
				<div class="quoteBlock">考生答案：</div>
				<div class="question" v-html="userAnswers?.[question.questionid]"></div>
				<div class="quoteBlock">评分：（本题满分：{{ maxScores[question.questionid] }}分）</div>
				<el-space wrap>
					<el-input-number v-model="examScore[question.questionid.toString()]" :max="maxScores[question.questionid]"
						:min="0" :step="0.5" :placeholder="`本题满分${maxScores[question.questionid]}分,请填写分数`" class="w260" />
					<el-button v-if="!$route.path.startsWith('/desktop/teach')" type="primary" @click="AiAsnalysis({
						...question,
						maxscore: maxScores[question.questionid],
						answer: userAnswers?.[question.questionid] ?? null
					})">AI建议</el-button>
				</el-space>
			</div>
			<el-empty v-if="subjectiveQuestions.length === 0" description="本次考试没有需要人工评分的题目" />
		</div>
		<template #footer>
			<el-button @click="showDecidePage = false">取消</el-button>
			<el-button type="primary" @click="setScore">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.question {
	font-size: 16px;
	line-height: 2;
	padding: 10px 0 20px 0;
}
.decideBox {
	max-height: 65vh;
	overflow-y: auto;
	padding-right: 6px;
}
.qBlock {
	margin-bottom: 18px;
}
.qTitle {
	font-size: 14px;
	font-weight: 600;
	border-left: 3px solid var(--el-color-primary);
	padding-left: 8px;
	margin: 12px 0;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { ElMessageBox } from 'element-plus';

export default {
	mixins: [baseMixin],
	data() {
		return {
			basicId: 0,
			basic: {},
			ehid: 0,
			examScore: {},
			maxScores: {},
			userAnswers: {},
			page: {
				current: 1,
				limit: 20,
				total: 0
			},
			dataSource: [],
			questions: [],
			questionTypes: {},
			showDecidePage: false,
			search: {}
		}
	},
	computed: {
		subjectiveQuestions() {
			return (this.questions || []).filter(q => this.questionTypes[q.questiontype]?.questsort === 1);
		}
	},
	async mounted() {
		this.basicId = this.$route.params.basicid;
		await this.getBasic();
		await this.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getBasic: async function () {
			this.basic = await examApi.getBasic(this.basicId);
		},
		getData: async function () {
			await this.execute(async () => {
				const params = {
					search: {
						...this.search,
						ehstatus: 0
					},
					limit: this.page.limit,
					page: this.page.current,
					basicId: this.basicId
				};
				const data = this.$route.path.startsWith('/desktop/teach')
					? await examApi.getDecideList(params)
					: await examApi.getExamHistoryList(params);
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null);
		},
		showDecide: async function (id) {
			await this.execute(async () => {
				const data = this.$route.path.startsWith('/desktop/teach')
					? await examApi.getDecideDetail(id)
					: await examApi.getExamHistoryDetail(id);
				this.ehid = data.ehid;
				this.questions = Object.values(data.detail.ehdquestion).flat();
				this.maxScores = data.detail.ehdsetting.questionScore ?? {};
				this.userAnswers = data.detail.ehdanswer ?? {};
				this.examScore = {};
				this.showDecidePage = true;
			}, null, null);
		},
		setScore: async function () {
			this.showDecidePage = false;
			await this.base(async () => {
				await examApi.decideHistory({
					ehid: this.ehid,
					examScore: this.examScore
				});
			});
		},
		AiAsnalysis: async function (question) {
			if (!question.answer) {
				ElMessageBox.alert('本题未做答，建议分数：0分', '分析结果', { confirmButtonText: '知道了' });
				return;
			}
			await this.execute(async () => {
				const data = await examApi.getAiAsnalysis(question);
				ElMessageBox.alert(data, '分析结果', { confirmButtonText: '知道了', customStyle: { maxWidth: '500px' } });
			});
		}
	}
}
</script>