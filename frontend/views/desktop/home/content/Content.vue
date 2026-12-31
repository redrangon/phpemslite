<template>
	<main class="frontLayBody">
		<frontBread :tail="[{ title: category?.catname }]" back />
		<div class="pagecontent content-detail">
			<!-- 加载中 -->
		<el-card v-if="loading" shadow="never">
			<el-skeleton :rows="8" animated></el-skeleton>
		</el-card>

		<!-- 详情 -->
		<el-card v-else-if="content" shadow="never" class="content-card">
			<div class="content-header">
				<h1 class="content-title">{{ content.contenttitle }}</h1>
				<div class="content-meta">
					<span class="meta-item">
						<el-icon><User /></el-icon>
						{{ content.contentusername }}
					</span>
					<span class="meta-item">
						<el-icon><Clock /></el-icon>
						{{ content.contentinputtime }}
					</span>
					<span class="meta-item">
						<el-icon><Reading /></el-icon>
						{{ content.contentview }} 次阅读
					</span>
					<el-tag v-if="category?.catname" type="primary" size="small">{{ category.catname }}</el-tag>
				</div>
			</div>

			<div v-if="content.contentdescribe" class="content-summary">
				<el-icon style="color:#e6a23c;margin-right:6px;"><Notebook /></el-icon>
				{{ content.contentdescribe }}
			</div>

			<el-divider></el-divider>

			<div class="content-body" v-html="content.contenttext"></div>
		</el-card>

		<el-empty v-else description="内容不存在或已删除"></el-empty>
		</div>
	</main>
</template>

<script>
import baseMixin from '@/framework/mixins/baseMixin.js';
import contentApi from '@/framework/api/content.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin],
	components: { frontBread },
	data() {
		return {
			loading: true,
			category: {},
			contentId: 0,
			content: null
		};
	},
	async mounted() {
		this.contentId = this.$route.params.contentId;
		await this.getData();
	},
	methods: {
		async getData() {
			await this.execute(async () => {
				this.loading = true;
				const data = await contentApi.getContent(this.contentId);
				this.content = data;
				if (data?.contentcatid) {
					this.category = await contentApi.getCategory(data.contentcatid);
				}
			}, null, null);
			this.loading = false;
		}
	}
};
</script>

<style scoped>
.content-detail {
	margin-bottom: 20px;
}

.content-card {
	padding: 30px;
	border-radius: 10px;
}

.content-header {
	margin-bottom: 25px;
}

.content-title {
	font-size: 28px;
	font-weight: bold;
	color: #333;
	line-height: 1.4;
	margin: 0 0 15px;
	text-align: center;
}

.content-meta {
	display: flex;
	align-items: center;
	justify-content: center;
	gap: 20px;
	color: #999;
	font-size: 14px;
	flex-wrap: wrap;
}

.meta-item {
	display: flex;
	align-items: center;
	gap: 5px;
}

.content-summary {
	background: #fdf6ec;
	border-left: 4px solid #e6a23c;
	padding: 15px 20px;
	margin-bottom: 20px;
	color: #666;
	line-height: 1.8;
	font-size: var(--pe-fs-base);
}

.content-body {
	line-height: 2;
	font-size: 16px;
	color: #333;
	padding: 10px 0;
	word-break: break-word;
}

.content-body :deep(img) {
	max-width: 100%;
	height: auto;
}

.content-body :deep(h3) {
	font-size: 20px;
	font-weight: bold;
	margin: 25px 0 15px;
	padding-bottom: 10px;
	border-bottom: 2px solid var(--el-color-primary);
}

.content-body :deep(p) {
	margin-bottom: 15px;
	text-indent: 2em;
}

.content-body :deep(ul) {
	margin-left: 40px;
	margin-bottom: 15px;
}

.content-body :deep(li) {
	margin-bottom: 8px;
}

@media (max-width: 768px) {
	.content-title {
		font-size: 22px;
	}
	.content-meta {
		gap: 10px;
		font-size: 12px;
	}
	.content-body {
		font-size: var(--pe-fs-base);
	}
	.content-card {
		padding: 20px;
	}
}
</style>