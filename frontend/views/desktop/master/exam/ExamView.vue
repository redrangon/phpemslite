<template>
	<div class="paperWrap">
		<div class="topHeader">
			<div class="logo" :title="title">{{ title }}</div>
			<div class="headerRight">
				<div class="totalScore">总分<em>{{ Number(score).toFixed(0) }}</em>分</div>
				<el-button type="primary" @click="$router.go(-1)">
					<el-icon><Promotion /></el-icon>&nbsp;返回
				</el-button>
			</div>
		</div>

		<div class="paperBody">
			<el-aside width="300px" class="mySide">
				<el-collapse v-model="openKeys" class="collapse">
					<el-collapse-item v-for="questid in setting.questionTypeSort" :key="questid"
						:name="questid.toString()" v-show="questions?.[questid]">
						<template #title>
							<span class="typeNav">{{ questionTypes[questid]?.questype }}</span>
						</template>
						<div class="qnav">
							<el-button v-for="(question, qid) in questions[questid]" :key="qid" class="qindex"
								:class="scores[question.questionid] ? 'isScored' : 'isUnscored'"
								@click="goAnchor('#tag' + question.questionid)">{{ qid + 1 }}</el-button>
						</div>
					</el-collapse-item>
				</el-collapse>
			</el-aside>

			<el-main class="paperright">
				<div v-for="questid in setting.questionTypeSort" :key="questid" v-show="questions?.[questid]">
					<h2 class="type-title">{{ questionTypes[questid]?.questype }}</h2>
					<div v-for="(question, qid) in questions[questid]" :id="'tag' + question.questionid" :key="qid"
						class="qItem">
						<div class="resultIcon">
							<el-icon v-if="question.questionanswer === userAnswers[question.questionid]" color="#16baaa" :size="72">
								<CircleCheckFilled />
							</el-icon>
							<el-icon v-else color="#FF5722" :size="72">
								<CircleCloseFilled />
							</el-icon>
						</div>
						<div class="qTitleRow">
							<h3 class="title">第{{ qid + 1 }}题 【 {{ questionTypes[question.questiontype]?.questype }} 】</h3>
							<span class="qScore">
								<el-tag :type="scores[question.questionid] > 0 ? 'success' : 'danger'">
									本题得分：{{ scores[question.questionid] }}分
								</el-tag>
							</span>
						</div>
						<el-card shadow="never" class="qCard">
							<question :childIndex="question.childindex" :disabled="true" :index="qid + 1" :question="question"
								:questionType="questionTypes[question.questiontype]" :userAnswer="userAnswers?.[question.questionid]"
							></question>
						</el-card>
						<div class="quoteBlock">考生答案：</div>
						<div class="question box" v-html="userAnswers[question.questionid]"></div>
						<div class="quoteBlock">正确答案：</div>
						<div class="question box" v-html="question.questionanswer"></div>
					</div>
				</div>
				<el-backtop target=".paperright" :right="30" :bottom="40" />
			</el-main>
		</div>
	</div>
</template>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { useAuthStore } from "@/stores/auth.js";
import question from '@/views/components/master/Question.vue';
export default {
	mixins: [baseMixin],
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	data() {
		return {
			setting: {},
			questions: {},
			questionTypes: {},
			userAnswers: {},
			scores: {},
			ehId: 0,
			favors: {},
			openKeys: [],
			title: '',
			score: 0
		}
	},
	components: { question },
	async mounted() {
		this.ehId = this.$route.params.ehid;
		await this.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamHistoryDetail(this.ehId);
				this.setting = data.detail.ehdsetting;
				this.userAnswers = data.detail.ehdanswer ?? {};
				this.scores = data.detail.ehdscores ?? {};
				this.openKeys = Object.keys(data.detail.ehdquestion).map(k => k.toString());
				this.title = data.ehexam;
				this.questions = data.detail.ehdquestion;
				this.score = data.ehscore;
				this.favors = data.favors;
			}, null, null);
		},
		goAnchor: function (selector) {
			const el = document.querySelector(selector);
			if (el) el.scrollIntoView({ behavior: "smooth", block: "start" });
		}
	}
}
</script>
<style scoped>
.paperWrap {
	background: #f5f6f8;
	height: 100vh;
	display: flex;
	flex-direction: column;
	overflow: hidden;
}
.topHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	background: #117bcb;
	height: 60px;
	flex: 0 0 60px;
	padding: 0 20px;
	color: #bde4ff;
}
.logo {
	font-size: 22px;
	letter-spacing: 1px;
	min-width: 0;
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.headerRight {
	display: flex;
	align-items: center;
	gap: 12px;
	flex: 0 0 auto;
}
.totalScore {
	display: inline-flex;
	align-items: baseline;
	gap: 2px;
	background: #fff;
	color: #02756e;
	border-radius: 20px;
	padding: 4px 16px;
	font-size: 14px;
	line-height: 1.6;
	font-variant-numeric: tabular-nums;
}
.totalScore em {
	font-style: normal;
	font-weight: 700;
	font-size: 22px;
	line-height: 1.1;
	margin: 0 2px;
}
.paperBody {
	display: flex;
	gap: 15px;
	padding: 10px 15px 20px;
	align-items: flex-start;
	flex: 1;
	min-height: 0;
	overflow: hidden;
}
.mySide {
	flex: 0 0 300px;
	width: 300px !important;
	max-height: 100%;
	overflow-y: auto;
	overflow-x: hidden;
}
.collapse {
	background: #fff;
	border-radius: 4px;
	padding: 0 14px;
	border-top: none;
	border-bottom: none;
	overflow: hidden;
}
.collapse :deep(.el-collapse-item__header) {
	height: 44px;
	line-height: 44px;
	padding: 0;
	border-bottom: none;
	font-weight: 500;
}
.collapse :deep(.el-collapse-item__arrow) {
	margin-left: auto;
}
.collapse :deep(.el-collapse-item__wrap) {
	border-bottom: none;
}
.collapse :deep(.el-collapse-item__content) {
	padding-bottom: 0;
}
.collapse :deep(.el-collapse-item) {
	border-bottom: 1px dashed #ebeef5;
}
.collapse :deep(.el-collapse-item:last-child) {
	border-bottom: none;
}
.typeNav {
	font-size: var(--pe-fs-base);
	font-weight: 500;
	line-height: 44px;
}
.qnav {
	display: grid;
	grid-template-columns: repeat(6, 1fr);
	gap: 8px;
	padding: 4px 0 12px;
}
.qindex {
	width: 100%;
	height: 32px;
	margin: 0;
	padding: 0;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 13px;
	font-variant-numeric: tabular-nums;
	border-radius: 4px;
	background: #fff;
}
.qindex.isScored {
	border: 1px solid #9fd3cd;
	background: #eef7f6;
	color: #02756e;
}
.qindex.isScored:hover {
	border-color: #02756e;
	background: #e5f2f1;
	color: #02756e;
}
.qindex.isUnscored {
	border: 1px solid #f5b9b3;
	background: #fff6f5;
	color: #d2453b;
}
.qindex.isUnscored:hover {
	border-color: #d2453b;
	background: #fdeceb;
	color: #d2453b;
}
.paperright {
	background: #fff;
	border-radius: 4px;
	height: auto;
	max-height: 100%;
	overflow-y: auto;
	overflow-x: hidden;
	padding: 20px 25px;
	flex: 1;
}
.mySide,
.paperright {
	scrollbar-width: thin;
	scrollbar-color: rgba(144, 147, 153, .45) transparent;
}
.mySide::-webkit-scrollbar,
.paperright::-webkit-scrollbar {
	width: 6px;
	height: 6px;
}
.mySide::-webkit-scrollbar-track,
.paperright::-webkit-scrollbar-track {
	background: transparent;
}
.mySide::-webkit-scrollbar-thumb,
.paperright::-webkit-scrollbar-thumb {
	background: rgba(144, 147, 153, .35);
	border-radius: 3px;
}
.mySide:hover::-webkit-scrollbar-thumb,
.paperright:hover::-webkit-scrollbar-thumb {
	background: rgba(144, 147, 153, .65);
}
.qItem {
	position: relative;
	padding: 10px;
	margin-bottom: 20px;
}
.resultIcon {
	position: absolute;
	right: 40px;
	bottom: 30px;
	opacity: .5;
}
.qTitleRow {
	display: flex;
	align-items: center;
	justify-content: space-between;
	background: #F5F5F5;
	border-radius: 4px;
	padding: 8px 15px;
	margin-bottom: 12px;
}
.title,
.type-title {
	overflow: hidden;
	font-size: 16px;
	line-height: 2.25;
	font-weight: 600;
	margin: 0;
}
.type-title {
	border-left: 8px solid #117bcb;
	padding-left: 12px;
	background: #F5F5F5;
	border-radius: 4px;
	padding: 8px 15px;
	margin-bottom: 16px;
}
.qCard {
	box-shadow: none;
	margin-bottom: 10px;
}
.question {
	font-size: 16px;
	line-height: 2;
	width: 100%;
	padding: 10px;
}
.question.box {
	border: 1px solid #F5F5F5;
	margin-bottom: 15px;
	padding: 15px;
}
</style>