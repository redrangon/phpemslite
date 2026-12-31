<template>
	<div class="w-full coachDetailPage">
		<van-nav-bar fixed placeholder left-arrow :title="project.name || '辅导项目'" @click-left="$router.back()" />

		<div class="card-container m-cards">
			<div class="m-body">
				<div class="headCard m-card pad">
					<div class="coverBox">
						<img v-if="project.cover" :src="project.cover" :alt="project.name" />
						<span v-else class="coverInitial">{{ (project.name || '').substr(0, 1) }}</span>
					</div>
					<div class="headMain">
						<div class="projIntro">{{ project.intro || '暂无简介' }}</div>
						<div class="metaLine">
							<span>阶段 {{ detail.stagePassed || 0 }}/{{ detail.stageTotal || 0 }}</span>
							<span v-if="project.days">{{ project.days }} 天</span>
						</div>
						<van-progress :percentage="detail.stageProgress || 0" :show-pivot="false" stroke-width="8" color="#667eea" />
					</div>
				</div>

				<div class="actionBar" v-if="!detail.enrolled">
					<van-button type="primary" block round :loading="enrolling" @click="enroll">立即报名</van-button>
				</div>

				<div class="m-group m-card">
					<div class="m-group-head">
						<span>阶段安排</span>
						<span class="m-group-meta">{{ stages.length }} 个阶段</span>
					</div>
					<div class="stageList">
					<div v-for="(stage, index) in stages" :key="stage.id" class="stageItem m-card pad" @click="openStage(stage)">
						<div class="stageTop">
							<span class="stageIndex">第 {{ index + 1 }} 阶段</span>
							<span :class="['stageTag', stage.status]">{{ stage.statusText }}</span>
						</div>
						<div class="stageName">{{ stage.name }}</div>
						<div class="stageGoal" v-if="stage.goal">{{ stage.goal }}</div>
						<div class="stageMeta">
							<span>课时 {{ stage.lessonCompleted }}/{{ stage.lessonTotal }}</span>
							<span>通过 {{ stage.passCount }}/{{ stage.requiredPass }}</span>
							<span v-if="stage.deadlineText">截止 {{ stage.deadlineText }}</span>
						</div>
					</div>
					<van-empty v-if="!stages.length" description="该项目还没有配置阶段" />
				</div>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';
import { showSuccessToast, showConfirmDialog, showToast } from 'vant';

export default {
	name: 'MobileCoachProject',
	data() {
		return {
			project: {},
			detail: {},
			stages: [],
			enrolling: false
		};
	},
	async mounted() {
		await this.load();
	},
	methods: {
		async load() {
			const data = await coachApi.getProjectDetail(Number(this.$route.params.projectId || 0));
			this.detail = data || {};
			this.project = data.project || {};
			this.stages = data.stages || [];
		},
		async enroll() {
			try {
				await showConfirmDialog({
					title: '报名确认',
					message: '报名后将按阶段开始学习并计时，是否确认报名？'
				});
			} catch (e) {
				return;
			}
			this.enrolling = true;
			try {
				await coachApi.enrollProject(this.project.id);
				showSuccessToast('报名成功，已解锁第一阶段');
				await this.load();
			} finally {
				this.enrolling = false;
			}
		},
		openStage(stage) {
			if (!this.detail.enrolled) {
				showToast('请先报名该项目');
				return;
			}
			this.$router.push('/mobile/coach/stage/' + stage.id);
		}
	}
};
</script>

<style scoped>
.coachDetailPage {
	padding-bottom: 20px;
	position: relative;
	z-index: 1;
}
/* 单纸面（.coach-sheet）：白底与分隔线归 .m-card，行内 padding 归 .m-card.pad，
   非卡片的分区标题/按钮条自己带内衬 */
.headCard {
	display: flex;
	gap: 12px;
}
.coverBox {
	width: 76px;
	height: 76px;
	flex: 0 0 76px;
	border-radius: 10px;
	overflow: hidden;
	background: linear-gradient(135deg, #667eea, #6663cd);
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
	font-size: 28px;
	font-weight: 600;
}
.headMain {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 8px;
}
.projIntro {
	font-size: 14px;
	color: #646566;
	line-height: 1.5;
}
.metaLine {
	display: flex;
	gap: 10px;
	font-size: 12px;
	color: #969799;
}
.actionBar {
	padding: 0;
}
.stageList {
	display: flex;
	flex-direction: column;
}
.stageTop {
	display: flex;
	align-items: center;
	justify-content: space-between;
}
.stageIndex {
	font-size: 12px;
	color: #969799;
}
.stageTag {
	font-size: 12px;
	padding: 1px 8px;
	border-radius: 10px;
	background: #f2f3f5;
	color: #969799;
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
.stageName {
	margin-top: 6px;
	font-size: 16px;
	font-weight: 600;
	color: #323233;
}
.stageGoal {
	margin-top: 4px;
	font-size: 14px;
	color: #969799;
}
.stageMeta {
	margin-top: 8px;
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	font-size: 12px;
	color: #969799;
}
</style>
