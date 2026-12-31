<template>
	<main class="frontLayBody">
		<frontBread tail="习题收藏" back />
		<el-card shadow="never" class="pagecontent pagecard-white">
			<el-tabs v-model="tabCurrent">
			<el-tab-pane name="1">
				<template #label><span class="tabtitle">习题收藏</span></template>

				<div class="favorpage" v-if="favorQuestions.length > 0">
					<div v-for="(item, qid) in favorQuestions" :key="qid" class="qItem">
						<div class="qTitle">
							<span>第{{ page.current }}题 【{{ questionTypes[item.questiontype]?.questype }}】</span>
							<el-button type="primary" size="small" @click="unFavor(item.questionid)">
								<el-icon style="margin-right:4px;"><Star /></el-icon>
								取消收藏
							</el-button>
						</div>

						<question
							v-model:userAnswer="item.questionanswer"
							:childIndex="0"
							:disabled="true"
							:index="page.current - 1"
							:question="item"
							:questionType="questionTypes[item.questiontype]"
						></question>

						<div class="quoteLabel">正确答案</div>
						<div class="question" v-html="item.questionanswer"></div>

						<div class="quoteLabel" v-if="item.questiondescribe">试题解析</div>
						<div class="question" v-if="item.questiondescribe" v-html="item.questiondescribe"></div>
					</div>
				</div>
				<el-empty v-else description="暂无收藏的试题"></el-empty>

				<div class="tablefooter" v-if="page.total > page.limit">
					<el-pagination
						v-model:current-page="page.current"
						:page-size="page.limit"
						:total="page.total"
						layout="total, prev, pager, next"
						background
						prev-text="上一题"
						next-text="下一题"
						@current-change="changePage"
					></el-pagination>
				</div>
			</el-tab-pane>
		</el-tabs>
		</el-card>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import arrowNav from '@/framework/mixins/arrowNav.js';
import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import question from '@/views/components/desktop/Question.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin, arrowNav],
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	data() {
		return {
			tabCurrent: '1',
			page: { current: 1, limit: 1, total: 1 },
			favorQuestions: [],
			questionTypes: {}
		};
	},
	components: { question, frontBread },
	async mounted() {
		if (this.basic && this.basic.basicexam && this.basic.basicexam.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
			return;
		}
		this.questionTypes = await examApi.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getFavorQuestionList({
					page: this.page.current,
					limit: this.page.limit
				});
				this.favorQuestions = data.data || [];
				this.page.current = Number(data.page) || 1;
				this.page.total = Number(data.total) || 0;
				this.page.limit = Number(data.limit) || 1;
			}, null, null);
		},
		unFavor: function (questionId) {
			this.confirmDelete(async () => {
				await examApi.unFavorQuestion(questionId);
			}, this.getData);
		},
		changePage: function () {
			this.getData();
		},
		// 左右方向键：← 上一题，→ 下一题（见 framework/mixins/arrowNav.js）
		arrowPrev: function () {
			if (this.page.current <= 1) return;
			this.page.current -= 1;
			this.getData();
		},
		arrowNext: function () {
			if (this.page.current >= this.page.total) return;
			this.page.current += 1;
			this.getData();
		}
	}
};
</script>
<style scoped>
.favorpage {
	font-size: 16px;
}

.qItem {
	padding-bottom: 16px;
}

.qTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
	font-size: 16px;
	line-height: 2.25;
	background: #f5f5f5;
	border-radius: 5px;
	padding: 10px 15px;
	margin-bottom: 12px;
}

.question {
	font-size: 16px;
	line-height: 2;
	padding: 8px 5px;
	border: 1px solid #f0f0f0;
	border-radius: 4px;
	margin-bottom: 12px;
	word-break: break-word;
}

.quoteLabel {
	font-size: 14px;
	color: #909399;
	line-height: 2.2;
	padding-left: 8px;
	border-left: 3px solid var(--el-color-primary-light-5);
	margin: 6px 0;
}

.tablefooter {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}
</style>