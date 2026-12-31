<template>
	<main class="frontLayBody">
		<frontBread tail="模拟考试" back />
		<div class="pagecontent">
			<el-card shadow="never" class="blockCard">
				<template #header>
					<span class="cardTitle">{{ basic.basic }}</span>
				</template>
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="模拟考试" name="1">
					<div class="noticeBox">
						<p class="noticeTitle">考试须知：</p>
						<p>1、点击考试名称按钮进入答题界面，考试开始计时。</p>
						<p>2、在随机考试过程中，您可以通过顶部的考试时间来掌握自己的做题时间。</p>
						<p>3、提交试卷后，可以通过“查看答案和解析”功能进行总结学习。</p>
						<p>4、系统自动记录模拟考试的考试记录，学员考试结束后可以进入“答题记录”功能进行查看。</p>
					</div>

					<template v-if="papers && papers.length > 0">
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
						<el-card v-else shadow="never" class="innerCard">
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
									<el-button type="primary" @click="goExamPaper(paper.examid)" :disabled="disabled">开始考试</el-button>
								</div>
							</div>
						</el-card>
					</template>
					<el-empty v-else description="暂无模拟考试"></el-empty>
				</el-tab-pane>
			</el-tabs>
			<div class="pagerBox" v-if="page.total > page.limit">
				<el-pagination
					background
					layout="total, prev, pager, next, jumper"
					:total="page.total"
					:current-page="page.current"
					:page-size="page.limit"
					@current-change="changePage"
				></el-pagination>
			</div>
		</el-card>
		</div>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElLoading, ElMessage } from 'element-plus';
import { describeError } from '@/framework/http';

export default {
	components: { frontBread },
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	mixins: [baseMixin],
	data() {
		return {
			tabCurrent: '1',
			page: { current: 1, limit: 10, total: 0 },
			papers: [],
			examSession: null,
			disabled: false,
			basic: {}
		};
	},
	async mounted() {
		this.basic = this.authStore.basic;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamPaper();
				this.papers = data.papers || [];
				this.examSession = data.session;
				this.page.total = this.papers.length;
			}, null, null);
		},
		goExamPaper: async function (paperId) {
			const loading = ElLoading.service({ text: '正在加载试卷…' });
			try {
				const res = await examApi.drawExamPaper({ paperId });
				this.$router.push('/desktop/home/exam/paper/' + res.sessionid);
			} catch (e) {
				if (!e?.silent) ElMessage.error(describeError(e, '加载试卷失败'));
			} finally {
				loading.close();
			}
		},
		changePage: function (current) {
			this.page.current = current;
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
.pagerBox {
	display: flex;
	justify-content: flex-end;
	padding: 14px 0 2px;
}
</style>