<template>
	<main class="frontLayBody">
		<frontBread :tail="stage.name || '阶段学习'" back />
		<el-card shadow="never" class="pagecontent pagecard-white" v-loading="loading">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">{{ stage.name }}</span>
					<div class="headerTools">
						<el-tag :type="statusType(stage.status)" size="small">{{ stage.statusText }}</el-tag>
					</div>
				</div>
			</template>

			<div class="stagePanel">
				<div class="stageGoal" v-if="stage.goal">{{ stage.goal }}</div>
				<div class="statRow">
					<div class="statBox">
						<div class="statValue">{{ stage.lessonCompleted }}/{{ stage.lessonTotal }}</div>
						<div class="statLabel">必修课时</div>
					</div>
					<div class="statBox">
						<div class="statValue">{{ stage.passCount }}/{{ stage.requiredPass }}</div>
						<div class="statLabel">通过次数</div>
					</div>
					<div class="statBox">
						<div class="statValue">{{ stage.attemptCount }}{{ stage.maxAttempts ? ' / ' + stage.maxAttempts : '' }}</div>
						<div class="statLabel">考试次数</div>
					</div>
					<div class="statBox">
						<div class="statValue">{{ stage.deadlineText || '—' }}</div>
						<div class="statLabel">阶段截止</div>
					</div>
				</div>
				<el-alert
					v-if="stage.hasExam"
					:title="examAlert"
					:type="canExam ? 'success' : 'warning'"
					:closable="false"
					show-icon
				></el-alert>
			</div>

			<div class="sectionTitle">课时学习</div>
			<div class="lessonList" v-if="lessons.length > 0">
				<div
					v-for="lesson in lessons"
					:key="lesson.id"
					class="lessonRow"
					@click="openLesson(lesson)"
				>
					<el-icon :class="['lessonIcon', { done: lesson.completed }]">
						<CircleCheck v-if="lesson.completed" />
						<VideoPlay v-else-if="lesson.module === 'video'" />
						<Document v-else />
					</el-icon>
					<div class="lessonMain">
						<div class="lessonNameRow">
							<span class="lessonName">{{ lesson.title }}</span>
							<el-tag v-if="lesson.required" size="small" type="danger" effect="plain">必修</el-tag>
							<el-tag v-else size="small" effect="plain">选修</el-tag>
						</div>
						<div class="lessonMeta">
							<span>{{ moduleName(lesson.module) }}</span>
							<span v-if="lesson.subject">{{ lesson.subject }}</span>
							<span v-if="lesson.duration">建议 {{ lesson.duration }} 分钟</span>
							<span v-if="lesson.completed">已完成</span>
							<span v-else-if="lesson.progress > 0">已学 {{ lesson.progress }} 秒</span>
						</div>
					</div>
					<span class="lessonAction">{{ lesson.completed ? '复习' : '去学习' }}</span>
				</div>
			</div>
			<el-empty v-else description="该阶段还没有编排课时"></el-empty>

			<div class="sectionTitle">
				阶段考试
				<el-button
					v-if="stage.status !== 'passed'"
					type="primary"
					size="small"
					class="examBtn"
					:disabled="!canExam"
					:loading="starting"
					@click="startExam"
				>
					开始考试
				</el-button>
			</div>
			<div class="recordList" v-if="examRecords.length > 0">
				<div v-for="record in examRecords" :key="record.id" class="recordRow">
					<span class="recordExam">{{ record.exam }}</span>
					<span class="recordTime">{{ record.startText }}</span>
					<span class="recordScore">{{ record.sessionId ? '—' : record.score }}</span>
					<span :class="['recordStatus', record.statusClass]">{{ record.statusName }}</span>
					<el-button
						link
						type="primary"
						size="small"
						@click="record.sessionId ? continueExam(record.sessionId) : openResult(record.id)"
					>
						{{ record.actionText }}
					</el-button>
				</div>
			</div>
			<el-empty v-else description="还没有考试记录"></el-empty>
		</el-card>
	</main>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

const route = useRoute();
const router = useRouter();
const stageId = Number(route.params.stageId || 0);
const loading = ref(false);
const starting = ref(false);
const stage = ref({});
const lessons = ref([]);
const examRecords = ref([]);
const canExam = ref(false);
const examMessage = ref('');

const statusType = function (status) {
	return (
		{
			passed: 'success',
			exam_ready: 'warning',
			overdue: 'danger',
			locked: 'info'
		}[status] || 'primary'
	);
};

const moduleName = function (module) {
	return (
		{
			video: '视频',
			pdf: 'PDF 文档',
			yaml: '脚本课件',
			md: '图文',
			text: '文档'
		}[module] || module || '课件'
	);
};

const examAlert = computed(() => {
	if (canExam.value) return '本阶段已可参加考试，通过后解锁下一阶段';
	if (examMessage.value) return examMessage.value;
	return stage.value.hasExam ? '请先完成本阶段必修课时' : '本阶段尚未配置考试';
});

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getStage(stageId);
		stage.value = data.stage || {};
		lessons.value = data.lessons || [];
		examRecords.value = data.examRecords || [];
		canExam.value = !!data.canExam;
		examMessage.value = data.examMessage || '';
	} finally {
		loading.value = false;
	}
};

const openLesson = function (lesson) {
	router.push(`/desktop/home/coach/lesson/${stageId}/${lesson.courseid}`);
};

const startExam = async function () {
	try {
		await ElMessageBox.confirm(
			`本阶段考试限时 ${stage.value.duration} 分钟，及格 ${stage.value.passMark} 分，开始后计时不可暂停。确认开始？`,
			'开始考试',
			{ confirmButtonText: '开始', cancelButtonText: '取消', type: 'warning' }
		);
	} catch (e) {
		return;
	}
	starting.value = true;
	try {
		const data = await coachApi.startStageExam(stageId);
		router.push(`/desktop/home/coach/paper/${data.sessionId}`);
	} finally {
		starting.value = false;
	}
};

const continueExam = function (sessionId) {
	router.push(`/desktop/home/coach/paper/${sessionId}`);
};

const openResult = function (cehId) {
	router.push('/desktop/home/coach/result/' + cehId);
};

onMounted(async () => {
	await load();
	if (!stage.value.id) {
		ElMessage.error('阶段不存在');
		router.replace('/desktop/home/coach/mine');
	}
});
</script>
<style scoped>
.stagePanel {
	display: flex;
	flex-direction: column;
	gap: 12px;
	padding-bottom: 16px;
	border-bottom: 1px solid #f0f2f5;
}
.stageGoal {
	font-size: 14px;
	color: #606266;
	line-height: 1.6;
}
.statRow {
	display: grid;
	grid-template-columns: repeat(4, 1fr);
	gap: 12px;
}
.statBox {
	background: #f7fafa;
	border-radius: 8px;
	padding: 12px 14px;
}
.statValue {
	font-size: 18px;
	font-weight: 600;
	color: #1e9fff;
}
.statLabel {
	font-size: 12px;
	color: #909399;
	margin-top: 4px;
}
.sectionTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin: 20px 0 12px;
	font-size: 15px;
	font-weight: 600;
	color: #303133;
}
.lessonList,
.recordList {
	display: flex;
	flex-direction: column;
	gap: 10px;
}
.lessonRow {
	display: flex;
	align-items: center;
	gap: 14px;
	padding: 14px 16px;
	border: 1px solid #ebeef5;
	border-radius: 10px;
	cursor: pointer;
	transition: all 0.2s;
}
.lessonRow:hover {
	border-color: #c8d6d5;
	background: #f8fbfb;
}
.lessonIcon {
	font-size: 22px;
	color: #909399;
}
.lessonIcon.done {
	color: #67c23a;
}
.lessonMain {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
}
.lessonNameRow {
	display: flex;
	align-items: center;
	gap: 8px;
}
.lessonName {
	font-size: 14px;
	font-weight: 600;
	color: #303133;
}
.lessonMeta {
	display: flex;
	gap: 14px;
	font-size: 12px;
	color: #909399;
}
.lessonAction {
	font-size: 13px;
	color: #1e9fff;
}
.recordRow {
	display: grid;
	grid-template-columns: 2fr 1.4fr 80px 90px 90px;
	align-items: center;
	gap: 10px;
	padding: 12px 16px;
	border: 1px solid #ebeef5;
	border-radius: 8px;
	font-size: 13px;
	color: #606266;
}
.recordStatus {
	font-weight: 600;
}
.recordStatus.pass {
	color: #67c23a;
}
.recordStatus.fail {
	color: #f56c6c;
}
.recordStatus.pending {
	color: #e6a23c;
}
.recordStatus.void {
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
}</style>
