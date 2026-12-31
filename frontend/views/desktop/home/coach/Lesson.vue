<template>
	<main class="frontLayBody">
		<frontBread :tail="lesson.coursetitle || '课时学习'" back />
		<el-card shadow="never" class="pagecontent pagecard-white" v-loading="loading">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">{{ lesson.coursetitle || '课时学习' }}</span>
					<div class="headerTools">
						<el-tag v-if="lesson.required" size="small" type="danger" effect="plain">必修</el-tag>
						<el-tag v-else size="small" effect="plain">选修</el-tag>
						<el-tag v-if="lesson.completed" size="small" type="success">已完成</el-tag>
					</div>
				</div>
			</template>

			<!-- 取课件失败时明确报原因（如阶段未解锁 / 阶段进度不存在），
			     不要落到下面的「还没有配置学习内容」空态，避免误判成数据没配 -->
			<el-result v-if="loadError" icon="warning" :title="loadError" sub-title="请返回阶段页确认报名与解锁状态，或联系管理员">
				<template #extra>
					<el-button type="primary" @click="backToStage">返回阶段</el-button>
				</template>
			</el-result>
			<div class="lessonLayout" v-else>
				<div class="lessonMain">
					<!-- 视频课时：与课程中心同一套 video.js 播放器，进度自动上报，播放结束自动完成 -->
					<template v-if="module === 'video'">
						<div class="videoBox" v-if="lesson.coursepath">
							<CoachPlayer
								ref="playerRef"
								:settings="playerSettings"
								:progress="playerProgress"
								:action="playerAction"
							/>
						</div>
						<el-empty v-else description="该课时还没有配置视频课件"></el-empty>
						<div class="videoTip">
							<span>学习进度会自动保存，播放结束后自动标记完成。</span>
							<el-button v-if="lesson.completed" size="small" @click="resetStart">从头复习</el-button>
						</div>
					</template>

					<!-- 脚本课件：复用课程中心的播放器 -->
					<template v-else-if="module === 'yaml'">
						<ScriptCoursePlayer
							:courseid="courseId"
							context="coach"
							:stageid="stageId"
							mode="study"
							@complete="onScriptComplete"
							@error="onScriptError"
						></ScriptCoursePlayer>
					</template>

					<!-- PDF 课件：与课程中心同一套 pdfjs 预览组件 -->
					<template v-else-if="module === 'pdf'">
						<div class="pdfBox">
							<PdfViewer :src="lesson.coursepath" />
						</div>
					</template>

					<!-- 图文 / 文档：读完手动完成 -->
					<template v-else>
						<div class="docBox">
							<div v-if="lesson.coursedescribeHtml" class="docHtml" v-html="lesson.coursedescribeHtml"></div>
							<div v-else-if="lesson.coursetext" class="docHtml" v-html="lesson.coursetext"></div>
							<el-empty v-else description="该课时还没有配置学习内容"></el-empty>
						</div>
					</template>

					<!-- PDF / 图文 / 文档可手动标记完成；视频与脚本按播放结束、末步自动完成 -->
					<div class="docActions" v-if="module !== 'video' && module !== 'yaml'">
						<el-button v-if="!lesson.completed" type="primary" :loading="completing" @click="completeMaterial">
							我已学完，标记完成
						</el-button>
						<el-tag v-else type="success" size="large">本课时已完成</el-tag>
					</div>

					<div class="lessonNav">
						<el-button :disabled="!prevLesson" @click="openLesson(prevLesson)">
							<el-icon><ArrowLeft /></el-icon>
							<span class="navText">{{ prevTip }}</span>
						</el-button>
						<el-button :disabled="!nextLesson" @click="openLesson(nextLesson)">
							<span class="navText">{{ nextTip }}</span>
							<el-icon><ArrowRight /></el-icon>
						</el-button>
					</div>

					<div class="stageFooter" v-if="stageInfo.statusText">
						<span>本阶段状态：{{ stageInfo.statusText }}</span>
						<span v-if="stageInfo.lessonTotal">必修完成 {{ stageInfo.lessonCompleted }}/{{ stageInfo.lessonTotal }}</span>
						<el-button link type="primary" @click="backToStage">返回阶段</el-button>
					</div>
				</div>

				<aside class="lessonSide" v-if="lessons.length">
					<div class="sideTitle">
						本阶段课件
						<span class="sideCount">{{ lessonIndex + 1 }}/{{ lessons.length }}</span>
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
				</aside>
			</div>
		</el-card>
	</main>
</template>
<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage } from 'element-plus';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { makeAsyncCourseware } from '@/views/components/share/AsyncCourseware.js';

// 课件区大体积组件按模块异步加载：video.js（约 682KB）、pdfjs（约 338KB）、脚本播放器
const CoachPlayer = makeAsyncCourseware(() => import('@/views/components/desktop/Player.vue'));
const PdfViewer = makeAsyncCourseware(() => import('@/views/components/share/PdfViewer.vue'));
const ScriptCoursePlayer = makeAsyncCourseware(() => import('@/views/components/share/ScriptCoursePlayer.vue'));

const route = useRoute();
const router = useRouter();
const stageId = ref(Number(route.params.stageId || 0));
const courseId = ref(Number(route.params.courseId || 0));

const loading = ref(false);
const completing = ref(false);
const lesson = ref({});
const stageInfo = ref({});
const lessons = ref([]);
// 取课件失败的原因（阶段未解锁 / 阶段进度不存在 / 请先报名等），直接透给用户看
const loadError = ref('');

// 播放器三件套：settings 只能在 load() 里整体赋值一次。
// Player.vue 对 settings 是 deep watch，对象一变就重建播放器，模板里禁止写内联对象字面量。
const playerRef = ref(null);
const playerSettings = ref({});
const playerProgress = ref({ progressControl: true, currentTime: 0 });

const module = computed(() => String(lesson.value.coursetype || '').toLowerCase());

const lessonIndex = computed(() => lessons.value.findIndex((item) => item.courseid === courseId.value));

const prevLesson = computed(() => (lessonIndex.value > 0 ? lessons.value[lessonIndex.value - 1] : null));

const nextLesson = computed(() => {
	const index = lessonIndex.value;
	if (index < 0 || index >= lessons.value.length - 1) return null;
	return lessons.value[index + 1];
});

const prevTip = computed(() => (prevLesson.value ? `上一节：${prevLesson.value.title}` : '已是第一节'));
const nextTip = computed(() => (nextLesson.value ? `下一节：${nextLesson.value.title}` : '已是最后一节'));

const moduleName = function (value) {
	return (
		{
			video: '视频',
			pdf: 'PDF 文档',
			yaml: '脚本课件',
			md: '图文',
			text: '文档'
		}[value] || value || '课件'
	);
};

const load = async function () {
	loading.value = true;
	loadError.value = '';
	try {
		lesson.value = await coachApi.getLessonItem(stageId.value, courseId.value);
		const stage = await coachApi.getStage(stageId.value);
		stageInfo.value = stage.stage || {};
		lessons.value = stage.lessons || [];
		if (module.value === 'video' && lesson.value.coursepath) {
			// 先给续播位置再给 settings：播放器 init 时会按 progress.currentTime 跳转
			playerProgress.value = { progressControl: true, currentTime: Number(lesson.value.logprogress) || 0 };
			playerSettings.value = { source: lesson.value.coursepath, width: 760, height: 480, autoplay: true };
		}
	} catch (e) {
		// 服务端错误文案（如「当前阶段尚未解锁」）比通用提示更有用，原文透出
		lesson.value = {};
		loadError.value = e?.message || '课时加载失败';
	} finally {
		loading.value = false;
	}
};

const openLesson = function (item) {
	if (!item || item.courseid === courseId.value) return;
	router.push(`/desktop/home/coach/lesson/${stageId.value}/${item.courseid}`);
};

// 播放器每隔 20 秒（time % 20 === 0）回调一次，与服务端进度接口对齐
function saveVideoProgress(time) {
	if (module.value !== 'video' || lesson.value.completed) return;
	const seconds = Math.floor(Number(time) || 0);
	if (seconds <= 0) return;
	coachApi.saveLessonProgress({ stageId: stageId.value, courseId: courseId.value, seconds }).catch(() => {});
}

async function onVideoEnded() {
	if (lesson.value.completed) return;
	try {
		const data = await coachApi.finishLessonVideo(stageId.value, courseId.value);
		lesson.value.completed = true;
		stageInfo.value = { ...stageInfo.value, ...data };
		const current = lessons.value.find((item) => item.courseid === courseId.value);
		if (current) current.completed = true;
		ElMessage.success('本课时已完成');
	} catch (e) {
		if (!e?.silent) ElMessage.error('课时完成状态保存失败');
	}
}

const playerAction = {
	record: function (time) {
		saveVideoProgress(time);
	},
	finish: function () {
		onVideoEnded();
	}
};

const completeMaterial = async function () {
	completing.value = true;
	try {
		const data = await coachApi.completeLesson(stageId.value, courseId.value);
		lesson.value.completed = true;
		stageInfo.value = { ...stageInfo.value, ...data };
		const current = lessons.value.find((item) => item.courseid === courseId.value);
		if (current) current.completed = true;
		ElMessage.success('本课时已完成');
	} catch (e) {
		if (!e?.silent) ElMessage.error('标记完成失败');
	} finally {
		completing.value = false;
	}
};

const onScriptComplete = async function () {
	if (lesson.value.completed) return;
	try {
		const data = await coachApi.completeLesson(stageId.value, courseId.value);
		lesson.value.completed = true;
		stageInfo.value = { ...stageInfo.value, ...data };
		const current = lessons.value.find((item) => item.courseid === courseId.value);
		if (current) current.completed = true;
		ElMessage.success('脚本课件已完成，课时记为完成');
	} catch (e) {
		if (!e?.silent) ElMessage.warning('脚本已到末步，但课时完成状态保存失败');
	}
};

const onScriptError = function () {
	ElMessage.error('脚本课件加载失败');
};

const resetStart = function () {
	// 异步组件加载完成后才会有实例方法，未就绪时静默忽略
	playerRef.value?.seekTo?.(0);
	playerRef.value?.play?.();
};

const backToStage = function () {
	router.push('/desktop/home/coach/stage/' + stageId.value);
};

watch(
	() => route.params.courseId,
	(value) => {
		const next = Number(value || 0);
		if (!next || next === courseId.value) return;
		courseId.value = next;
		load();
	}
);

onMounted(load);
</script>
<style scoped>
.lessonLayout {
	display: flex;
	gap: 18px;
	align-items: flex-start;
}
.lessonMain {
	flex: 1;
	min-width: 0;
}
.videoBox {
	width: 100%;
	max-width: 760px;
	margin: 0 auto;
	background: #000;
	border-radius: 10px;
	overflow: hidden;
}
.pdfBox {
	border: 1px solid #ebeef5;
	border-radius: 10px;
	overflow: hidden;
}
.videoTip {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-top: 12px;
	font-size: 13px;
	color: #909399;
}
.docBox {
	min-height: 200px;
}
.docHtml {
	font-size: 14px;
	line-height: 1.8;
	color: #303133;
}
.docHtml :deep(img) {
	max-width: 100%;
}
.docActions {
	display: flex;
	justify-content: center;
	margin-top: 20px;
}
.lessonNav {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	margin-top: 18px;
}
.navText {
	max-width: 260px;
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.lessonSide {
	width: 240px;
	flex: 0 0 240px;
	border: 1px solid #ebeef5;
	border-radius: 10px;
	padding: 12px;
	background: #fbfcfc;
}
.sideTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	font-size: 13px;
	font-weight: 600;
	color: #303133;
	padding-bottom: 10px;
	border-bottom: 1px solid #f0f2f5;
}
.sideCount {
	font-weight: 400;
	color: #909399;
}
.sideList {
	margin-top: 8px;
	display: flex;
	flex-direction: column;
	gap: 4px;
	max-height: 520px;
	overflow-y: auto;
}
.sideItem {
	display: flex;
	gap: 8px;
	padding: 8px;
	border-radius: 8px;
	cursor: pointer;
	transition: background 0.2s;
}
.sideItem:hover {
	background: #f2f6f6;
}
.sideItem.active {
	background: rgba(2, 117, 110, 0.08);
}
.sideIndex {
	width: 20px;
	height: 20px;
	flex: 0 0 20px;
	border-radius: 50%;
	background: #eef1f1;
	color: #909399;
	font-size: 12px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
}
.sideItem.active .sideIndex {
	background: #02756e;
	color: #fff;
}
.sideItem.done .sideIndex {
	background: #e7f6ec;
	color: #67c23a;
}
.sideMain {
	flex: 1;
	min-width: 0;
}
.sideName {
	font-size: 13px;
	color: #303133;
	line-height: 1.4;
	overflow: hidden;
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}
.sideItem.active .sideName {
	color: #02756e;
	font-weight: 600;
}
.sideMeta {
	display: flex;
	gap: 8px;
	margin-top: 2px;
	font-size: 12px;
	color: #909399;
}
.reqTag {
	color: #f56c6c;
}
.doneTag {
	color: #67c23a;
}
.stageFooter {
	display: flex;
	align-items: center;
	gap: 16px;
	margin-top: 20px;
	padding-top: 14px;
	border-top: 1px solid #f0f2f5;
	font-size: 13px;
	color: #909399;
}
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}
.headerTools {
	display: flex;
	align-items: center;
	gap: 8px;
}
</style>
