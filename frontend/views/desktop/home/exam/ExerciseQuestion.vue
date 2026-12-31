<template>
	<main class="frontLayBody">
		<frontBread tail="课后练习" back />
		<div class="pagecontent">
			<el-card shadow="never" class="blockCard">
				<template #header>
					<span class="cardTitle">{{ basic.basic }}</span>
				</template>
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="课后练习" name="1">
					<template v-if="question && question.questionid">
						<div class="qTitle">
							<span>第{{ page.current }}题 【{{ questionType.questype }}】</span>
							<div class="qTools">
								<el-button :type="question.isfavor ? 'primary' : 'default'" size="small" @click="onFavor(question.questionid)">
									<el-icon><Star /></el-icon>
									<span>{{ question.isfavor ? '取消收藏' : '收藏' }}</span>
								</el-button>
								<el-button size="small" @click="openDiscuss">
									<el-icon><ChatDotRound /></el-icon>
									<span>讨论</span>
								</el-button>
								<el-button size="small" @click="reportError(question.questionid)">
									<el-icon><UploadFilled /></el-icon>
									<span>错题反馈</span>
								</el-button>
								<el-button size="small" type="danger" plain @click="clearRecords" :loading="clearing">清空练习记录</el-button>
							</div>
						</div>

						<div class="question">
							<question v-model:userAnswer="userAnswer" :childIndex="0" :index="page.current - 1" :question="question" :questionType="questionType" :disabled="submitted" :hideLabel="true" @saveAnswer="saveAnswer"></question>

							<div class="answerAction">
								<template v-if="!submitted && isManual">
									<el-button type="primary" @click="submitAnswer">查看答案</el-button>
								</template>
								<template v-else-if="!submitted && isMulti">
									<el-button type="primary" :loading="submitting" @click="submitAnswer">选择完毕</el-button>
								</template>
								<template v-else-if="!submitted && isFill">
									<el-button type="primary" :loading="submitting" @click="submitAnswer">作答完毕</el-button>
								</template>
							</div>

							<div v-if="submitted && result" class="resultBox">
								<template v-if="isManual">
									<div class="resultLabel">参考答案</div>
									<div class="refAnswer" v-html="result.answer || '暂无参考答案'"></div>
								</template>
								<template v-else>
									<el-alert v-if="result.correct === true" type="success" :closable="false" show-icon title="回答正确"></el-alert>
									<el-alert v-else-if="result.correct === false" type="error" :closable="false" show-icon
										:title="`回答错误，正确答案是 ${result.answer}，您选择了 ${lastAnswerText}`"></el-alert>
									<el-alert v-else type="info" :closable="false" show-icon title="本题暂无法自动判定"></el-alert>
								</template>
								<div class="retryRow">
									<el-button size="small" plain type="primary" @click="retryAnswer">再答一次</el-button>
								</div>
								<div v-if="result.explain" class="describeBox">
									<div class="describeTitle">试题解析</div>
									<div v-html="result.explain"></div>
								</div>
							</div>
						</div>

						<div class="statBar" v-if="stats">
							<span>本题已作答 {{ stats.answered }} 题</span>
							<span>正确 {{ stats.right }}</span>
							<span>错误 {{ stats.wrong }}</span>
							<span>正确率 {{ stats.accuracy }}%</span>
						</div>

						<div class="pagerBox" v-if="page.total > 0">
							<el-button :disabled="page.current <= 1" @click="changePage(page.current - 1)">上一题</el-button>
							<span class="pagerInfo">第 {{ page.current }} / {{ page.total }} 题</span>
							<el-button :disabled="page.current >= page.total" @click="changePage(page.current + 1)">下一题</el-button>
						</div>
					</template>
					<el-empty v-else description="该知识点下暂无试题"></el-empty>
				</el-tab-pane>
			</el-tabs>
		</el-card>

		<el-dialog v-model="showErrorPage" title="错题反馈" width="600px">
			<el-form ref="errorPageFrom" :model="model" label-width="100px">
				<el-form-item label="错误类型" required>
					<el-select v-model="model.fbtype" placeholder="请选择错误类型" class="w-full">
						<el-option label="答案错误" value="答案错误"></el-option>
						<el-option label="题干错误" value="题干错误"></el-option>
						<el-option label="知识点归类错误" value="知识点归类错误"></el-option>
						<el-option label="图片错误" value="图片错误"></el-option>
						<el-option label="解析错误" value="解析错误"></el-option>
						<el-option label="其他" value="其他"></el-option>
					</el-select>
				</el-form-item>
				<el-form-item label="错误描述" required>
					<el-input v-model="model.fbcontent" type="textarea" :rows="4" placeholder="请描述问题"></el-input>
				</el-form-item>
			</el-form>
			<template #footer>
				<el-button @click="showErrorPage = false">取消</el-button>
				<el-button type="primary" @click="submitError">确认</el-button>
			</template>
		</el-dialog>
		<discuss-panel v-model="showDiscuss" :basicId="basic.basicid || 0" :pointId="pointid" :questionId="question.questionid || 0"></discuss-panel>
		</div>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { ref } from 'vue';
import question from '@/views/components/desktop/Question.vue';
import discussPanel from '@/views/components/desktop/exam/DiscussPanel.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import arrowNav from '@/framework/mixins/arrowNav.js';
import { useAuthStore } from '@/stores/auth.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElMessage, ElMessageBox } from 'element-plus';

export default {
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	mixins: [baseMixin, arrowNav],
	components: {
		question,
		discussPanel,
		frontBread
	},
	data() {
		return {
			page: { current: 1, limit: 1, total: 0 },
			question: {},
			questionTypes: {},
			questionType: {},
			pointid: 0,
			queryQuestionId: 0,
			// 错题本「重做本题」带 redo=1 进来：首屏不回填上次作答
			redoMode: false,
			// 重做瞬间重置 userAnswer 会触发子组件 saveAnswer，用它挡住误提交
			retrying: false,
			userAnswer: '',
			result: null,
			stats: null,
			submitting: false,
			clearing: false,
			selectors: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'],
			showErrorPage: false,
			showDiscuss: false,
			tabCurrent: '1',
			model: {}
		};
	},
	computed: {
		submitted() {
			return !!this.result;
		},
		isManual() {
			return this.questionType.questsort === 1;
		},
		isMulti() {
			return this.questionType.questchoice === 2 || this.questionType.questchoice === 3;
		},
		isFill() {
			return this.questionType.questchoice === 5;
		},
		lastAnswerText() {
			const raw = this.result?.lastAnswer || this.userAnswer || '';
			if (this.isMulti && /^[A-Za-z]+$/.test(raw)) {
				return [...new Set(raw.toUpperCase().split(''))].sort().join('');
			}
			return raw;
		}
	},
	async mounted() {
		this.pointid = this.$route.params.pointid;
		// 错题本「重做本题」带 qid 进来：只首屏按题定位，之后翻页不再带
		this.queryQuestionId = Number(this.$route.query.qid) || 0;
		// redo=1 表示本次是重做，首屏不回填上次作答结果
		this.redoMode = Number(this.$route.query.redo) === 1;
		this.questionTypes = await examApi.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const params = {
					page: this.page.current,
					pointid: this.pointid,
					limit: 1
				};
				if (this.queryQuestionId > 0) {
					params.questionid = this.queryQuestionId;
					this.queryQuestionId = 0;
				}
				const data = await examApi.getExerciseQuestion(params);
				this.question = data.question;
				this.page.current = data.page;
				this.page.total = data.total;
				this.questionType = this.questionTypes[this.question.questiontype] || {};
				this.stats = data.stats || null;
				// 服务端回填上次作答：直接展示结果；redo 模式本次不回填，留给用户重新作答
				if (data.state && !this.redoMode) {
					this.userAnswer = data.state.answer || '';
					this.result = {
						correct: data.state.correct,
						answer: this.questionType.questsort === 1 ? this.question.questionanswer : this.question.questionanswer,
						explain: this.question.questiondescribe,
						mode: this.questionType.questsort === 1 ? 'manual' : 'auto',
						lastAnswer: data.state.answer || ''
					};
				} else {
					this.userAnswer = '';
					this.result = null;
				}
				// redo 只对首屏这一题生效，后续翻页恢复正常的回填逻辑
				this.redoMode = false;
			}, null, null);
		},
		// 单题重做：只清本地作答态，重新进入可作答状态；提交仍走 answer 接口累加记录
		retryAnswer: function () {
			this.retrying = true;
			this.result = null;
			this.userAnswer = '';
			this.$nextTick(() => { this.retrying = false; });
		},
		openDiscuss: function () {
			// 服务端要求先提交本题答案才能看/发讨论，未作答时在本地拦截，避免 403 跳错误页
			if (!this.submitted) {
				ElMessage.warning('请先提交本题答案后再参与讨论');
				return;
			}
			this.showDiscuss = true;
		},
		changePage: async function (current) {
			if (current < 1 || current > this.page.total) return;
			this.page.current = current;
			this.userAnswer = '';
			this.result = null;
			await this.getData();
		},
		// 左右方向键：← 上一题，→ 下一题（见 framework/mixins/arrowNav.js）
		arrowPrev: function () {
			this.changePage(this.page.current - 1);
		},
		arrowNext: function () {
			this.changePage(this.page.current + 1);
		},
		saveAnswer: function () {
			// 单选、判断题选中即提交；多选与填空等按钮触发
			if (this.retrying || this.submitted || this.submitting) return;
			if (this.isManual || this.isMulti || this.isFill) return;
			this.submitAnswer();
		},
		submitAnswer: async function () {
			if (this.submitting) return;
			const answer = typeof this.userAnswer === 'string' ? this.userAnswer : '';
			if (!this.isManual && !answer) {
				ElMessage.warning('请先作答');
				return;
			}
			this.submitting = true;
			try {
				const data = await examApi.answerExerciseQuestion({
					pointid: this.pointid,
					questionid: this.question.questionid,
					answer
				});
				this.stats = data.stats || this.stats;
				this.page.total = data.total || this.page.total;
				this.result = {
					correct: data.correct,
					answer: data.answer,
					explain: data.explain,
					mode: data.mode,
					lastAnswer: answer
				};
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '提交失败，请稍后再试');
			} finally {
				this.submitting = false;
			}
		},
		clearRecords: async function () {
			try {
				await ElMessageBox.confirm('将清空本知识点（含强化训练排期）的练习记录，正式考试成绩不受影响。确定继续吗？', '清空练习记录', {
					type: 'warning',
					confirmButtonText: '确定清空',
					cancelButtonText: '取消'
				});
			} catch (e) {
				return;
			}
			this.clearing = true;
			try {
				const data = await examApi.clearExerciseRecords(this.pointid);
				ElMessage.success(data.message || '已清空练习记录');
				this.userAnswer = '';
				this.result = null;
				this.page.current = 1;
				await this.getData();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '清空失败，请稍后再试');
			} finally {
				this.clearing = false;
			}
		},
		onFavor: async function (questionId) {
			if (this.question.isfavor) {
				await examApi.unFavorQuestion(questionId);
				this.question.isfavor = false;
			} else {
				await examApi.favorQuestion(questionId);
				this.question.isfavor = true;
			}
		},
		reportError: function (qid) {
			this.model = { fbquestionid: qid };
			this.showErrorPage = true;
		},
		submitError: function () {
			if (!this.model.fbtype) return ElMessage.error('请选择错误类型');
			if (!this.model.fbcontent) return ElMessage.error('请填写错误描述');
			this.showErrorPage = false;
			this.addError();
		},
		addError: async function () {
			await this.execute(async () => {
				await examApi.addFeedBack(this.model);
			});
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
.qTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	font-size: 16px;
	line-height: 2.25;
	background: #f5f5f5;
	border-radius: 6px;
	padding: 10px 15px;
	gap: 12px;
	flex-wrap: wrap;
}
.qTools {
	display: flex;
	gap: 8px;
	flex-wrap: wrap;
}
.question {
	font-size: 16px;
	line-height: 2;
	padding: 10px 5px;
}
.answerAction {
	padding: 8px 0 4px;
}
.resultBox {
	margin-top: 12px;
}
.resultLabel {
	font-weight: 600;
	margin-bottom: 6px;
}
.refAnswer {
	padding: 10px 0;
}
.retryRow {
	margin-top: 12px;
}
.describeBox {
	margin-top: 20px;
	border-top: 1px dashed #e6e6e6;
	padding-top: 14px;
}
.describeTitle {
	font-weight: 600;
	margin-bottom: 8px;
}
.statBar {
	display: flex;
	gap: 18px;
	flex-wrap: wrap;
	color: #666;
	font-size: 13px;
	padding: 8px 4px 0;
}
.pagerBox {
	display: flex;
	align-items: center;
	justify-content: flex-end;
	gap: 14px;
	padding: 20px 4px 6px;
}
.pagerInfo {
	color: #666;
	font-size: 14px;
}
</style>