<template>
	<main class="frontLayBody">
		<frontBread tail="强化训练" back />
		<el-card shadow="never" class="blockCard">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">{{ basic.basic }} · 强化训练</span>
					<div class="headerTools">
						<el-button size="small" @click="showHistory = true">复习记录</el-button>
					</div>
				</div>
			</template>

			<div class="drillStat" v-if="stats">
				<span>今日到期 <b>{{ stats.due }}</b> 题</span>
				<span>队列共 {{ stats.total }} 题</span>
				<span>已掌握 {{ stats.mastered }} 题</span>
				<span class="tip">连续答对 {{ masteredStage }} 次视为掌握</span>
			</div>

			<template v-if="current">
				<div class="qTitle">
					<span>第{{ index + 1 }}题 / 共 {{ list.length }} 题 【{{ current.typeName }}】</span>
					<span class="qMeta">
						<span v-if="current.pointName">{{ current.pointName }}</span>
						<el-tag size="small" :type="current.mastered ? 'success' : 'info'">阶段 {{ result ? result.stage : current.stage }}</el-tag>
					</span>
				</div>

				<div class="question">
					<question
						v-model:userAnswer="userAnswer"
						:childIndex="0"
						:index="index"
						:question="question"
						:questionType="questionType"
						:disabled="submitted"
						:hideLabel="true"
						@saveAnswer="saveAnswer"
					></question>

					<div class="answerAction">
						<el-button v-if="!submitted && isManual" type="primary" @click="submitAnswer">查看答案</el-button>
						<el-button v-else-if="!submitted && isMulti" type="primary" :loading="submitting" @click="submitAnswer">提交答案</el-button>
						<el-button v-else-if="!submitted && isFill" type="primary" :loading="submitting" @click="submitAnswer">提交答案</el-button>
					</div>

					<div v-if="submitted && result" class="resultBox">
						<template v-if="result.mode === 'manual'">
							<el-alert type="info" :closable="false" show-icon title="主观题不参与判题，按掌握情况记录"></el-alert>
							<div class="describeTitle">参考答案</div>
							<div class="refAnswer" v-html="result.answer || '暂无参考答案'"></div>
						</template>
						<el-alert v-else-if="result.correct === true" type="success" :closable="false" show-icon title="回答正确"></el-alert>
						<el-alert v-else type="error" :closable="false" show-icon
							:title="`回答错误，正确答案是 ${result.answer}，您选择了 ${lastAnswerText}`"></el-alert>

						<div class="stageLine">
							<span>本阶段：{{ result.stage }}</span>
							<span v-if="result.mastered" class="masteredTag">已达掌握</span>
							<span>下次复习：{{ result.nextTimeText || '—' }}（{{ result.intervalDays }} 天后）</span>
						</div>

						<div v-if="result.explain" class="describeBox">
							<div class="describeTitle">试题解析</div>
							<div v-html="result.explain"></div>
						</div>
					</div>
				</div>

				<div class="pagerBox">
					<el-button @click="nextQuestion" v-if="submitted">{{ index + 1 < list.length ? '下一题' : '完成本轮复习' }}</el-button>
					<el-button v-else @click="skipQuestion" :disabled="submitting">暂时跳过</el-button>
				</div>
			</template>
			<el-empty v-else description="今天没有到期的复习题">
				<el-button type="primary" @click="$router.push('/desktop/home/exam/wrong')">去错题本看看</el-button>
				<el-button @click="$router.push('/desktop/home/exam/exercise')">去章节练习</el-button>
			</el-empty>
		</el-card>

		<el-drawer v-model="showHistory" title="复习记录" size="560px">
			<div v-if="logs.length" class="logList">
				<div v-for="log in logs" :key="log.id" class="logItem">
					<div class="logHead">
						<el-tag size="small" :type="log.correct ? 'success' : 'danger'">{{ log.correct ? '答对' : '答错' }}</el-tag>
						<span class="logStage">{{ log.stageText }}</span>
						<span class="logTime">{{ log.timeText }}</span>
					</div>
					<div class="logContent">{{ log.content }}</div>
					<div class="logMeta">
						<span v-if="log.pointName">{{ log.pointName }}</span>
						<span>下次复习：{{ log.nextTimeText }}</span>
					</div>
				</div>
			</div>
			<el-empty v-else description="暂无复习记录"></el-empty>
			<div class="drawerFooter" v-if="logTotal > logLimit">
				<el-pagination
					v-model:current-page="logPage"
					:page-size="logLimit"
					:total="logTotal"
					layout="prev, pager, next"
					small
					@current-change="loadHistory"
				></el-pagination>
			</div>
		</el-drawer>
	</main>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import question from '@/views/components/desktop/Question.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElMessage } from 'element-plus';

export default {
	mixins: [baseMixin],
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	components: { question, frontBread },
	data() {
		return {
			list: [],
			index: 0,
			question: {},
			questionType: {},
			userAnswer: '',
			result: null,
			stats: null,
			masteredStage: 5,
			submitting: false,
			showHistory: false,
			logs: [],
			logPage: 1,
			logLimit: 20,
			logTotal: 0
		};
	},
	computed: {
		current() {
			return this.list[this.index] || null;
		},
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
		if (this.basic && this.basic.basicexam && this.basic.basicexam.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
			return;
		}
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getDrill({});
				this.list = data.questions || [];
				this.stats = data.stats || null;
				this.masteredStage = Number(data.masteredStage) || 5;
				this.index = 0;
				this.applyCurrent();
			}, null, null);
		},
		applyCurrent: function () {
			const row = this.current;
			if (!row) {
				this.question = {};
				this.questionType = {};
				return;
			}
			// Question 组件读 questionhtml/questionselect，这里按后端结构还原成它认识的形状
			this.question = {
				questionid: row.id,
				question: row.content,
				parent: row.parentContent,
				questionhtml: (row.options || []).map((opt) => opt.text),
				questionselect: (row.options || []).map((opt) => opt.text).join('\n'),
				questionselecttype: this.isHtmlContent(row.options) ? 1 : 0,
				questionanswer: row.answer,
				questiondescribe: row.explain,
				questiontype: row.typeId,
				questionparent: row.parentContent ? 1 : 0
			};
			this.questionType = {
				questid: row.typeId,
				questype: row.typeName,
				questsort: row.isMastery ? 1 : 0,
				questchoice: row.questchoice
			};
			this.userAnswer = '';
			this.result = null;
		},
		isHtmlContent: function (options) {
			return (options || []).some((opt) => /[<>]/.test(opt.text || ''));
		},
		saveAnswer: function () {
			if (this.submitted || this.submitting) return;
			if (this.isManual || this.isMulti || this.isFill) return;
			this.submitAnswer();
		},
		submitAnswer: async function () {
			if (this.submitting || !this.current) return;
			const answer = typeof this.userAnswer === 'string' ? this.userAnswer : '';
			if (!this.isManual && !answer) {
				ElMessage.warning('请先作答');
				return;
			}
			this.submitting = true;
			try {
				const data = await examApi.submitDrill({ questionid: this.current.id, answer });
				this.stats = data.stats || this.stats;
				this.result = {
					correct: data.correct,
					mode: data.mode,
					answer: data.answer,
					explain: data.explain,
					stage: data.stage,
					streak: data.streak,
					mastered: data.mastered,
					nextTimeText: data.nextTimeText,
					intervalDays: data.intervalDays,
					lastAnswer: answer
				};
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '提交失败，请稍后再试');
			} finally {
				this.submitting = false;
			}
		},
		skipQuestion: function () {
			if (this.index + 1 < this.list.length) {
				this.index += 1;
				this.applyCurrent();
			} else {
				ElMessage.info('本轮到期的题目已看完');
			}
		},
		nextQuestion: async function () {
			if (this.index + 1 < this.list.length) {
				this.index += 1;
				this.applyCurrent();
				return;
			}
			// 本轮做完：重新拉一次队列，答错的题会排到明天、答对的顺延
			await this.getData();
			if (!this.list.length) ElMessage.success('本轮复习完成，今天没有更多到期题目了');
		},
		loadHistory: async function () {
			await this.execute(async () => {
				const data = await examApi.getDrillHistory({ page: this.logPage, limit: this.logLimit });
				this.logs = data.data || [];
				this.logTotal = Number(data.total) || 0;
			}, null, null);
		}
	},
	watch: {
		showHistory: function (val) {
			if (val) {
				this.logPage = 1;
				this.loadHistory();
			}
		}
	}
};
</script>

<style scoped>
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
}

.drillStat {
	display: flex;
	align-items: center;
	gap: 24px;
	font-size: 14px;
	color: #606266;
	background: #f5f7fa;
	border-radius: 6px;
	padding: 10px 14px;
	margin-bottom: 14px;
}

.drillStat b {
	color: #1e9fff;
	font-size: 16px;
}

.drillStat .tip {
	margin-left: auto;
	color: #909399;
	font-size: 13px;
}

.qTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
	font-size: 15px;
	line-height: 2.25;
	background: #f5f5f5;
	border-radius: 5px;
	padding: 10px 15px;
	margin-bottom: 12px;
}

.qMeta {
	display: flex;
	align-items: center;
	gap: 10px;
	color: #909399;
	font-size: 13px;
}

.answerAction {
	padding: 4px 5px 0;
}

.resultBox {
	margin: 14px 0 6px;
}

.stageLine {
	display: flex;
	gap: 18px;
	font-size: 13px;
	color: #606266;
	margin-top: 10px;
}

.masteredTag {
	color: #1e9fff;
	font-weight: 600;
}

.describeTitle {
	font-size: 14px;
	color: #909399;
	line-height: 2.2;
	padding-left: 8px;
	border-left: 3px solid var(--el-color-primary-light-5);
	margin: 10px 0 6px;
}

.describeBox {
	font-size: 15px;
	line-height: 1.9;
}

.refAnswer {
	font-size: 15px;
	line-height: 1.9;
	padding: 6px 0 10px;
}

.pagerBox {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}

.logList {
	display: flex;
	flex-direction: column;
	gap: 12px;
}

.logItem {
	border-bottom: 1px dashed #ebeef5;
	padding-bottom: 10px;
}

.logHead {
	display: flex;
	align-items: center;
	gap: 10px;
	font-size: 13px;
	color: #909399;
}

.logTime {
	margin-left: auto;
}

.logContent {
	font-size: 14px;
	line-height: 1.7;
	margin: 6px 0 4px;
}

.logMeta {
	display: flex;
	gap: 14px;
	font-size: 12px;
	color: #909399;
}

.drawerFooter {
	display: flex;
	justify-content: center;
	padding-top: 14px;
}
</style>