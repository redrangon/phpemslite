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
		<frontBread :tail="currentCategory?.catname || '所有分类'" back />
		<el-card shadow="never" class="pagecontent category-page pagecard-white">
			<template #header>
				<span class="cardTitle">{{ currentCategory?.catname ?? '所有分类' }}</span>
			</template>

			<!-- 文字列表 -->
			<div class="news-text-list">
				<template v-if="contents.length > 0">
					<div v-for="content in contents" :key="content.contentid" class="news-text-item" @click="viewContentDetail(content)">
						<span class="news-text-title">{{ content.contenttitle }}</span>
						<span class="news-text-meta">{{ content.contentinputtime }}</span>
					</div>
				</template>
				<el-empty v-else description="暂无相关资讯"></el-empty>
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
import contentApi from '@/framework/api/content.js';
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
			contents: [],
			page: {
				current: 1,
				total: 0,
				limit: 10
			}
		};
	},
	methods: {
		async getCategories() {
			this.categories = await contentApi.getCategoryList(this.categoryId);
		},
		async getCategory() {
			this.currentCategory = await contentApi.getCategory(this.categoryId);
		},
		async getData() {
			await this.execute(async () => {
				const data = await contentApi.getContentList({
					catId: this.categoryId,
					page: this.page.current,
					limit: this.page.limit
				});
				this.contents = data.data || [];
				this.page.current = Number(data.page) || 1;
				this.page.limit = Number(data.limit) || 10;
				this.page.total = Number(data.total) || 0;
			}, null, null);
		},
		async onCategoryChange(catId) {
			this.selectedKey = catId;
			await this.execute(async () => {
				const data = await contentApi.getCategoryList(this.selectedKey);
				if (data && data.length > 0) {
					this.$router.push(`/desktop/home/content/category/${this.selectedKey}`);
				} else {
					this.categoryId = this.selectedKey;
					await this.getData();
				}
			}, null, null);
		},
		pageChange() {
			this.getData();
		},
		viewContentDetail(content) {
			this.$router.push(`/desktop/home/content/content/${content.contentid}`);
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

.pagination-wrapper {
	justify-content: center;
}
</style>