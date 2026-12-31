<template>
	<main class="frontLayBody">
		<frontBread :tail="currentCategory?.catname" back />
		<div class="pagecontent course-detail-page">
			<div class="detailRow" v-if="course.csid">
			<!-- 左侧：课程信息 -->
			<div class="detailMain">
				<el-card shadow="never" class="course-info-card">
					<div class="course-header">
						<h1 class="course-title">{{ course.cstitle }}</h1>
						<div class="course-meta">
							<span class="meta-item" v-if="course.cstime">
								<el-icon><Calendar /></el-icon>
								{{ course.cstime }}
							</span>
							<span class="meta-item" v-if="course.csnumber">
								<el-icon><Reading /></el-icon>
								{{ course.csnumber }} 人学习
							</span>
						</div>
					</div>
					<div class="course-describe" v-if="course.csdescribe">
						<div v-html="course.csdescribe" class="describe-content"></div>
					</div>
				</el-card>

				<el-card shadow="never" class="course-content-card" v-if="course.cscontent || course.csdetail">
					<template #header><span class="cardHead">课程详情</span></template>
					<div class="detail-content">
						<div v-html="course.cscontent || course.csdetail"></div>
					</div>
				</el-card>

				<el-card shadow="never" class="course-lessons-card" v-if="lessons && lessons.length > 0">
					<template #header><span class="cardHead">课件列表</span></template>
					<courseTree :hideProgress="true" v-model:data="lessons"></courseTree>
				</el-card>

				<el-card shadow="never" class="course-lessons-card" v-else-if="lessons && lessons.length === 0">
					<el-empty description="暂无课件"></el-empty>
				</el-card>
			</div>

			<!-- 右侧：操作区域 -->
			<div class="detailSide">
				<el-card shadow="never" class="course-action-card">
					<div class="course-status">
						<el-result
							v-if="!isPurchased"
							icon="warning"
							title="未开通课程"
							sub-title="购买后即可开始学习"
						></el-result>
						<el-result v-else icon="success" title="已开通课程" sub-title="开始您的学习之旅吧"></el-result>
					</div>

					<div class="action-buttons">
						<div v-if="!isPurchased" class="priceList">
							<div
								v-for="price in prices"
								:key="price.cpid"
								class="priceCard"
								:class="{ active: multiple === price.cpid }"
								@click="multiple = price.cpid"
							>
								<div class="priceDays">{{ price.cpdays }}天</div>
								<div class="priceAmount">仅需{{ price.cpamount }}积分</div>
							</div>
							<div v-if="prices.length === 0" class="priceEmpty">该课程暂未开放购买</div>
						</div>
						<el-button
							type="primary"
							class="w-full"
							size="large"
							:disabled="prices.length === 0"
							@click="handlePurchase"
							v-if="!isPurchased"
						>
							<el-icon style="margin-right:5px;"><ShoppingCart /></el-icon>
							立即购买
						</el-button>
						<el-button type="primary" class="w-full" size="large" @click="setCourse()" v-else>
							<el-icon style="margin-right:5px;"><VideoPlay /></el-icon>
							开始学习
						</el-button>
					</div>
				</el-card>
			</div>
		</div>

		<el-empty v-else description="课程不存在或已下架"></el-empty>

		<el-backtop></el-backtop>
		</div>
	</main>
</template>

<script>
import courseApi from '@/framework/api/course.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import courseTree from '@/views/components/desktop/CourseTree.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin],
	data() {
		return {
			currentCategory: {},
			course: {},
			lessons: [],
			isPurchased: false,
			csId: 0,
			multiple: 0,
			// 价格一律以后台配置（x2_course_price）为准，不内置任何默认档位：
			// 没有配置就显示「暂未开放购买」并禁用按钮，避免展示买不成的假价格
			prices: []
		};
	},
	components: {
		courseTree,
		frontBread
	},
	async mounted() {
		this.csId = this.$route.params.csId || this.$route.query.csId || 0;
		if (this.csId) {
			await this.getData();
		}
	},
	methods: {
		async getData() {
			await this.execute(async () => {
				this.course = await courseApi.getSubject(this.csId);
				await this.getCourseTree();
				this.isPurchased = this.course.isPurchased ?? false;
				const prices = await courseApi.getSubjectPrice(this.csId);
				this.prices = Array.isArray(prices) ? prices : [];
				this.multiple = this.prices.length > 0 ? this.prices[0].cpid : 0;
			}, null, '获取课程详情失败');
		},
		getCourseTree: async function () {
			const data = await courseApi.getSubjectCourses(this.csId);
			this.lessons = await courseApi.buildCourseTree(data);
		},
		handlePurchase() {
			if (!this.multiple) {
				this.$message?.warning?.('请先选择开通时长');
				return;
			}
			this.confirmOperate('确定要开通本课程吗？', async () => {
				await courseApi.buySubject(this.multiple);
				await this.getData();
			}, null, null);
		},
		setCourse() {
			this.execute(async () => {
				await courseApi.setCourseSession(this.csId);
				this.$router.push('/desktop/home/course/course');
			}, null, null);
		}
	}
};
</script>

<style scoped>
.course-detail-page {
	min-height: calc(100vh - 168px);
}

.detailRow {
	display: flex;
	gap: 20px;
	align-items: flex-start;
}

.detailMain {
	flex: 1;
	min-width: 0;
}

.detailSide {
	width: 300px;
	flex: 0 0 300px;
}

.course-info-card {
	margin-bottom: 20px;
	border-radius: 8px;
}

.course-header {
	margin-bottom: 16px;
}

.course-title {
	font-size: 20px;
	font-weight: 600;
	color: #333;
	margin: 0 0 12px;
	line-height: 2;
}

.course-meta {
	display: flex;
	align-items: center;
	gap: 20px;
	font-size: 14px;
	color: #999;
}

.meta-item {
	display: flex;
	align-items: center;
	gap: 5px;
}

.course-describe {
	margin-top: 16px;
}

.describe-content {
	font-size: var(--pe-fs-base);
	line-height: 1.8;
	color: #666;
	padding: 6px 0;
}

.course-content-card,
.course-lessons-card {
	margin-bottom: 20px;
	border-radius: 8px;
}

.cardHead {
	font-weight: 600;
	color: #303133;
}

.detail-content {
	font-size: var(--pe-fs-base);
	line-height: 1.8;
	color: #333;
	padding: 6px 0;
}

.detail-content :deep(img) {
	max-width: 100%;
	height: auto;
}

.detail-content :deep(p) {
	margin-bottom: 10px;
}

.course-action-card {
	border-radius: 8px;
	position: sticky;
	top: 20px;
}

.course-status {
	margin-bottom: 10px;
	text-align: center;
}

.priceList {
	display: flex;
	flex-direction: column;
	gap: 10px;
	margin-bottom: 14px;
}

.priceCard {
	border: 1px solid #dcdfe6;
	border-radius: 6px;
	padding: 10px 14px;
	cursor: pointer;
	transition: all 0.2s;
}

.priceCard:hover {
	border-color: var(--el-color-primary);
}

.priceCard.active {
	border-color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
}

.priceEmpty {
	padding: 12px 14px;
	border: 1px dashed #dcdfe6;
	border-radius: 6px;
	color: #909399;
	font-size: 13px;
	text-align: center;
}

.priceDays {
	font-size: 18px;
	font-weight: 600;
	color: #303133;
}

.priceAmount {
	font-size: 13px;
	color: #909399;
	margin-top: 4px;
}

@media (max-width: 900px) {
	.detailRow {
		flex-direction: column;
	}
	.detailSide {
		width: 100%;
		flex: none;
	}
}
</style>