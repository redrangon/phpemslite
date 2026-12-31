<template>
	<div class="pagecontent">
		<h2 class="pageTitle">
			<el-icon @click="$router.go(-1)" style="cursor: pointer;"><ArrowLeft /></el-icon>
			<span>培训通知</span>
		</h2>
		<el-card v-if="content && content.contenttitle" shadow="never" class="blockCard">
			<h2 class="contentTitle">{{ content.contenttitle }}</h2>
			<p class="contentTime">{{ content.contentinputtime }}</p>
			<el-divider></el-divider>
			<div v-html="content.contenttext" class="contentBody"></div>
		</el-card>
		<el-card v-else shadow="never" class="blockCard">
			<el-empty description="内容不存在或已删除"></el-empty>
		</el-card>
	</div>
</template>
<script>
import contentApi from '@/framework/api/content.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	data() {
		return {
			contentid: '',
			content: null
		};
	},
	async created() {
		this.contentid = this.$route.params.contentid;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await contentApi.getContent(this.contentid);
				this.content = data || {};
			}, null, null);
		}
	}
};
</script>
<style scoped>
.blockCard {
	border-radius: 8px;
}
.pageTitle {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 18px;
	padding: 4px 0 14px;
	margin: 0;
}
.contentTitle {
	padding: 6px 0 4px;
	text-align: center;
	font-size: 22px;
}
.contentTime {
	text-align: center;
	color: #999999;
	margin: 0;
}
.contentBody {
	line-height: 2;
	font-size: 16px;
}
</style>