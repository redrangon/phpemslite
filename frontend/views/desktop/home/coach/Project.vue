<template>
	<main class="frontLayBody">
		<frontBread :tail="project.name || '辅导项目'" back />
		<el-card shadow="never" class="pagecontent pagecard-white" v-loading="loading">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">{{ project.name }}</span>
					<div class="headerTools">
						<el-button v-if="!detail.enrolled" type="primary" size="small" @click="enroll">立即报名</el-button>
						<el-tag v-else :type="detail.completed ? 'success' : 'primary'" size="small">
							{{ detail.completed ? '已全部通过' : '学习中' }}
						</el-tag>
					</div>
				</div>
			</template>

			<div class="projHead">
				<div class="coverBox">
					<img v-if="project.cover" :src="project.cover" :alt="project.name" />
					<span v-else class="coverInitial">{{ (project.name || '').substr(0, 1) }}</span>
				</div>
				<div class="projMeta">
					<div class="projIntro">{{ project.intro || '暂无简介' }}</div>
					<div class="metaItem" v-if="project.goal"><b>学习目标：</b>{{ project.goal }}</div>
					<div class="metaItem" v-if="project.audience"><b>适合人群：</b>{{ project.audience }}</div>
					<div class="metaRow">
						<span>阶段进度 {{ detail.stagePassed || 0 }}/{{ detail.stageTotal || 0 }}</span>
						<span v-if="project.days">计划周期 {{ project.days }} 天</span>
						<span>考试记录 {{ detail.historyCount || 0 }} 次</span>
					</div>
					<el-progress :percentage="detail.stageProgress || 0" :stroke-width="10"></el-progress>
				</div>
			</div>

			<div class="stageTitle">阶段安排</div>
			<div class="stageList" v-if="detail.stages && detail.stages.length > 0">
				<div
					v-for="(stage, index) in detail.stages"
					:key="stage.id"
					:class="['stageRow', stage.status]"
					@click="openStage(stage)"
				>
					<div class="stageIndex">第 {{ index + 1 }} 阶段</div>
					<div class="stageMain">
						<div class="stageNameRow">
							<span class="stageName">{{ stage.name }}</span>
							<el-tag :type="statusType(stage.status)" size="small">{{ stage.statusText }}</el-tag>
						</div>
						<div class="stageGoal" v-if="stage.goal">{{ stage.goal }}</div>
						<div class="stageMeta">
							<span>课时 {{ stage.lessonCompleted }}/{{ stage.lessonTotal }}</span>
							<span>通过 {{ stage.passCount }}/{{ stage.requiredPass }}</span>
							<span v-if="stage.deadlineText">截止 {{ stage.deadlineText }}</span>
							<span v-if="stage.duration">考试 {{ stage.duration }} 分钟 / {{ stage.passMark }} 分及格</span>
						</div>
					</div>
					<div class="stageAction">
						<el-icon><ArrowRight /></el-icon>
					</div>
				</div>
			</div>
			<el-empty v-else description="该项目还没有配置阶段"></el-empty>
		</el-card>
	</main>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

const route = useRoute();
const router = useRouter();
const projectId = Number(route.params.projectId || 0);
const loading = ref(false);
const project = ref({});
const detail = ref({});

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

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getProjectDetail(projectId);
		detail.value = data;
		project.value = data.project || {};
	} finally {
		loading.value = false;
	}
};

const enroll = async function () {
	try {
		await ElMessageBox.confirm('报名后将按阶段开始学习并计时，是否确认报名？', '报名确认', {
			confirmButtonText: '确认报名',
			cancelButtonText: '取消',
			type: 'info'
		});
	} catch (e) {
		return;
	}
	await coachApi.enrollProject(projectId);
	ElMessage.success('报名成功，已解锁第一阶段');
	await load();
};

const openStage = function (stage) {
	if (!detail.value.enrolled) {
		ElMessage.warning('请先报名该项目');
		return;
	}
	router.push('/desktop/home/coach/stage/' + stage.id);
};

onMounted(load);
</script>
<style scoped>
.projHead {
	display: flex;
	gap: 20px;
	padding-bottom: 18px;
	border-bottom: 1px solid #f0f2f5;
}
.coverBox {
	width: 140px;
	height: 140px;
	flex: 0 0 140px;
	border-radius: 10px;
	overflow: hidden;
	background: linear-gradient(135deg, #1e9fff, #117bcb);
	display: flex;
	align-items: center;
	justify-content: center;
}
.coverBox img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}
.coverInitial {
	color: #fff;
	font-size: 48px;
	font-weight: 600;
}
.projMeta {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 8px;
}
.projIntro {
	font-size: 14px;
	color: #606266;
	line-height: 1.6;
}
.metaItem {
	font-size: 13px;
	color: #606266;
}
.metaRow {
	display: flex;
	gap: 16px;
	font-size: 12px;
	color: #909399;
}
.stageTitle {
	margin: 20px 0 12px;
	font-size: 15px;
	font-weight: 600;
	color: #303133;
}
.stageList {
	display: flex;
	flex-direction: column;
	gap: 10px;
}
.stageRow {
	display: flex;
	align-items: center;
	gap: 16px;
	padding: 14px 16px;
	border: 1px solid #ebeef5;
	border-radius: 10px;
	cursor: pointer;
	transition: all 0.2s;
}
.stageRow:hover {
	border-color: #c8d6d5;
	background: #f8fbfb;
}
.stageRow.locked {
	opacity: 0.65;
}
.stageIndex {
	font-size: 12px;
	color: #909399;
	width: 70px;
	flex: 0 0 70px;
}
.stageMain {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
}
.stageNameRow {
	display: flex;
	align-items: center;
	gap: 8px;
}
.stageName {
	font-size: 15px;
	font-weight: 600;
	color: #303133;
}
.stageGoal {
	font-size: 13px;
	color: #909399;
}
.stageMeta {
	display: flex;
	flex-wrap: wrap;
	gap: 14px;
	font-size: 12px;
	color: #909399;
}
.stageAction {
	color: #c0c4cc;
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