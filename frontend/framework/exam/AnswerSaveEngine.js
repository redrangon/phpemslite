/**
 * 答题自动保存引擎（PC / H5 共用）
 *
 * 为什么要有这个：电脑端 desktop/home/exam/Paper.vue 与移动端 mobile/exam/Paper.vue
 * 各有一套逐行相同的保存链路（脏标记 / 20-35 秒节奏 / 本机 800ms 防抖落盘 / 失败节流提示），
 * 一次节奏改动要同步两边，漏改一处就是线上事故。逻辑收敛到这里，两端只留 5 行委托。
 *
 * 设计约束：
 * - 纯类，零 Vue / 零 Element / 零 Vant / 零 api 依赖。api 分支、toast、人脸弹窗全部由调用方注入，
 *   所以 PC 用 ElMessage、H5 用 showToast，互不影响。
 * - 只用注入的 storage 落盘（framework/utils/storage.js 的实例，内部走加密 localStorage）。
 * - 时间源、随机源、防抖时长、提示间隔都可注入，便于直接 node 跑断言（tests/js/answerSaveEngine.test.mjs）。
 *
 * 节奏口径（与后端 examsessionsetting.saveInterval 对齐）：
 *   服务端下发基准 20-30 秒 → 每轮再叠 0-5 秒抖动 → 实际间隔 20-35 秒。
 *   阈值每轮只抽一次（每 tick 重抽会往低端偏）。答案没变（不脏）时一个请求都不发。
 *
 * 提交口径（不要改，改了就是丢答案）：
 * - 每次上传提交的是「整卷快照」，服务端只做整体覆盖，不合并、不做差量。
 * - 「取消全部选项」在该题表现为值 ''（空串），必须随快照一起提交并落库；
 *   任何「跳过空值 / 只传变化项」的优化都会让清空动作变成"没有变化"，旧答案被复活。
 * - 是否作答题统一以值非空判断（后端 `$userAnswers[$qid] ?? false`），'' = 未作答。
 *
 * 本地快照口径：只有「包含服务端还没收到的修改」的本地副本才允许覆盖服务端答案，
 * 依据是注入的 storage 上的待上传标记（`getPending()` / `setPending(bool)`）。
 * 已确认上传过的本地副本一律以服务端为准，否则换设备后旧答案会复活、把服务端已清空的值顶回去。
 *
 * 用法（页面 mounted 里）：
 *   this.saveEngine = new AnswerSaveEngine({
 *       storage: new storage(sessionId),
 *       getReady: () => this.isready,
 *       getSetting: () => this.setting,
 *       getAnswer: () => this.useranswer,
 *       getSigns: () => this.signs,
 *       save: ({ userAnswer, signs }) => examApi.saveExamSessionAnswer({...}),
 *       notify: () => ElMessage.warning('答案暂未保存…'),
 *       onFaceRequired: () => { this.showFace = true; }
 *   });
 *   this.saveEngine.init();
 *
 *   clock 的 show 回调 → this.saveEngine.tick()
 *   选项/输入变化      → this.saveEngine.markDirty()
 *   切题 / 标记 / 交卷 → this.saveEngine.flush()
 *   离开路由          → this.saveEngine.leave()
 *   交卷发起前        → this.saveEngine.halt()   （交卷后服务端会删会话行，迟到请求只会误报）
 *   组件卸载          → this.saveEngine.dispose()
 */

const DEFAULT_BASE_INTERVAL = 20; // 服务端没下发 saveInterval 时的兜底基准（秒）
const JITTER_RANGE = 6; // 每轮叠加 0-5 秒抖动，上限 35 秒
const DEFAULT_LOCAL_DELAY = 800; // 主观题连续输入时的本机落盘防抖（毫秒）
const DEFAULT_WARN_INTERVAL = 60000; // 保存失败提示节流（毫秒）

class AnswerSaveEngine {
	constructor(options = {}) {
		this.storage = options.storage || null;
		this.getReady = options.getReady || (() => true);
		this.getSetting = options.getSetting || (() => null);
		this.getAnswer = options.getAnswer || (() => ({}));
		this.getSigns = options.getSigns || (() => ({}));
		this.save = options.save || null;
		this.notify = options.notify || (() => {});
		this.onFaceRequired = options.onFaceRequired || (() => {});
		this.now = options.now || (() => Date.now());
		this.random = options.random || (() => Math.random());
		this.localDelay = options.localDelay === undefined ? DEFAULT_LOCAL_DELAY : options.localDelay;
		this.warnInterval = options.warnInterval === undefined ? DEFAULT_WARN_INTERVAL : options.warnInterval;

		this.dirty = false;
		this.tickCount = 0;
		this.gap = 0;
		this.lastSnapshot = '';
		/* null 表示还没提示过：不能用 0 当哨兵，否则注入的时间源较小时第一次提示会被节流吃掉 */
		this.warnAt = null;
		this.localTimer = null;
		this.inFlight = false;
		/* 交卷后置真：不再发请求、不再提示失败（会话行已被服务端删除） */
		this.halted = false;
	}

	/* 服务端答案空值是 []，必须是对象才能按题目 id 存键值，否则会得到稀疏数组 */
	static toAnswerMap(raw) {
		if (!raw || typeof raw !== 'object' || Array.isArray(raw)) return {};
		return { ...raw };
	}

	get isDirty() {
		return this.dirty;
	}

	/* 首次本机落盘 + 抽第一轮上传间隔；必须在 isReady 置真之前调用（与改造前顺序一致） */
	init() {
		this.syncLocal();
		this.gap = this.nextGap();
	}

	/* 选项/标记/输入变化：只打脏标记并安排本机备份，服务端上传交给 tick 的定时节奏 */
	markDirty() {
		this.dirty = true;
		/* 本机副本从此含"服务端还没收到的修改"，刷新恢复时优先于服务端 */
		this.setPending(true);
		this.scheduleLocal();
	}

	/* 输入过程中合并写盘：主观题每敲一个字都会走到这里，停顿 localDelay 才真正落盘一次 */
	scheduleLocal() {
		if (this.localTimer) clearTimeout(this.localTimer);
		this.localTimer = setTimeout(() => {
			this.localTimer = null;
			this.syncLocal();
		}, this.localDelay);
	}

	/* 立即落盘（切题、标记、交卷、离开前调用）；未就绪时不写，避免把空答案盖掉本机备份 */
	flush() {
		if (this.localTimer) clearTimeout(this.localTimer);
		this.localTimer = null;
		if (!this.getReady()) return;
		this.syncLocal();
	}

	/* 只有答案/标记真的变了才写 localStorage：每秒 tick 不再重复加密写盘 */
	syncLocal() {
		if (!this.storage) return;
		const snapshot = JSON.stringify(this.getAnswer()) + '|' + JSON.stringify(this.getSigns());
		if (snapshot === this.lastSnapshot) return;
		this.lastSnapshot = snapshot;
		this.storage.syncData(this.getAnswer());
	}

	/* 每秒调用一次：不脏直接返回；到阈值才上传，并把下一轮间隔重抽一次 */
	async tick() {
		if (this.halted) return;
		if (!this.dirty) return;
		this.tickCount++;
		if (this.tickCount < this.gap) return;
		this.tickCount = 0;
		this.gap = this.nextGap();
		await this.upload();
	}

	/* 上一轮还没回来就跳过本轮：脏标记会保留，下一轮继续（防重叠请求把答案写乱） */
	async upload() {
		if (!this.save) return;
		if (this.halted) return;
		if (this.inFlight) return;
		this.inFlight = true;
		try {
			const data = await this.save({
				userAnswer: this.getAnswer(),
				signs: this.getSigns()
			});
			/* 交卷已经发起，这个请求的结果不再具有意义，也不能再提示考生 */
			if (this.halted) return;
			if (data && data.faceVerify === 1) this.onFaceRequired();
			// saved=0 表示服务端没落库（会话 token 失配等），必须让考生知道，且保持脏标记
			if (data && data.saved === 0) {
				this.warnFailed();
				return;
			}
			this.dirty = false;
			/* 服务端已收到本轮全部答案，本机副本不再"待上传" */
			this.setPending(false);
		} catch (e) {
			if (!this.halted) this.warnFailed();
		} finally {
			this.inFlight = false;
		}
	}

	/* 离开答题页（返回考场列表等）：先把防抖中的本机备份落盘，再补传一次缩小丢失窗口 */
	async leave() {
		if (this.halted) return;
		this.flush();
		if (!this.getReady() || !this.dirty) return;
		await this.upload();
	}

	/* 交卷已全量提交答案，清脏标记，避免离开页面时再补发一次保存 */
	clearDirty() {
		this.dirty = false;
	}

	/*
	 * 交卷发起前调用：服务端 finishExamSession 会删掉会话行，
	 * 之后任何在途/后续请求都只会拿到「会话不存在」，把考生吓一跳。
	 * 置终态后 upload/tick/leave 全部短路，失败提示也一并静默。
	 */
	halt() {
		this.halted = true;
		if (this.localTimer) clearTimeout(this.localTimer);
		this.localTimer = null;
		this.setPending(false);
	}

	/* 交卷请求失败时回滚 halt：会话还在，自动保存要继续兜住考生的答案 */
	resume() {
		this.halted = false;
		/* halt 清掉过待上传标记，回滚时要还原：此刻还脏，本机副本确实没被服务端确认 */
		if (this.dirty) this.setPending(true);
	}

	/* 待上传标记只有注入了带该方法的 storage 才生效（纯类，不直连 localStorage） */
	setPending(flag) {
		if (this.storage && typeof this.storage.setPending === 'function') {
			this.storage.setPending(!!flag);
		}
	}

	dispose() {
		if (this.localTimer) clearTimeout(this.localTimer);
		this.localTimer = null;
	}

	/* 基准间隔取自服务端抽卷时固化的 saveInterval（20-30 秒），每轮叠 0-5 秒抖动打散全场相位 */
	nextGap() {
		const setting = this.getSetting();
		const base = Number(setting && setting.saveInterval) || DEFAULT_BASE_INTERVAL;
		return base + Math.floor(this.random() * JITTER_RANGE);
	}

	/* 一分钟内只提示一次，避免断网时刷屏 */
	warnFailed() {
		const now = this.now();
		if (this.warnAt !== null && now - this.warnAt < this.warnInterval) return;
		this.warnAt = now;
		this.notify();
	}
}

export default AnswerSaveEngine;
