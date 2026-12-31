<template>
	<main class="frontLayBody">
		<frontBread tail="正式考试" back />
		<div class="pagecontent">
			<el-card shadow="never" class="blockCard">
				<template #header>
					<span class="cardTitle">{{ basic.basic }}</span>
				</template>
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="正式考试" name="1">
					<div class="noticeBox">
						<p class="noticeTitle">考试须知：</p>
						<p>1、点击考试名称按钮进入答题界面，考试开始计时。</p>
						<p>2、在随机考试过程中，您可以通过顶部的考试时间来掌握自己的做题时间。</p>
						<p>3、提交试卷后，可以通过“查看答案和解析”功能进行总结学习。</p>
						<p>4、系统自动记录模拟考试的考试记录，学员考试结束后可以进入“答题记录”功能进行查看。</p>
					</div>

					<template v-if="inTime">
						<!-- 未完成的考试 -->
						<el-card v-if="examSession" shadow="never" class="innerCard">
							<div class="recoverBox">
								<div class="recoverInfo">
									<h3>{{ examSession.examsession }}</h3>
									<div class="recoverTip">您于 {{ examSession.examsessionstarttime }} 开启了一场未完成的考试！</div>
								</div>
								<div class="recoverAction">
									<el-button type="primary" @click="recoverExam()" :disabled="disabled">继续考试</el-button>
									<el-button type="danger" @click="dropExam()">放弃考试</el-button>
								</div>
							</div>
						</el-card>

						<!-- 试卷列表 -->
						<el-card v-else shadow="never" class="innerCard">
							<template v-if="basic.basicexam?.selectrule === 1">
								<div v-for="(paper, pid) in papers" :key="pid" class="paperRow">
									<el-divider v-if="pid > 0"></el-divider>
									<div class="paperInfo">
										<h2 class="paperTitle">{{ paper.exam }}</h2>
										<div class="paperMeta">
											<span>试卷总分：{{ paper.examtotalscore }}分</span>
											<span>及格分：{{ paper.exampassmark }}分</span>
											<span>考试时间：{{ paper.examtotaltime }}分钟</span>
										</div>
									</div>
									<div class="paperAction">
										<el-button type="primary" @click="goExamPaper(paper.examid)" :disabled="disabled" v-if="hasNumber">开始考试</el-button>
										<el-button :disabled="true" v-else>考试次数已用完</el-button>
									</div>
								</div>
								<el-empty v-if="!papers || papers.length === 0" description="暂无可用试卷"></el-empty>
							</template>
							<div v-else class="singleAction">
								<el-button type="primary" class="startBtn" @click="goExamPaper()" :disabled="disabled" v-if="hasNumber">开始考试</el-button>
								<el-button class="startBtn" :disabled="true" v-else>考试次数已用完</el-button>
							</div>
						</el-card>

						<el-dialog v-model="showFace" title="人脸识别" width="500px" :close-on-click-modal="false">
							<myCamera :faceverify="faceVerify" class="w-full"></myCamera>
						</el-dialog>
					</template>
					<el-alert v-else type="info" :closable="false" show-icon
						:title="`本考场开考时间 ${basic.basicexam?.opentime ?? '不限制'}，关闭时间 ${basic.basicexam?.closetime ?? '不限制'}，请准时参加考试。`">
					</el-alert>
				</el-tab-pane>
			</el-tabs>
		</el-card>
		</div>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { ref } from 'vue';
import myCamera from '@/views/components/desktop/Camera.vue';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElLoading } from 'element-plus';

export default {
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	mixins: [baseMixin],
	components: {
		myCamera,
		frontBread
	},
	data() {
		return {
			tabCurrent: '1',
			papers: [],
			basic: {},
			showFace: false,
			paperId: 0,
			examSession: null,
			inTime: false,
			disabled: false,
			hasNumber: true
		};
	},
	async mounted() {
		this.basic = await examApi.getExamBasic();
		if (!this.basic.basicexam || this.basic.basicexam.model !== 2) {
			this.$router.replace('/desktop/home/exam/exercise');
		} else {
			this.inTime = this.basic.intime === 1;
			await this.getData();
		}
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamPaper();
				this.papers = data.papers ?? [];
				this.examSession = data.session ?? null;
				this.hasNumber = data.hasnumber ?? true;
			}, null, null);
		},
		goExamPaper: async function (paperId) {
			this.paperId = paperId;
			if (this.basic.basicfacetime > 0) {
				this.showFace = true;
				return;
			}
			this.disabled = true;
			const loading = ElLoading.service({ text: '正在生成试卷…' });
			try {
				const res = await examApi.drawExamPaper({ paperId });
				this.$router.push('/desktop/home/exam/paper/' + res.sessionid);
			} catch (e) {
				this.disabled = false;
			} finally {
				loading.close();
			}
		},
		faceVerify: async function (face) {
			const res = await examApi.drawExamPaper({ paperId: this.paperId, face });
			this.showFace = false;
			this.$router.push('/desktop/home/exam/paper/' + res.sessionid);
		},
		recoverExam: async function () {
			this.disabled = true;
			const loading = ElLoading.service({ text: '正在恢复考试…' });
			try {
				await examApi.recoverExamSession(this.examSession.examsessionid);
				this.$router.push('/desktop/home/exam/paper/' + this.examSession.examsessionid);
			} catch (e) {
				this.disabled = false;
			} finally {
				loading.close();
			}
		},
		dropExam: function () {
			this.confirmDelete(async () => {
				await examApi.dropExamSession(this.examSession.examsessionid);
			}, this.getData);
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.cardTitle {
	font-size: var(--pe-fs-lg);
	font-weight: 500;
	color: var(--el-text-color-primary);
}
.innerCard {
	border-radius: 8px;
	background: #fbfbfb;
}
.noticeBox {
	padding: 14px 16px;
	font-size: var(--pe-fs-base);
	line-height: 2;
	margin-bottom: 16px;
	background: #f7f9fa;
	border-radius: 8px;
	border: 1px solid #eef1f2;
}
.noticeBox p {
	margin: 0;
}
.noticeTitle {
	font-weight: 600;
	color: #333;
}
.recoverBox {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 20px;
	flex-wrap: wrap;
}
.recoverInfo h3 {
	margin: 0 0 8px;
	font-size: 18px;
}
.recoverTip {
	color: #999;
}
.paperRow {
	display: flex;
	align-items: flex-start;
	justify-content: space-between;
	gap: 20px;
	padding: 6px 4px;
	flex-wrap: wrap;
}
.paperTitle {
	margin: 0 0 12px;
	font-size: 18px;
}
.paperMeta {
	display: flex;
	gap: 26px;
	color: #999;
	font-size: 14px;
	flex-wrap: wrap;
}
.paperAction {
	padding-top: 6px;
}
.singleAction {
	display: flex;
	justify-content: center;
	padding: 26px 0 10px;
}
.startBtn {
	width: 240px;
}
</style>