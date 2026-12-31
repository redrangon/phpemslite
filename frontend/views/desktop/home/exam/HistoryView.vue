<template>
	<div class="hvPage">
		<header class="hvTop">
			<div class="hvTopInner">
				<div class="hvTitle">{{ title }}</div>
				<el-button type="primary" size="large" @click="$router.go(-1)">
					<el-icon :size="16"><Back /></el-icon>
					<span class="btnText">返回</span>
				</el-button>
			</div>
		</header>

		<div class="hvWrap">
			<aside class="hvAside">
				<div v-for="questid in setting.questionTypeSort" :key="questid">
					<template v-if="questions && questions[questid]">
						<div class="secHead" @click="toggleSection(questid)">
							<span>{{ questionTypes[questid] ? questionTypes[questid].questype : '' }}</span>
							<el-icon :class="['secArrow', { open: isSectionOpen(questid) }]"><ArrowRight /></el-icon>
						</div>
						<div v-show="isSectionOpen(questid)" class="qGrid">
							<button
								v-for="(question, qid) in questions[questid]"
								:key="qid"
								:class="['qBtn', scores[question.questionid] ? 'isDone' : 'isDanger']"
								@click="goAnchor('#tag' + question.questionid)"
							>
								{{ qid + 1 }}
							</button>
						</div>
					</template>
				</div>
			</aside>

			<main class="hvMain">
				<el-backtop :right="40" :bottom="80"></el-backtop>
				<el-empty v-if="loadError" :description="loadError"></el-empty>
				<div class="scoreBadge" v-if="!loadError">{{ Number(score).toFixed(0) }}</div>

				<div v-for="questid in setting.questionTypeSort" :key="questid">
					<div v-if="questions && questions[questid]" class="typeBlock">
						<h2 class="typeTitle">{{ questionTypes[questid] ? questionTypes[questid].questype : '' }}</h2>

						<div v-for="(question, qid) in questions[questid]" :id="'tag' + question.questionid" :key="qid" class="qItem">
							<div class="qMark">
								<el-icon v-if="question.questionanswer === userAnswers[question.questionid]" color="#16baaa" :size="72"><CircleCheckFilled /></el-icon>
								<el-icon v-else color="#ff5722" :size="72"><CircleCloseFilled /></el-icon>
							</div>

							<div class="qTitle">
								<div class="qTitleText">第{{ qid + 1 }}题 【 {{ questionTypes[question.questiontype] ? questionTypes[question.questiontype].questype : '' }} 】</div>
								<div class="qTools">
									<el-button :type="favors[question.questionid] ? 'primary' : 'default'" size="small" @click="onFavor(question.questionid)">
										<el-icon :size="16"><Star /></el-icon>
										<span style="margin-left:4px;">{{ favors[question.questionid] ? '取消收藏' : '收藏' }}</span>
									</el-button>
									<el-tag :type="scores[question.questionid] > 0 ? 'success' : 'danger'" effect="light">
										本题得分：{{ scores[question.questionid] }}分
									</el-tag>
								</div>
							</div>

							<el-card shadow="never" class="qCard">
								<question
									:childIndex="question.childindex"
									:disabled="true"
									:index="qid + 1"
									:question="question"
									:questionType="questionTypes[question.questiontype]"
									:userAnswer="userAnswers ? userAnswers[question.questionid] : ''"
								></question>
							</el-card>

							<div class="quoteLabel">我的答案：</div>
							<div class="qBox" v-html="userAnswers[question.questionid]"></div>
							<div class="quoteLabel">正确答案：</div>
							<div class="qBox" v-html="question.questionanswer"></div>
							<div class="quoteLabel">试题解析：</div>
							<div class="qBox" v-html="question.questiondescribe ?? '暂无解析'"></div>
						</div>
					</div>
				</div>
			</main>
		</div>
	</div>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { describeError } from '@/framework/http';
import { useAuthStore } from '@/stores/auth.js';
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
			sectionOpen: {},
			title: '',
			score: 0,
			loadError: ''
		};
	},
	components: { question },
	async mounted() {
		this.ehId = this.$route.params.ehid;
		this.basic = this.authStore.basic;
		if (this.basic && this.basic.basicexam?.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
		} else {
			await this.getQuestionTypes();
			await this.getData();
		}
	},
	methods: {
		isSectionOpen(questid) {
			return this.sectionOpen[questid] !== false;
		},
		toggleSection(questid) {
			this.sectionOpen[questid] = !this.isSectionOpen(questid);
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getQuestionTypes();
		},
		getData: async function () {
			try {
				const data = await examApi.getHistoryDetail(this.ehId);
				this.setting = data.detail.ehdsetting;
				this.userAnswers = data.detail.ehdanswer ?? {};
				this.scores = data.detail.ehdscores ?? {};
				this.title = data.ehexam;
				this.questions = data.detail.ehdquestion;
				this.score = data.ehscore;
				this.favors = data.favors;
				const open = {};
				Object.keys(data.detail.ehdquestion || {}).forEach((k) => {
					open[k] = true;
				});
				this.sectionOpen = open;
			} catch (e) {
				this.loadError = describeError(e, '成绩详情加载失败');
			}
		},
		goAnchor: function (selector) {
			const el = document.querySelector(selector);
			if (el) {
				el.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}
		},
		onFavor: async function (questionId) {
			await this.execute(async () => {
				if (this.favors[questionId]) {
					await examApi.unFavorQuestion(questionId);
					this.favors[questionId] = false;
				} else {
					await examApi.favorQuestion(questionId);
					this.favors[questionId] = true;
				}
			}, null, null);
		}
	}
};
</script>
<style scoped>
.hvPage {
	min-height: 100vh;
	background: #f5f7fa;
}

.hvTop {
	background: var(--el-color-primary);
	height: 72px;
}

.hvTopInner {
	max-width: 1440px;
	margin: 0 auto;
	height: 72px;
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 0 20px;
	box-sizing: border-box;
	gap: 20px;
}

.hvTitle {
	font-size: 22px;
	color: #ffffff;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.btnText {
	margin-left: 6px;
	letter-spacing: 2px;
}

.hvWrap {
	display: flex;
	align-items: flex-start;
	gap: 15px;
	padding: 10px 15px;
	max-width: 1440px;
	margin: 0 auto;
	box-sizing: border-box;
}

.hvAside {
	flex: 0 0 320px;
	width: 320px;
	background: #ffffff;
	border-radius: 6px;
	padding: 15px 12px;
	position: sticky;
	top: 10px;
	max-height: calc(100vh - 92px);
	overflow-y: auto;
}

.secHead {
	display: flex;
	align-items: center;
	justify-content: space-between;
	font-size: 16px;
	line-height: 48px;
	padding: 0 4px;
	cursor: pointer;
	border-bottom: 1px solid #f0f0f0;
	margin-bottom: 10px;
}

.secArrow {
	transition: transform 0.2s;
}

.secArrow.open {
	transform: rotate(90deg);
}

.qGrid {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
}

.qBtn {
	width: 36px;
	height: 36px;
	line-height: 1;
	padding: 0;
	border: 1px solid #dcdfe6;
	background: #ffffff;
	color: #606266;
	border-radius: 4px;
	cursor: pointer;
	font-size: 14px;
	transition: all 0.2s;
}

.qBtn:hover {
	border-color: var(--el-color-primary);
	color: var(--el-color-primary);
}

.qBtn.isDone {
	border-color: var(--el-color-success);
	color: var(--el-color-success);
	font-weight: 600;
}

.qBtn.isDanger {
	border-color: var(--el-color-danger);
	color: var(--el-color-danger);
	font-weight: 600;
}

.hvMain {
	flex: 1;
	min-width: 0;
	background: #ffffff;
	border-radius: 6px;
	padding: 20px 25px;
	height: calc(100vh - 102px);
	overflow-y: auto;
	overflow-x: hidden;
	box-sizing: border-box;
	position: relative;
}

.scoreBadge {
	position: absolute;
	top: 20px;
	right: 40px;
	font-size: 110px;
	font-weight: 700;
	color: #ff0000;
	opacity: 0.85;
	letter-spacing: 6px;
	transform: rotate(-5deg);
	z-index: 9;
	pointer-events: none;
}

.typeBlock {
	width: 100%;
}

.typeTitle {
	font-size: 16px;
	line-height: 2.25;
	background: #f5f5f5;
	border-left: 8px solid var(--el-color-primary);
	border-radius: 5px;
	padding: 10px 15px;
	margin: 0 0 15px;
	font-weight: 600;
}

.qItem {
	position: relative;
	padding-bottom: 20px;
}

.qMark {
	position: absolute;
	right: 50px;
	bottom: 20px;
	opacity: 0.85;
}

.qTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
	font-size: 16px;
	line-height: 2.25;
	background: #f5f5f5;
	border-radius: 5px;
	padding: 10px 15px;
	margin-bottom: 15px;
	font-weight: 600;
	position: relative;
}

.qTitleText {
	font-weight: 700;
}

.qTools {
	display: flex;
	align-items: center;
	gap: 8px;
	flex: 0 0 auto;
}

.qCard {
	box-shadow: none;
	margin-bottom: 15px;
}

.quoteLabel {
	font-size: 14px;
	color: #909399;
	line-height: 2.4;
	padding-left: 8px;
	border-left: 3px solid var(--el-color-primary-light-5);
	margin: 8px 0;
}

.qBox {
	border: 1px solid #f0f0f0;
	border-radius: 4px;
	margin-bottom: 15px;
	padding: 15px;
	font-size: 16px;
	line-height: 2.2;
	word-break: break-word;
}

@media (max-width: 1000px) {
	.hvWrap {
		flex-direction: column;
	}
	.hvAside {
		position: static;
		width: 100%;
		flex: none;
		max-height: none;
	}
	.hvMain {
		width: 100%;
		height: auto;
	}
	.scoreBadge {
		font-size: 72px;
		right: 20px;
	}
}
</style>