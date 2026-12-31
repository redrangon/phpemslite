<template>
	<aside class="mySide">
		<div class="myMenu">
			<el-menu :default-active="String(selectedKey)" @select="onCategoryChange" style="border-right:0;">
				<el-menu-item v-for="category in categories" :key="category.catid" :index="String(category.catid)">
					<el-icon v-if="category?.isRoot"><ArrowRight /></el-icon>
					<el-icon v-else-if="category?.isTop"><ArrowUp /></el-icon>
					<el-icon v-else><Document /></el-icon>
					<span>{{ category.catname }}</span>
				</el-menu-item>
			</el-menu>
		</div>
	</aside>

	<main class="frontLayBody">
		<frontBread :tail="currentCategory?.catname || '全部分类'" back />
		<el-card shadow="never" class="pagecontent category-page pagecard-white">
			<template #header>
				<span class="cardTitle">{{ currentCategory?.catname ?? '全部分类' }}</span>
			</template>

			<!-- 列表视图 -->
			<div v-if="viewMode === 'list'" class="news-list">
				<div v-if="courses.length > 0">
					<div v-for="(course, index) in courses" :key="course.csid" class="news-item" @click="viewCourseDetail(course)">
						<div class="news-index">{{ (page.current - 1) * page.limit + index + 1 }}</div>
						<div class="news-info">
							<h3 class="news-title">{{ course.cstitle }}</h3>
							<p class="news-summary">{{ course.csdescribe }}</p>
							<div class="news-meta">
								<span class="meta-item">
									<el-icon><Clock /></el-icon>
									{{ course.cstime }}
								</span>
								<span class="meta-item">
									<el-icon><Reading /></el-icon>
									{{ course.csdemo }} 阅读
								</span>
							</div>
						</div>
					</div>
				</div>
				<el-empty v-else description="暂无相关课程"></el-empty>
			</div>

			<!-- 网格视图 -->
			<div v-else class="news-grid">
				<div v-if="courses.length > 0" class="gridWrap">
					<div v-for="course in courses" :key="course.csid" class="grid-item" @click="viewCourseDetail(course)">
						<div class="grid-thumb">
							<img :src="course.csthumb" :alt="course.cstitle" @error="onImgErr" />
						</div>
						<h4 class="grid-title">{{ course.cstitle }}</h4>
						<div class="grid-meta">
							<el-icon><Clock /></el-icon>
							<span>{{ course.cstime }}</span>
						</div>
					</div>
				</div>
				<el-empty v-else description="暂无相关课程"></el-empty>
			</div>

			<div class="pagination-wrapper" v-if="page.total > 0">
				<el-pagination
					v-model:current-page="page.current"
					v-model:page-size="page.limit"
					:total="page.total"
					layout="prev, pager, next, total"
					background
					@current-change="pageChange"
				></el-pagination>
			</div>

			<el-backtop></el-backtop>
		</el-card>
	</main>
</template>

<script>
import courseApi from '@/framework/api/course.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin],
	components: { frontBread },
	data() {
		return {
			categoryId: 0,
			selectedKey: 0,
			currentCategory: {},
			categories: [],
			viewMode: 'grid',
			courses: [],
			page: {
				current: 1,
				total: 0,
				limit: 10
			}
		};
	},
	methods: {
		onImgErr(e) {
			e.target.style.visibility = 'hidden';
		},
		async getCategories() {
			this.categories = await courseApi.getCategoryList(this.categoryId);
		},
		async getCategory() {
			this.currentCategory = await courseApi.getCategory(this.categoryId);
		},
		async getData() {
			await this.execute(async () => {
				const data = await courseApi.getSubjectList({
					catId: this.categoryId,
					page: this.page.current,
					limit: this.page.limit
				});
				this.courses = data.data || [];
				this.page.current = Number(data.page) || 1;
				this.page.limit = Number(data.limit) || 10;
				this.page.total = Number(data.total) || 0;
			}, null, null);
		},
		async onCategoryChange(catId) {
			this.selectedKey = catId;
			await this.execute(async () => {
				const data = await courseApi.getCategoryList(this.selectedKey);
				if (data && data.length > 0) {
					this.$router.push(`/desktop/home/course/category/${this.selectedKey}`);
				} else {
					this.categoryId = this.selectedKey;
					await this.getData();
				}
			}, null, null);
		},
		pageChange() {
			this.getData();
		},
		viewCourseDetail(course) {
			this.$router.push({
				name: 'home.course.detail',
				params: { csId: course.csid }
			});
		}
	},
	watch: {
		'$route.params': {
			async handler() {
				this.categoryId = this.$route.params.categoryId;
				await this.getCategory();
				await this.getCategories();
				await this.getData();
			},
			deep: true,
			immediate: true
		}
	}
};
</script>
<style src="@/assets/css/desktop/category.css"></style>
<style scoped>
.cardTitle {
	font-size: var(--pe-fs-lg);
	font-weight: 500;
	color: var(--el-text-color-primary);
}

.news-grid {
	padding-top: 10px;
}

.gridWrap {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
	gap: 18px;
}

.grid-item {
	padding: 10px;
	border-radius: 8px;
	border: 1px solid #f0f0f0;
}

.pagination-wrapper {
	justify-content: center;
}
</style>