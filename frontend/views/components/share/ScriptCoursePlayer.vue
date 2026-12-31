<template>
	<div class="scScope scPlayer">
		<div v-if="loading" class="scState">
			<div class="scStateTitle">正在加载课件…</div>
		</div>

		<div v-else-if="loadError" class="scState">
			<div class="scStateTitle">{{ loadError.title }}</div>
			<div>{{ loadError.message }}</div>
			<button type="button" class="scBtn" @click="load">重试</button>
		</div>

		<template v-else-if="current">
			<div class="scPlayerHead">
				<div class="scPlayerTitles">
					<span class="scPlayerCourse">{{ script.title || ast.meta?.title || '脚本课件' }}</span>
					<span class="scPlayerScene" v-if="current.scene.title">场景 {{ current.scene.no }} · {{ current.scene.title }}</span>
				</div>
				<div class="scPlayerMeta">
					<span>第 {{ currentIndex + 1 }} / {{ stepCount }} 步</span>
					<div class="scBar">
						<div class="scBarFill" :style="{ width: percent + '%' }"></div>
					</div>
					<span>{{ percent }}%</span>
					<button v-if="ttsState !== 'off'" type="button" class="scTtsBtn"
						:disabled="ttsLoading && ttsState !== 'local'" @click="speak">
						{{ ttsButtonText }}
					</button>
				</div>
				<!-- 朗读只出声、不展示浏览器原生播放器：原生 controls 与课件视觉完全不同源，还白占一整行；
					     元素本身保留（display:none 不影响出声），只把播放态回传给左侧按钮做「停止朗读 / 再次朗读」切换。 -->
					<audio v-if="audioUrl" ref="ttsAudio" :src="audioUrl" preload="auto" class="scPlayerAudio"
						@play="ttsPlaying = true" @pause="ttsPlaying = false" @ended="ttsPlaying = false"
						@error="onTtsAudioError"></audio>
			</div>

			<div v-if="notice" class="scNotice">{{ notice }}</div>

			<div class="scPlayerBody">
				<h3 class="scStepTitle">{{ current.step.title }}</h3>
				<p v-if="current.step.summary" class="scStepSummary">{{ current.step.summary }}</p>

				<div class="scBlocks">
					<component v-for="block in current.step.blocks" :key="block.id" :is="blockComponent(block)"
						:block="block" :result="results[block.id] || null" :submitting="!!submitting[block.id]"
						@submit="onAnswer" @retry="retry" />
				</div>
			</div>

			<div class="scPlayerFoot">
				<div class="scFootSteps">
					<span>{{ current.scene.title || '未命名场景' }}</span>
					<span>·</span>
					<span>第 {{ current.step.no }} / {{ current.scene.steps.length }} 步</span>
					<span v-if="mode === 'preview'">· 预览模式，不记录进度</span>
				</div>
				<div class="scFootActions">
					<button type="button" class="scBtn" :disabled="currentIndex === 0" @click="prev">上一步</button>
					<button v-if="!isLast" type="button" class="scBtn primary" @click="next">下一步</button>
					<button v-else type="button" class="scBtn primary" :disabled="finishing"
						@click="finish">
						{{ finished ? '已完成' : '完成课程' }}
					</button>
				</div>
			</div>
		</template>

		<div v-else class="scState">
			<div class="scStateTitle">课件内容为空</div>
			<div>这个脚本还没有可播放的步骤，请作者补充后再试。</div>
		</div>
	</div>
</template>

<script>
import scriptCoursePlayerApi from '@/framework/api/scriptcourse.js';
import scriptCourseAdminApi from '@/framework/api/admin/scriptcourse.js';
import { describeError } from '@/framework/http';
import * as browserTts from './scriptcourse/browserTts.js';

import MarkdownBlock from './scriptcourse/blocks/MarkdownBlock.vue';
import ImageBlock from './scriptcourse/blocks/ImageBlock.vue';
import VideoBlock from './scriptcourse/blocks/VideoBlock.vue';
import AudioBlock from './scriptcourse/blocks/AudioBlock.vue';
import CalloutBlock from './scriptcourse/blocks/CalloutBlock.vue';
import CodeBlock from './scriptcourse/blocks/CodeBlock.vue';
import QuizBlock from './scriptcourse/blocks/QuizBlock.vue';
import TableBlock from './scriptcourse/blocks/TableBlock.vue';
import FlashcardBlock from './scriptcourse/blocks/FlashcardBlock.vue';
import FillBlock from './scriptcourse/blocks/FillBlock.vue';
import AttachmentBlock from './scriptcourse/blocks/AttachmentBlock.vue';
import DividerBlock from './scriptcourse/blocks/DividerBlock.vue';

import './scriptcourse/tokens.css';
import './scriptcourse/player.css';

const BLOCK_COMPONENTS = {
	markdown: MarkdownBlock,
	image: ImageBlock,
	video: VideoBlock,
	audio: AudioBlock,
	callout: CalloutBlock,
	code: CodeBlock,
	quiz: QuizBlock,
	table: TableBlock,
	flashcard: FlashcardBlock,
	fill: FillBlock,
	attachment: AttachmentBlock,
	divider: DividerBlock,
};

/**
 * 脚本课程播放器（通用组件）。
 *
 * 两种用法，区别只在数据源与副作用：
 * - mode="study"（默认）：走学员端接口，受课程 Access 校验，切步上报进度、判题交给服务端；
 * - mode="preview"：走后台接口（换 scriptid），答案可见、本地判题、不写进度。
 *
 * 组件不关心课程列表和入口，父级给 courseid（或 scriptid）即可。
 */
export default {
	name: 'ScriptCoursePlayer',
	props: {
		/** 课程 ID，study 模式必填 */
		courseid: { type: Number, default: 0 },
		/** 脚本 ID，preview 模式必填 */
		scriptid: { type: Number, default: 0 },
		/** 访问上下文：course / stage */
		context: { type: String, default: 'course' },
		stageid: { type: Number, default: 0 },
		/** study | preview */
		mode: { type: String, default: 'study' },
		/** 指定起始步骤（可选） */
		startStepId: { type: String, default: '' },
	},
	emits: ['complete', 'progress', 'error'],
	data() {
		return {
			loading: false,
			loadError: null,
			script: {},
			ast: {},
			version: 0,
			currentStepId: '',
			results: {},
			submitting: {},
			notice: '',
			finished: false,
			finishing: false,
			ttsState: 'unknown', // unknown / on（云端可用）/ off（无入口）/ local（本机语音兜底）
			ttsLoading: false,
			ttsLocalAllowed: true, // 后台「允许学员用本机语音朗读」
			audioUrl: '',
			ttsPlaying: false, // 云端音频是否正在播（原生播放器已隐藏，靠它驱动按钮文案）
			lastReportedStep: '',
		};
	},
	computed: {
		flatSteps() {
			const list = [];
			const scenes = this.ast.scenes || [];
			scenes.forEach((scene) => {
				(scene.steps || []).forEach((step) => {
					list.push({ scene, step });
				});
			});
			return list;
		},
		stepCount() {
			return this.flatSteps.length;
		},
		currentIndex() {
			const i = this.flatSteps.findIndex((item) => item.step.id === this.currentStepId);
			return i >= 0 ? i : 0;
		},
		current() {
			return this.flatSteps[this.currentIndex] || null;
		},
		percent() {
			if (!this.stepCount) return 0;
			return Math.round(((this.currentIndex + 1) / this.stepCount) * 100);
		},
		isLast() {
			return this.stepCount > 0 && this.currentIndex === this.stepCount - 1;
		},
		ttsButtonText() {
			if (this.ttsState === 'local') {
				return this.ttsLoading ? '停止朗读' : '本机朗读';
			}
			if (this.ttsLoading) return '合成中…';
			if (this.ttsPlaying) return '停止朗读';
			return this.audioUrl ? '再次朗读' : '朗读本步';
		},
		/** 本步可朗读的文字：优先 narration，其次正文块纯文本 */
		speakText() {
			const step = this.current?.step;
			if (!step) return '';
			const narration = String(step.narration || '').trim();
			if (narration) return narration;
			const parts = [];
			(step.blocks || []).forEach((block) => {
				if (block.type !== 'markdown' && block.type !== 'callout') return;
				const text = this.htmlToText(block.html || block.text || '');
				if (text) parts.push(text);
			});
			return parts.join('。');
		},
	},
	watch: {
		currentStepId: 'onStepChange',
	},
	mounted() {
		this.load();
	},
	beforeUnmount() {
		// speechSynthesis 是全局单例，离开播放器必须停掉，否则会继续念
		browserTts.stop();
	},
	methods: {
		htmlToText(html) {
			const box = document.createElement('div');
			box.innerHTML = html;
			return (box.textContent || '').replace(/\s+/g, ' ').trim();
		},
		blockComponent(block) {
			return BLOCK_COMPONENTS[block.type] || MarkdownBlock;
		},
		load: async function () {
			this.loading = true;
			this.loadError = null;
			try {
				let data;
				if (this.mode === 'preview') {
					data = await scriptCourseAdminApi.getPlayer({ scriptid: this.scriptid });
				} else {
					data = await scriptCoursePlayerApi.getData({
						courseid: this.courseid,
						context: this.context,
						stageid: this.stageid,
					});
				}

				this.script = data.script || {};
				this.ast = data.ast || {};
				this.version = Number(data.version || 0);
				this.ttsLocalAllowed = data.tts ? data.tts.browser_fallback !== false : true;

				const progress = data.progress || {};
				const resumeId = this.startStepId
					|| progress.stepId
					|| (this.flatSteps[0]?.step.id ?? '');
				const exists = this.flatSteps.some((item) => item.step.id === resumeId);
				this.currentStepId = exists ? resumeId : (this.flatSteps[0]?.step.id ?? '');

				if (progress.mode === 'review' || progress.moduleCompleted) {
					this.notice = '你已经完成过这门课程，现在是复习模式。';
				} else if (progress.mode === 'sync_pending') {
					this.notice = '上次的学习进度还在同步，已为你恢复到最近一步。';
				} else if (progress.versionChanged) {
					this.notice = '课件已更新，学习进度从头开始。';
				}
			} catch (e) {
				this.loadError = {
					title: '课件加载失败',
					message: describeError(e, '请稍后重试，或联系管理员'),
				};
				this.$emit('error', e);
			} finally {
				this.loading = false;
			}
		},
		goStep(index) {
			const target = this.flatSteps[index];
			if (!target) return;
			this.currentStepId = target.step.id;
		},
		prev() {
			this.goStep(this.currentIndex - 1);
		},
		next() {
			// 步骤内的 next 只在同一场景内生效，跨场景由扁平顺序兜底
			const cur = this.current;
			if (cur && cur.step.next) {
				const target = cur.scene.steps.find((s) => s.id === cur.step.next);
				if (target) {
					this.currentStepId = target.id;
					return;
				}
			}
			this.goStep(this.currentIndex + 1);
		},
		onStepChange(stepId) {
			this.notice = '';
			this.audioUrl = '';
			this.ttsPlaying = false;
			// 换步骤时停掉本机朗读，避免念着上一步的内容
			browserTts.stop();
			this.ttsLoading = false;
			if (!stepId || this.mode === 'preview') return;
			this.report(stepId, false);
		},
		report: async function (stepId, completed) {
			if (this.mode === 'preview') return;
			this.lastReportedStep = stepId;
			try {
				const res = await scriptCoursePlayerApi.saveProgress({
					courseid: this.courseid,
					context: this.context,
					stageid: this.stageid,
					stepid: stepId,
					version: this.version,
					completed,
				});
				if (res.versionChanged) {
					this.notice = res.msg || '课件已更新，请重新进入学习。';
					return;
				}
				this.$emit('progress', res.progress || null);
			} catch (e) {
				// 进度上报失败不打断学习：只在控制台留痕，页面不弹错
				console.warn('[ScriptCoursePlayer] 进度上报失败', e);
			}
		},
		finish: async function () {
			if (!this.current) return;
			this.finishing = true;
			try {
				if (this.mode !== 'preview') {
					await this.report(this.current.step.id, true);
				}
				this.finished = true;
				this.$emit('complete', {
					courseid: this.courseid,
					scriptid: Number(this.script.id || this.scriptid || 0),
					version: this.version,
					sceneId: this.current.scene.id,
					stepId: this.current.step.id,
					percent: 100,
				});
			} finally {
				this.finishing = false;
			}
		},
		onAnswer: async function ({ blockId, value }) {
			const block = this.findBlock(blockId);
			if (!block || this.submitting[blockId]) return;

			if (this.mode === 'preview') {
				this.results = { ...this.results, [blockId]: this.judgeLocally(block, value) };
				return;
			}

			this.submitting = { ...this.submitting, [blockId]: true };
			try {
				const res = await scriptCoursePlayerApi.judge({
					courseid: this.courseid,
					context: this.context,
					stageid: this.stageid,
					blockid: blockId,
					answer: value,
					version: this.version,
				});
				this.results = {
					...this.results,
					[blockId]: {
						correct: !!res.correct,
						explanation: res.explanation || '',
						correctIds: res.correctOptionIds || [],
					},
				};
			} catch (e) {
				this.notice = describeError(e, '判题失败，请重试');
			} finally {
				this.submitting = { ...this.submitting, [blockId]: false };
			}
		},
		retry(blockId) {
			const next = { ...this.results };
			delete next[blockId];
			this.results = next;
		},
		findBlock(blockId) {
			for (const item of this.flatSteps) {
				const hit = (item.step.blocks || []).find((b) => b.id === blockId);
				if (hit) return hit;
			}
			return null;
		},
		/**
		 * 预览模式的本地判题：后台接口返回的 AST 带答案，规则与后端 JudgeService 保持一致
		 * （填空：去首尾空白 + 折叠连续空白，可忽略 ASCII 大小写）。
		 */
		judgeLocally(block, value) {
			if (block.type === 'quiz') {
				const correctIds = (block.optionItems || []).filter((o) => o.correct).map((o) => o.id);
				const picked = Array.isArray(value) ? value : [value];
				const same = picked.length === correctIds.length
					&& picked.every((id) => correctIds.includes(id));
				return { correct: same, explanation: block.explanation || '', correctIds };
			}
			if (block.type === 'fill') {
				const norm = (text) => String(text || '').trim().replace(/\s+/g, ' ');
				const caseSensitive = !!block.caseSensitive;
				const input = caseSensitive ? norm(value) : norm(value).toLowerCase();
				const ok = (block.answers || []).some((answer) => {
					const target = caseSensitive ? norm(answer) : norm(answer).toLowerCase();
					return target === input;
				});
				return { correct: ok, explanation: block.explanation || '', correctIds: [] };
			}
			return { correct: false, explanation: '', correctIds: [] };
		},
		speak: async function () {
			if (!this.current) return;
			if (this.ttsState === 'local') {
				this.speakLocal();
				return;
			}
			// 本步的云端音频已经拿到：按钮退化为「播放 / 停止」，避免每次重听都再请求一次合成
			if (this.audioUrl) {
				this.toggleCloudAudio();
				return;
			}
			if (this.ttsLoading) return;
			this.ttsLoading = true;
			try {
				let res;
				if (this.mode === 'preview') {
					res = await scriptCourseAdminApi.playTts({
						scriptid: this.scriptid,
						stepid: this.current.step.id,
						version: this.version,
					});
				} else {
					res = await scriptCoursePlayerApi.tts({
						courseid: this.courseid,
						context: this.context,
						stageid: this.stageid,
						stepid: this.current.step.id,
						version: this.version,
					});
				}
				const url = res?.chunks?.[0]?.url || '';
				if (!url) {
					this.notice = '这一步没有可朗读的文字。';
					return;
				}
				this.ttsState = 'on';
				this.audioUrl = url;
				// 播放云端音频前停掉本机朗读，避免两个声音重叠
				browserTts.stop();
				// 原生播放器已隐藏，必须自己发起播放；autoplay 属性在部分浏览器会被拦截
				await this.$nextTick();
				this.playCloudAudio();
			} catch (e) {
				if (e?.errcode === 'course.tts_not_ready') {
					await this.useLocalTts(e.message);
					return;
				}
				this.notice = describeError(e, '朗读失败，请稍后重试');
			} finally {
				this.ttsLoading = false;
			}
		},
		/** 播放已合成的云端音频（元素本身 display:none，用户只听到声音） */
		playCloudAudio: function () {
			const el = this.$refs.ttsAudio;
			if (!el) return;
			el.currentTime = 0;
			const p = el.play();
			if (p && typeof p.catch === 'function') {
				p.catch(() => {
					// 浏览器拦截了自动播放（非手势触发）：提示一次，用户再点一下按钮即可
					this.ttsPlaying = false;
					this.notice = '浏览器阻止了自动播放，点击「再次朗读」即可播放。';
				});
			}
		},
		/** 同一段音频的播放 / 停止切换，重听不再请求合成接口 */
		toggleCloudAudio: function () {
			const el = this.$refs.ttsAudio;
			if (!el) return;
			this.notice = '';
			if (!el.paused) {
				el.pause();
				el.currentTime = 0;
				this.ttsPlaying = false;
				return;
			}
			browserTts.stop();
			this.playCloudAudio();
		},
		onTtsAudioError: function () {
			this.ttsPlaying = false;
			this.notice = '语音加载失败，请重新点击朗读。';
		},
		/**
		 * 云端 TTS 不可用时的兜底：改用浏览器本机语音。
		 * 必须显式告知学员"这是本机语音"——音色由设备决定，不是课件配音。
		 */
		useLocalTts: async function (reason) {
			const message = reason || '语音合成未开启。';
			if (!this.ttsLocalAllowed || !browserTts.isSupported()) {
				this.ttsState = 'off';
				this.notice = message;
				return;
			}
			const hasChinese = await browserTts.loadVoices();
			if (!hasChinese) {
				this.ttsState = 'off';
				this.notice = `${message}当前设备没有中文语音包，暂时无法朗读。`;
				return;
			}
			this.ttsState = 'local';
			this.notice = '云端语音合成未开启，已改用「本机朗读」，音色由你的设备决定。';
			this.speakLocal();
		},
		speakLocal: function () {
			// 已经在念：再点一次就是停止
			if (this.ttsLoading) {
				browserTts.stop();
				this.ttsLoading = false;
				return;
			}
			const text = this.speakText;
			if (!text) {
				this.notice = '这一步没有可朗读的文字。';
				return;
			}
			const started = browserTts.speak(text, {
				onEnd: () => {
					this.ttsLoading = false;
				},
				onError: (err) => {
					this.ttsLoading = false;
					this.notice = err?.message ? `本机朗读失败：${err.message}` : '本机朗读失败。';
				},
			});
			if (!started) {
				this.notice = '当前浏览器不支持本机语音朗读。';
				return;
			}
			this.ttsLoading = true;
		},
	},
};
</script>