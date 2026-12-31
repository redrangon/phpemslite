<template>
	<div class="examPage">
		<!-- 顶栏 -->
		<header class="examTop">
			<div class="examTopInner">
				<div class="examTitle">{{ session.title }}</div>
				<div class="examTopRight">
					<div class="timeBox">
						<el-icon :size="22"><Clock /></el-icon>
						<span class="timeText">{{ timeString }}</span>
					</div>
					<el-button type="danger" size="large" @click="submitPaperLayer">
						<el-icon :size="18"><Promotion /></el-icon>
						<span class="submitText">交卷</span>
					</el-button>
				</div>
			</div>
		</header>

		<div v-if="isready" class="examWrap">
			<!-- 左侧：考生信息 + 答题卡 -->
			<aside class="examAside">
				<div class="userCard">
					<el-avatar :size="120" :src="user && user.userphoto ? user.userphoto : ''">
						<el-icon :size="48"><User /></el-icon>
					</el-avatar>
					<div class="userName">{{ user ? user.username : '' }}</div>
					<div class="userPassport">{{ user ? user.userpassport : '' }}</div>
				</div>

				<!-- 单页模式：顺序答题卡 -->
				<div v-if="showType === 1" class="cardPanel">
					<div class="cardTitle">答题卡</div>
					<div class="qGrid">
						<button
							v-for="(question, qid) in questions"
							:key="qid"
							:class="['qBtn', qBtnClass(question.questionid)]"
							@click="goAnchor(qid)"
						>
							{{ Number(qid) + 1 }}
						</button>
					</div>
				</div>

				<!-- 分题型模式：按题型折叠 -->
				<div v-else class="cardPanel">
					<div v-for="questid in setting.questionTypeSort" :key="questid">
						<template v-if="questions && questions[questid]">
							<div class="secHead" @click="toggleSection(questid)">
								<span>{{ typeOf(questid).questype }}</span>
								<el-icon :class="['secArrow', { open: isSectionOpen(questid) }]"><ArrowRight /></el-icon>
							</div>
							<div v-show="isSectionOpen(questid)" class="qGrid">
								<button
									v-for="(question, qid) in questions[questid]"
									:key="qid"
									:class="['qBtn', qBtnClass(question.questionid)]"
									@click="goAnchor('#tag' + question.questionid)"
								>
									{{ qid + 1 }}
								</button>
							</div>
						</template>
					</div>
				</div>
			</aside>

			<!-- 右侧：试卷区 -->
			<main class="examMain">
				<el-backtop :right="40" :bottom="80"></el-backtop>
				<div class="paperInner">
					<peWatermark
						v-if="(setting.switch || setting.watermark) && watermarkText"
						:content="watermarkText"
						:color="setting.color || 'rgba(0, 0, 0, 0.12)'"
						:fontSize="setting.fontsize ?? 16"
						:rotate="setting.rotate ?? 15"
					></peWatermark>

					<!-- 单页模式：轮播 -->
					<div v-if="showType === 1" class="question">
						<swiper :initialSlide="currentId" :slides-per-view="1" :space-between="0" @slideChange="onSlideChange">
							<swiper-slide v-for="(question, qid) in questions" :key="qid">
								<div class="questionArea">
									<div class="qTitle">
										<div class="qTitleText">第{{ Number(qid) + 1 }}题 【 {{ typeOf(question.questiontype).questype }} 】</div>
										<el-button v-if="signs[question.questionid]" type="danger" size="small" @click="signQuestion(question.questionid)">取消标记</el-button>
										<el-button v-else size="small" @click="signQuestion(question.questionid)">添加标记</el-button>
									</div>
									<question
										v-model:userAnswer="useranswer[question.questionid]"
										:childIndex="0"
										:index="qid"
										:question="question"
										:questionType="typeOf(question.questiontype)"
										@saveAnswer="saveAnswer"
									></question>
								</div>
							</swiper-slide>
						</swiper>
						<div class="questionTool">
							<el-button :disabled="currentId <= 0" @click="goAnchor(currentId - 1)">上一题</el-button>
							<el-button :disabled="currentId >= questions.length - 1" @click="goAnchor(currentId + 1)">下一题</el-button>
						</div>
					</div>

					<!-- 分题型模式：长卷滚动 -->
					<template v-else>
						<div v-for="questid in setting.questionTypeSort" :key="questid">
							<div v-if="questions && questions[questid]" class="question">
								<h2 class="secTitle">{{ typeOf(questid).questype }}</h2>
								<div v-for="(question, qid) in questions[questid]" :id="`tag${question.questionid}`" :key="qid" class="qBlock">
									<div class="qTitle">
										<div class="qTitleText">第{{ qid + 1 }}题 【 {{ typeOf(question.questiontype).questype }} 】</div>
										<el-button v-if="signs[question.questionid]" type="danger" size="small" @click="signQuestion(question.questionid)">取消标记</el-button>
										<el-button v-else size="small" @click="signQuestion(question.questionid)">添加标记</el-button>
									</div>
									<question
										v-model:userAnswer="useranswer[question.questionid]"
										:childIndex="question.childindex"
										:index="qid"
										:parentquestype="typeOf(questid)"
										:question="question"
										:questionType="typeOf(question.questiontype)"
										@saveAnswer="saveAnswer"
									></question>
								</div>
							</div>
						</div>
					</template>
				</div>
			</main>
		</div>

		<!-- 实人确认 -->
		<el-dialog v-model="showFace" title="实人确认" width="520px" :close-on-click-modal="false" :show-close="false">
			<myCamera :faceverify="faceVerify" class="w-full"></myCamera>
		</el-dialog>
	</div>
</template>
<script>
import baseMixin from '@/framework/mixins/baseMixin.js';
import examApi from '@/framework/api/exam.js';
import myCamera from '@/views/components/desktop/Camera.vue';
import peWatermark from '@/views/components/desktop/Watermark.vue';
import storage from '@/framework/utils/storage.js';
import AnswerSaveEngine from '@/framework/exam/AnswerSaveEngine.js';
import clock from '@/framework/utils/clock.js';
import { ElMessage, ElMessageBox } from 'element-plus';
import { describeError } from '@/framework/http';
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import question from '@/views/components/desktop/ExamQuestion.vue';
import coachApi from '@/framework/api/coach.js';
import { Swiper, SwiperSlide } from 'swiper/vue';
import 'swiper/css';

export default {
	setup() {
		const authStore = useAuthStore();
		const user = computed(() => authStore.userInfo);
		return { user };
	},
	mixins: [baseMixin],
	data() {
		return {
			isready: false,
			sessionid: '',
			questions: [],
			useranswer: {},
			signs: {},
			setting: {},
			session: {},
			questionTypes: {},
			sectionOpen: {},
			leftTime: 0,
			clock: null,
			time: 0,
			timeString: '',
			basicExam: {},
			leaveNumber: 0,
			currentId: 0,
			/* 自动保存节奏（脏标记、20-35 秒上传、本机防抖落盘）统一在 AnswerSaveEngine 里，
			   组件 data 不再挂 saveTick/answerDirty 这类状态，避免两端各留一份 */
			showType: 0,
			showFace: false
		};
	},
	components: { question, Swiper, SwiperSlide, myCamera, peWatermark },
	computed: {
		// 辅导阶段考试复用同一个答题页，只把数据源换成 coach 接口
		isCoach() {
			return this.$route.path.includes('/coach/paper/');
		},
		watermarkText() {
			const u = this.user || {};
			const name = u.usertruename || u.username || '';
			const passport = u.userpassport || '';
			return (name + ' ' + passport).trim();
		}
	},
	async mounted() {
		this.sessionid = this.$route.params.sessionid;
		const localCache = new storage(this.sessionid);
		// 保存链路与移动端共用一份实现：脏标记 / 20-35 秒节奏 / 本机防抖落盘 / 失败节流提示
		this.saveEngine = new AnswerSaveEngine({
			storage: localCache,
			getReady: () => this.isready,
			getSetting: () => this.setting,
			getAnswer: () => this.useranswer,
			getSigns: () => this.signs,
			save: ({ userAnswer, signs }) =>
				this.isCoach
					? coachApi.saveExamSession({
							sessionId: this.sessionid,
							userAnswer,
							signs
						})
					: examApi.saveExamSessionAnswer({
							sessionId: this.sessionid,
							userAnswer,
							signs
						}),
			notify: () => ElMessage.warning('答案暂未保存到服务器（本机已备份）。请检查网络或联系监考老师。'),
			onFaceRequired: () => {
				this.showFace = true;
			}
		});
		await Promise.all([this.getData(), this.getQuestionTypes(), this.getLeftTime()]);
		// 只有「含未上传修改」的本机副本才覆盖服务端：已确认上传过的副本一律以服务端为准，
		// 否则换设备后旧答案会复活，把服务端已经清空的题又写回去
		if (localCache.getPending() && localCache.question && Object.keys(localCache.question).length > 0) {
			this.useranswer = localCache.question ?? {};
			// 恢复的正是服务端还没收到的修改：立刻置脏，让它按 20-35 秒节奏补传
			this.saveEngine.markDirty();
		}
		// 首次本机落盘 + 抽第一轮上传间隔：间隔严格落在 20-35 秒，之后每轮上传完再抽
		this.saveEngine.init();
		this.isready = true;
		const options = {
			time: this.time,
			leftTime: 0,
			show: (h, m, s) => {
				this.timeString = h + ':' + m + ':' + s;
				this.saveEngine.tick();
			},
			finish: () => {
				this.submitPaper();
			}
		};
		this.clock = new clock(options);
		this.clock.refresh(this.leftTime);
		if (this.basicExam.screenSwitchNumber && this.basicExam.screenSwitchNumber > 0) {
			window.addEventListener('blur', this.checkScreen);
		}
	},
	beforeRouteLeave: function () {
		this.clock ? this.clock.clear() : '';
		window.removeEventListener('blur', this.checkScreen);
		// 离开答题页：先把防抖中的本机备份落盘，脏且就绪时再补传一次，缩小主动离开的丢失窗口
		this.saveEngine.leave();
	},
	beforeUnmount: function () {
		// 清掉本机落盘防抖定时器（状态在引擎里，不挂在组件 data 上）
		this.saveEngine ? this.saveEngine.dispose() : '';
	},
	methods: {
		/* 服务端答案空值是 []，必须是对象才能按题目 id 存键值，否则会得到稀疏数组 */
		asAnswerMap(raw) {
			return AnswerSaveEngine.toAnswerMap(raw);
		},
		/* 以下三个是页面里的薄委托：模板与子组件的 @answer-change="saveAnswer" 不用改 */
		flushLocal() {
			this.saveEngine ? this.saveEngine.flush() : '';
		},
		uploadAnswer() {
			return this.saveEngine ? this.saveEngine.upload() : Promise.resolve();
		},
		qBtnClass(qid) {
			if (this.signs[qid] && this.signs[qid] !== '') return 'isDanger';
			if (this.useranswer[qid] && this.useranswer[qid] !== '') return 'isDone';
			return '';
		},
		isSectionOpen(questid) {
			return this.sectionOpen[questid] !== false;
		},
		toggleSection(questid) {
			this.sectionOpen[questid] = !this.isSectionOpen(questid);
		},
		typeOf(questid) {
			// 题型映射可能晚于试卷数据到达，模板里一律走这个兜底，避免渲染报错
			const types = this.questionTypes || {};
			return types[questid] || {};
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getQuestionTypes();
		},
		getLeftTime: async function () {
			const data = this.isCoach
				? await coachApi.getExamSessionTime(this.sessionid)
				: await examApi.getExamSessionLeftTime(this.sessionid);
			this.leftTime = data.time;
		},
		getData: async function () {
			try {
				const data = this.isCoach
					? await coachApi.getExamSession(this.sessionid)
					: await examApi.getExamSession(this.sessionid);
				this.basicExam = data.basicexam;
				this.setting = data.examsessionsetting;
				this.useranswer = this.asAnswerMap(data.examsessionuseranswer);
				this.session = {
					title: data.examsession
				};
				this.time = data.examsessionsetting.totalTime * 60;
				this.signs = this.asAnswerMap(data.examsessionsign);
				this.showType = Number(data.basicexam?.template);
				// 辅导阶段考试直接下发题型表，避免再依赖考试模块的题型接口
				if (data.examsessionquestiontypes) this.questionTypes = data.examsessionquestiontypes;
				const keys = Object.keys(data.examsessionquestion || {});
				const open = {};
				keys.forEach((k) => {
					open[k] = true;
				});
				this.sectionOpen = open;
				if (this.showType === 1) {
					this.questions = Object.values(data.examsessionquestion || {}).flat();
				} else {
					this.questions = data.examsessionquestion;
				}
			} catch (e) {
				if (!e?.silent) ElMessage.error(describeError(e, '试卷加载失败'));
				this.$router.go(-1);
			}
		},
		faceVerify: async function (face) {
			await examApi.verifyExamFace({
				sessionid: this.sessionid,
				face
			});
			this.showFace = false;
		},
		submitPaperLayer: function () {
			ElMessageBox.confirm('您确定要交卷吗？', '交卷确认', {
				confirmButtonText: '确定',
				cancelButtonText: '取消',
				type: 'warning'
			})
				.then(() => {
					this.submitPaper();
				})
				.catch(() => {});
		},
		submitPaper: async function () {
			// 交卷前先把防抖中的本机备份落盘，避免交卷瞬间丢失最后一次输入
			this.flushLocal();
			// 交卷后服务端会删掉会话行，先停引擎：避免在途请求拿到「会话不存在」再弹"答案暂未保存"
			this.saveEngine.halt();
			await this.execute(async () => {
				let data;
				try {
					data = this.isCoach
						? await coachApi.finishExamSession({
								sessionId: this.sessionid,
								userAnswer: this.useranswer
							})
						: await examApi.finishExamSession({
								sessionId: this.sessionid,
								userAnswer: this.useranswer
							});
				} catch (e) {
					// 交卷没成功（会话还在），恢复自动保存，别让考生后续作答不再同步
					this.saveEngine.resume();
					throw e;
				}
				// 交卷已全量提交答案，清掉脏标记，避免离开页面时再补发一次保存
				this.saveEngine.clearDirty();
				if (this.isCoach) {
					this.$router.replace('/desktop/home/coach/result/' + data.cehid);
					return;
				}
				this.$router.replace('/desktop/home/exam/result/' + data.ehid);
			}, null, null);
		},
		/* 选项/输入变化：只打脏标记并安排本机备份；服务端上传交给引擎的定时节奏，
		   这样点选与输入频率都不会打乱保存间隔，也不会一次点击一次请求 */
		saveAnswer: function () {
			this.saveEngine ? this.saveEngine.markDirty() : '';
		},
		goAnchor: function (selector) {
			// 切换题目是自然的落盘点：把上一题防抖中的输入立即写盘
			this.flushLocal();
			if (this.showType === 1) {
				this.currentId = Number(selector);
				const swiperEl = document.querySelector('.swiper');
				if (swiperEl && swiperEl.swiper) {
					swiperEl.swiper.slideTo(this.currentId);
				}
			} else {
				const el = document.querySelector(selector);
				if (el) {
					el.scrollIntoView({
						behavior: 'smooth',
						block: 'start'
					});
				}
			}
		},
		signQuestion: function (qid) {
			if (this.signs[qid]) {
				this.signs[qid] = '';
			} else {
				this.signs[qid] = qid;
			}
			// 标记也要同步到服务器（与答案共用一条保存通道）
			this.saveAnswer();
			this.flushLocal();
		},
		checkScreen: function () {
			const limit = Number(this.basicExam.screenSwitchNumber) || 0;
			if (this.leaveNumber >= limit) {
				this.submitPaper();
			} else {
				this.leaveNumber++;
				ElMessageBox.alert(`您已切屏 ${this.leaveNumber} 次，达到 ${limit} 次将自动交卷`, '切屏提示', {
					confirmButtonText: '知道了',
					type: 'warning'
				}).catch(() => {});
			}
		},
		onSlideChange: function (change) {
			this.currentId = change.activeIndex;
			// 切换题目是自然的落盘点：把上一题防抖中的输入立即写盘
			this.flushLocal();
		}
	}
};
</script>
<style scoped>
.examPage {
	min-height: 100vh;
	background: #f5f7fa;
}

.examTop {
	background: var(--el-color-primary);
	height: 72px;
}

.examTopInner {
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

.examTitle {
	font-size: 22px;
	color: #ffffff;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}

.examTopRight {
	display: flex;
	align-items: center;
	gap: 20px;
	flex: 0 0 auto;
}

.timeBox {
	display: flex;
	align-items: center;
	gap: 8px;
	color: #ffffff;
}

.timeText {
	font-size: 21px;
	letter-spacing: 2px;
	font-variant-numeric: tabular-nums;
}

.submitText {
	margin-left: 6px;
	letter-spacing: 2px;
}

.examWrap {
	display: flex;
	align-items: flex-start;
	gap: 15px;
	padding: 10px 15px;
	max-width: 1440px;
	margin: 0 auto;
	box-sizing: border-box;
}

.examAside {
	flex: 0 0 320px;
	width: 320px;
	display: flex;
	flex-direction: column;
	gap: 10px;
	position: sticky;
	top: 10px;
	max-height: calc(100vh - 92px);
	overflow-y: auto;
}

.userCard {
	background: #ffffff;
	border-radius: 6px;
	padding: 15px 10px;
	text-align: center;
}

.userName,
.userPassport {
	font-size: 16px;
	line-height: 2.2;
	color: #303133;
	word-break: break-all;
}

.userPassport {
	color: #909399;
	font-size: 14px;
}

.cardPanel {
	background: #ffffff;
	border-radius: 6px;
	padding: 15px 12px;
}

.cardTitle {
	line-height: 2.5;
	font-size: 16px;
	border-bottom: 1px solid #f0f0f0;
	margin-bottom: 12px;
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
	background: #ffffff;
	border-color: var(--el-color-primary);
	color: var(--el-color-primary);
	font-weight: 600;
}

.qBtn.isDanger {
	background: var(--el-color-danger);
	border-color: var(--el-color-danger);
	color: #ffffff;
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

.examMain {
	flex: 1;
	min-width: 0;
	background: #ffffff;
	border-radius: 6px;
	padding: 20px 25px;
	height: calc(100vh - 102px);
	overflow-y: auto;
	overflow-x: hidden;
	box-sizing: border-box;
}

.paperInner {
	position: relative;
	min-height: 100%;
	/* 水印（z-index:0）与内容（z-index:1）在同一层叠上下文里比较，水印不外溢 */
	isolation: isolate;
}

/* 内容压在淡色水印之上：水印只做底纹，不能盖住题干 */
.paperInner > :not(.peWatermark) {
	position: relative;
	z-index: 1;
}

.question {
	font-size: 16px;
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
}

.qTitleText {
	font-weight: 700;
}

.secTitle {
	font-size: 18px;
	padding: 10px 15px;
	border-left: 4px solid var(--el-color-primary);
	margin: 0 0 15px;
}

.qBlock {
	padding: 10px 15px;
}

.questionArea {
	max-height: calc(100vh - 140px);
	overflow-x: hidden;
	overflow-y: auto;
	padding-bottom: 120px;
	padding-right: 30px;
}

.questionTool {
	display: flex;
	justify-content: center;
	gap: 12px;
	padding: 16px 0;
}

@media (max-width: 1000px) {
	.examWrap {
		flex-direction: column;
	}
	.examAside {
		position: static;
		width: 100%;
		flex: none;
		max-height: none;
	}
	.examMain {
		width: 100%;
		height: auto;
	}
	.questionArea {
		max-height: none;
		padding-bottom: 20px;
	}
}
</style>