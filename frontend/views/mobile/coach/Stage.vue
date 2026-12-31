<template>
	<div class="w-full coachStagePage">
		<van-nav-bar fixed placeholder left-arrow :title="stage.name || '阶段学习'" @click-left="$router.back()" />
		<div class="card-container m-cards">
			<div class="m-body">
				<div class="statCard m-card">
					<div class="statTop">
						<span class="stageGoal">{{ stage.goal }}</span>
						<span :class="['stageTag', stage.status]">{{ stage.statusText }}</span>
					</div>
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
							<div class="statValue">{{ stage.attemptCount }}{{ stage.maxAttempts ? '/' + stage.maxAttempts : '' }}</div>
							<div class="statLabel">考试次数</div>
						</div>
					</div>
					<div class="deadlineLine" v-if="stage.deadlineText">阶段截止：{{ stage.deadlineText }}</div>
				</div>

				<div class="m-group m-card">
					<div class="m-group-head">
						<span>课时学习</span>
						<span class="m-group-meta">{{ stage.lessonCompleted }}/{{ stage.lessonTotal }}</span>
					</div>
					<div class="lessonList">
						<div v-for="lesson in lessons" :key="lesson.id" class="lessonItem m-card pad" @click="openLesson(lesson)">
						<van-icon :name="lesson.completed ? 'checked' : 'play-circle-o'" :color="lesson.completed ? '#16b777' : '#969799'" size="20" />
						<div class="lessonMain">
							<div class="lessonNameRow">
								<span class="lessonName">{{ lesson.title }}</span>
								<span :class="['reqTag', lesson.required ? 'must' : 'opt']">{{ lesson.required ? '必修' : '选修' }}</span>
							</div>
							<div class="lessonMeta">
								<span>{{ moduleName(lesson.module) }}</span>
								<span v-if="lesson.duration">建议 {{ lesson.duration }} 分钟</span>
								<span v-if="lesson.completed">已完成</span>
								<span v-else-if="lesson.progress > 0">已学 {{ lesson.progress }} 秒</span>
							</div>
						</div>
						<van-icon name="arrow" color="#c8c9cc" />
					</div>
					<van-empty v-if="!lessons.length" description="该阶段还没有编排课时" />
					</div>

				</div>

				<div class="m-group m-card">
					<div class="m-group-head">
					<span>阶段考试</span>
					<van-button
						v-if="stage.status !== 'passed'"
						size="small"
						type="primary"
						:disabled="!canExam"
						:loading="starting"
						@click="startExam"
					>
						开始考试
					</van-button>
				</div>
				<div class="examTip" v-if="!canExam">{{ examMessage || '请先完成本阶段必修课时' }}</div>

				<div class="recordList">
					<div v-for="record in examRecords" :key="record.id" class="recordItem m-card pad" @click="openRecord(record)">
						<div class="recordTop">
							<span class="recordExam">{{ record.exam }}</span>
							<span :class="['recordStatus', record.statusClass]">{{ record.statusName }}</span>
						</div>
						<div class="recordMeta">
							<span>{{ record.startText }}</span>
							<span>得分 {{ record.id && record.sessionId ? '—' : record.score }}</span>
						</div>
						<span class="recordAction">{{ record.actionText }}</span>
					</div>
					<van-empty v-if="!examRecords.length" description="还没有考试记录" />
				</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';
import { showConfirmDialog } from 'vant';

export default {
	name: 'MobileCoachStage',
	data() {
		return {
			stage: {},
			lessons: [],
			examRecords: [],
			canExam: false,
			examMessage: '',
			starting: false
		};
	},
	async mounted() {
		await this.load();
	},
	methods: {
		async load() {
			const data = await coachApi.getStage(Number(this.$route.params.stageId || 0));
			this.stage = data.stage || {};
			this.lessons = data.lessons || [];
			this.examRecords = data.examRecords || [];
			this.canExam = !!data.canExam;
			this.examMessage = data.examMessage || '';
		},
		moduleName(module) {
			return (
				{
					video: '视频',
					yaml: '脚本课件',
					md: '图文'
				}[module] ||
				module ||
				'课件'
			);
		},
		openLesson(lesson) {
			this.$router.push(`/mobile/coach/lesson/${this.stage.id}/${lesson.courseid}`);
		},
		async startExam() {
			try {
				await showConfirmDialog({
					title: '开始考试',
					message: `限时 ${this.stage.duration} 分钟，及格 ${this.stage.passMark} 分，开始后计时不可暂停。确认开始？`
				});
			} catch (e) {
				return;
			}
			this.starting = true;
			try {
				const data = await coachApi.startStageExam(this.stage.id);
				this.$router.push('/mobile/coach/paper/' + data.sessionId);
			} finally {
				this.starting = false;
			}
		},
		openRecord(record) {
			if (record.sessionId) this.$router.push('/mobile/coach/paper/' + record.sessionId);
			else this.$router.push('/mobile/coach/result/' + record.id);
		}
	}
};
</script>

<style scoped>
.coachStagePage {
	padding-bottom: 20px;
	position: relative;
	z-index: 1;
}
/* 白块/圆角/内边距由 .m-card(.pad) 提供，这里只保留卡片内部布局 */
.statCard {
	padding: 14px;
}
.statTop {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	justify-content: space-between;
}
.stageGoal {
	flex: 1;
	min-width: 0;
	font-size: 14px;
	color: #646566;
	line-height: 1.5;
}
.stageTag {
	font-size: 12px;
	padding: 1px 8px;
	border-radius: 10px;
	background: #f2f3f5;
	color: #969799;
	flex: 0 0 auto;
}
.stageTag.learning,
.stageTag.exam_ready {
	background: rgba(2, 117, 110, 0.1);
	color: #667eea;
}
.stageTag.passed {
	background: rgba(103, 194, 58, 0.12);
	color: #16b777;
}
.stageTag.overdue {
	background: rgba(245, 108, 108, 0.12);
	color: #ee0a24;
}
.statRow {
	margin-top: 12px;
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 10px;
}
.statBox {
	background: #f7fafa;
	border-radius: 8px;
	padding: 10px;
	text-align: center;
}
.statValue {
	font-size: 16px;
	font-weight: 600;
	color: #667eea;
}
.statLabel {
	margin-top: 2px;
	font-size: 12px;
	color: #969799;
}
.deadlineLine {
	margin-top: 10px;
	font-size: 12px;
	color: #969799;
}
.lessonList {
	display: flex;
	flex-direction: column;
	gap: 0;
}
.lessonItem {
	display: flex;
	align-items: center;
	gap: 10px;
}
.lessonMain {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 4px;
}
.lessonNameRow {
	display: flex;
	align-items: center;
	gap: 6px;
}
 .lessonName {
	font-size: 16px;
	font-weight: 600;
	color: #323233;
	flex: 1;
	min-width: 0;
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.reqTag {
	font-size: 12px;
	padding: 1px 6px;
	border-radius: 8px;
	flex: 0 0 auto;
}
.reqTag.must {
	color: #ee0a24;
	background: rgba(245, 108, 108, 0.1);
}
.reqTag.opt {
	color: #969799;
	background: #f2f3f5;
}
.lessonMeta {
	display: flex;
	gap: 10px;
	font-size: 12px;
	color: #969799;
}
.examTip {
	padding: 0 14px 10px;
}
.recordList {
	display: flex;
	flex-direction: column;
	gap: 0;
}
.recordItem {
	position: relative;
}
.recordTop {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
}
.recordExam {
	font-size: 16px;
	font-weight: 600;
	color: #323233;
	flex: 1;
	min-width: 0;
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.recordStatus {
	font-size: 12px;
	font-weight: 600;
}
.recordStatus.pass {
	color: #16b777;
}
.recordStatus.fail {
	color: #ee0a24;
}
.recordStatus.pending {
	color: #ed6a0c;
}
.recordStatus.void {
	color: #969799;
}
.recordMeta {
	margin-top: 6px;
	display: flex;
	gap: 12px;
	font-size: 12px;
	color: #969799;
}
.recordAction {
	position: absolute;
	right: 14px;
	bottom: 12px;
	font-size: 12px;
	color: #667eea;
}
</style>
