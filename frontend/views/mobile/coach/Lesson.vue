<template>
	<div class="w-full coachLessonPage">
		<van-nav-bar fixed placeholder left-arrow :title="lesson.coursetitle || '课时学习'" @click-left="$router.back()">
			<template #right>
				<span v-if="lesson.completed" class="doneTip">已完成</span>
			</template>
		</van-nav-bar>
		<div class="card-container m-cards">
			<div class="m-body">

				<!-- 取课件失败时明确报原因（阶段未解锁 / 阶段进度不存在等），不要落成「还没有配置学习内容」 -->
				<template v-if="loadError">
					<div class="docWrap m-card pad">
						<van-empty image="error" :description="loadError" />
						<van-button type="primary" block round @click="backToStage">返回阶段</van-button>
					</div>
				</template>

				<!-- 视频课时：与课程中心同一套 video.js 播放器，进度自动上报，播放结束自动完成 -->
				<template v-else-if="module === 'video'">
					<div class="m-group m-card" v-if="lesson.coursepath">
						<div class="videoBox">
							<coachPlayer ref="playerRef" :settings="playerSettings" :progress="playerProgress" :action="playerAction" />
						</div>
						<div class="tipLine">
							学习进度自动保存，播放结束后自动标记完成。
							<van-button v-if="lesson.completed" size="mini" plain type="primary" @click="resetStart">从头复习</van-button>
						</div>
					</div>
					<div class="m-card" v-else>
						<van-empty description="该课时还没有配置视频课件" />
					</div>
				</template>

				<template v-else-if="module === 'yaml'">
					<div class="scriptWrap m-card">
						<ScriptCoursePlayer
							:courseid="courseId"
							context="coach"
							:stageid="stageId"
							mode="study"
							@complete="onScriptComplete"
							@error="onScriptError"
						></ScriptCoursePlayer>
					</div>
				</template>

				<!-- PDF 课件：与课程中心同一套 pdfjs 预览组件 -->
				<template v-else-if="module === 'pdf'">
					<div class="pdfWrap m-card">
						<PdfViewer :src="lesson.coursepath" />
					</div>
				</template>

				<template v-else>
					<div class="docWrap m-card pad">
						<div v-if="lesson.coursedescribeHtml" v-html="lesson.coursedescribeHtml"></div>
						<div v-else-if="lesson.coursetext" v-html="lesson.coursetext"></div>
						<van-empty v-else description="该课时还没有配置学习内容" />
					</div>
				</template>

				<!-- PDF / 图文 / 文档可手动标记完成；视频与脚本按播放结束、末步自动完成 -->
				<div class="docActions" v-if="!loadError && module !== 'video' && module !== 'yaml'">
					<van-button v-if="!lesson.completed" type="primary" block round :loading="completing" @click="completeMaterial">
						我已学完
					</van-button>
					<div v-else class="doneLine">本课时已完成</div>
				</div>

				<div class="lessonNav">
					<van-button size="small" plain type="primary" :disabled="!prevLesson" @click="openLesson(prevLesson)">
						上一节
					</van-button>
					<span class="navIndex">{{ lessonIndex + 1 }}/{{ lessons.length }}</span>
					<van-button size="small" plain type="primary" :disabled="!nextLesson" @click="openLesson(nextLesson)">
						下一节
					</van-button>
				</div>

				<div class="m-group m-card" v-if="lessons.length">
					<div class="m-group-head">
						<span>本阶段课件</span>
						<span class="m-group-meta">{{ lessons.length }} 节</span>
					</div>
					<div class="sideList">
					<div
						v-for="(item, index) in lessons"
						:key="item.courseid"
						:class="['sideItem', { active: item.courseid === courseId, done: item.completed }]"
						@click="openLesson(item)"
					>
						<span class="sideIndex">{{ index + 1 }}</span>
						<div class="sideMain">
							<div class="sideName">{{ item.title }}</div>
							<div class="sideMeta">
								<span>{{ moduleName(item.module) }}</span>
								<span v-if="item.required" class="reqTag">必修</span>
								<span v-if="item.completed" class="doneTag">已完成</span>
							</div>
						</div>
					</div>
					</div>
				</div>

				<div class="stageFooter">
					<span v-if="stageInfo.statusText">阶段状态：{{ stageInfo.statusText }}</span>
					<span v-if="stageInfo.lessonTotal">必修 {{ stageInfo.lessonCompleted }}/{{ stageInfo.lessonTotal }}</span>
					<van-button size="small" plain type="primary" @click="backToStage">返回阶段</van-button>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';
import { contentWidth, contentHeight16x9 } from '@/framework/utils/layout.js';
import { makeAsyncCourseware } from '@/views/components/share/AsyncCourseware.js';
import { showSuccessToast, showToast } from 'vant';

// 课件区大体积组件按模块异步加载：video.js（约 682KB）、pdfjs（约 338KB）、脚本播放器
const coachPlayer = makeAsyncCourseware(() => import('@/views/components/mobile/Player.vue'));
const PdfViewer = makeAsyncCourseware(() => import('@/views/components/share/PdfViewer.vue'));
const ScriptCoursePlayer = makeAsyncCourseware(() => import('@/views/components/share/ScriptCoursePlayer.vue'));

export default {
	name: 'MobileCoachLesson',
	components: { coachPlayer, PdfViewer, ScriptCoursePlayer },
	data() {
		return {
			stageId: Number(this.$route.params.stageId || 0),
			courseId: Number(this.$route.params.courseId || 0),
			lesson: {},
			stageInfo: {},
			lessons: [],
			// 取课件失败的原因，直接展示给学员（如「当前阶段尚未解锁」）
			loadError: '',
			completing: false,
			// 播放器三件套：settings 只能在 loadLesson() 里整体赋值一次。
			// Player.vue 对 settings 是 deep watch，对象一变就重建播放器，模板里禁止写内联对象字面量。
			playerSettings: {},
			playerProgress: { progressControl: true, currentTime: 0 },
			playerAction: {
				record: (time) => this.saveVideoProgress(time),
				finish: () => this.onVideoEnded()
			}
		};
	},
	computed: {
		module() {
			return String(this.lesson.coursetype || '').toLowerCase();
		},
		lessonIndex() {
			return this.lessons.findIndex((item) => item.courseid === this.courseId);
		},
		prevLesson() {
			return this.lessonIndex > 0 ? this.lessons[this.lessonIndex - 1] : null;
		},
		nextLesson() {
			if (this.lessonIndex < 0 || this.lessonIndex >= this.lessons.length - 1) return null;
			return this.lessons[this.lessonIndex + 1];
		}
	},
	watch: {
		'$route.params.courseId'(value) {
			const next = Number(value || 0);
			if (!next || next === this.courseId) return;
			this.courseId = next;
			this.loadLesson();
		}
	},
	async mounted() {
		await this.loadLesson();
	},
	methods: {
		moduleName(value) {
			return (
				{
					video: '视频',
					pdf: 'PDF 文档',
					yaml: '脚本课件',
					md: '图文',
					text: '文档'
				}[value] ||
				value ||
				'课件'
			);
		},
		async loadLesson() {
			this.loadError = '';
			try {
				this.lesson = await coachApi.getLessonItem(this.stageId, this.courseId);
			} catch (e) {
				this.lesson = {};
				this.loadError = e?.message || '课时加载失败';
				return;
			}
			const stage = await coachApi.getStage(this.stageId);
			this.stageInfo = stage.stage || {};
			this.lessons = stage.lessons || [];
			if (this.module === 'video' && this.lesson.coursepath) {
				// 先给续播位置再给 settings：播放器 init 时会按 progress.currentTime 跳转
				this.playerProgress = {
					progressControl: true,
					currentTime: Number(this.lesson.logprogress) || 0
				};
				// 播放器按容器实际宽度撑满：实测 .page-container 内容盒（不再写死 -46 这类常数）
				const width = contentWidth();
				this.playerSettings = {
					source: this.lesson.coursepath,
					width: width,
					height: contentHeight16x9(width),
					autoplay: true
				};
			}
		},
		openLesson(item) {
			if (!item || item.courseid === this.courseId) return;
			this.$router.push('/mobile/coach/lesson/' + this.stageId + '/' + item.courseid);
		},
		// 播放器每隔 20 秒（time % 20 === 0）回调一次，与服务端进度接口对齐
		saveVideoProgress(time) {
			if (this.module !== 'video' || this.lesson.completed) return;
			const seconds = Math.floor(Number(time) || 0);
			if (seconds <= 0) return;
			coachApi.saveLessonProgress({ stageId: this.stageId, courseId: this.courseId, seconds }).catch(() => {});
		},
		resetStart() {
			// 异步组件加载完成后才会有实例方法，未就绪时静默忽略
			this.$refs.playerRef?.seekTo?.(0);
			this.$refs.playerRef?.play?.();
		},
		async onVideoEnded() {
			if (this.lesson.completed) return;
			try {
				const data = await coachApi.finishLessonVideo(this.stageId, this.courseId);
				this.lesson.completed = true;
				this.stageInfo = { ...this.stageInfo, ...data };
				showSuccessToast('本课时已完成');
			} catch (e) {
				if (!e?.silent) showToast('课时完成状态保存失败');
			}
		},
		async completeMaterial() {
			this.completing = true;
			try {
				const data = await coachApi.completeLesson(this.stageId, this.courseId);
				this.lesson.completed = true;
				this.stageInfo = { ...this.stageInfo, ...data };
				showSuccessToast('本课时已完成');
			} catch (e) {
				if (!e?.silent) showToast('标记完成失败');
			} finally {
				this.completing = false;
			}
		},
		async onScriptComplete() {
			if (this.lesson.completed) return;
			try {
				const data = await coachApi.completeLesson(this.stageId, this.courseId);
				this.lesson.completed = true;
				this.stageInfo = { ...this.stageInfo, ...data };
			} catch (e) {
				// 忽略：脚本已到末步，完成状态下次进入再同步
			}
		},
		onScriptError() {
			showToast('脚本课件加载失败');
		},
		backToStage() {
			this.$router.push('/mobile/coach/stage/' + this.stageId);
		}
	}
};
</script>

<style scoped>
.coachLessonPage {
	padding-bottom: 20px;
	position: relative;
	z-index: 1;
}
.doneTip {
	font-size: 12px;
	color: #16b777;
}
/* 单纸面（.coach-sheet）：课件/图文与纸面齐边，
   操作条、上下节、侧栏列表用分隔线与留白分区，不再套白卡 */
.videoBox {
	background: #000;
	overflow: hidden;
}
.scriptWrap {
	padding: 0;
	overflow: hidden;
}
.pdfWrap {
	padding: 0;
	overflow: hidden;
}
.docWrap {
	padding: 14px;
	font-size: 16px;
	line-height: 1.8;
	color: #323233;
}
.docWrap :deep(img) {
	max-width: 100%;
}
.tipLine {
	padding: 10px 14px;
	font-size: 12px;
	color: #969799;
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
}
.docActions {
	padding: 0;
}
.doneLine {
	text-align: center;
	font-size: 13px;
	color: #16b777;
	padding: 6px 0;
}
.lessonNav {
	padding: 0;
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
}
.navIndex {
	font-size: 12px;
	color: #969799;
}
.sideItem {
	display: flex;
	gap: 8px;
	align-items: center;
	padding: 12px 14px;
	border-top: 1px solid #f2f3f5;
}
.sideList .sideItem:first-child {
	border-top: none;
}
.sideItem.active {
	background: rgba(2, 117, 110, 0.06);
}
.sideIndex {
	width: 20px;
	height: 20px;
	flex: 0 0 20px;
	border-radius: 50%;
	background: #f2f3f5;
	color: #969799;
	font-size: 12px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
}
.sideItem.active .sideIndex {
	background: #667eea;
	color: #fff;
}
.sideItem.done .sideIndex {
	background: #e7f6ec;
	color: #16b777;
}
.sideMain {
	flex: 1;
	min-width: 0;
}
.sideName {
	font-size: 14px;
	color: #323233;
	line-height: 1.4;
	overflow: hidden;
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}
.sideItem.active .sideName {
	color: #667eea;
	font-weight: 600;
}
.sideMeta {
	margin-top: 2px;
	display: flex;
	gap: 8px;
	font-size: 12px;
	color: #969799;
}
.reqTag {
	color: #ee0a24;
}
.doneTag {
	color: #16b777;
}
.stageFooter {
	padding: 0;
	display: flex;
	align-items: center;
	gap: 10px;
	font-size: 12px;
	color: #969799;
	justify-content: space-between;
}
</style>
