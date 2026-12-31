<template>
	<main class="frontLayBody">
		<frontBread tail="试题列表" back />
		<el-card shadow="never" class="pagecontent pagecard-white">
			<!-- 搜索区 -->
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<el-form-item label="类型">
				<el-select v-model="search.questionisparent" placeholder="不限" clearable class="w120">
					<el-option :value="1" label="普通题"></el-option>
					<el-option :value="2" label="题帽题"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item label="关键字">
				<el-input v-model="search.keyword" placeholder="题干关键字" class="w180" clearable></el-input>
			</el-form-item>
			<el-form-item label="题型">
				<el-select v-model="search.questiontype" placeholder="请选择" clearable class="w180">
					<el-option v-for="(questype, qid) in questionTypes" :key="qid" :value="questype.questid" :label="questype.questype"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item label="难度">
				<el-select v-model="search.questionlevel" placeholder="不限" clearable class="w100">
					<el-option v-for="(level, lid) in levels" :key="lid" :value="lid" :label="level"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item label="章节">
				<el-select v-model="search.sections" placeholder="请选择" multiple clearable collapse-tags class="w240" @change="changeSection">
					<el-option v-for="(section, seid) in sections" :key="seid" :value="section.sectionid" :label="section.section"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item label="知识点">
				<el-select v-model="search.points" placeholder="请选择" multiple clearable collapse-tags class="w320">
					<el-option v-for="(point, pid) in points" :key="pid" :value="point.pointid" :label="point.point"></el-option>
				</el-select>
			</el-form-item>
			<el-form-item>
				<el-button type="primary" @click="getData">
					<el-icon><Search /></el-icon>
					<span style="margin-left:4px;">搜索</span>
				</el-button>
			</el-form-item>
		</el-form>

		<el-table :data="dataSource" row-key="questionid" stripe style="width:100%;margin-top:6px;">
			<el-table-column label="类型" width="90">
				<template #default="{ row }">{{ row.questionisparent === 1 ? '题帽题' : '普通题' }}</template>
			</el-table-column>
			<el-table-column label="试题" min-width="360">
				<template #default="{ row }">
					<span class="qText">{{ safeStripHtml(row.question) || '纯图片题目' }}</span>
				</template>
			</el-table-column>
			<el-table-column label="题型" width="120">
				<template #default="{ row }">{{ questionTypes?.[row.questiontype]?.questype }}</template>
			</el-table-column>
			<el-table-column label="难度" width="80">
				<template #default="{ row }">{{ levels?.[row.questionlevel] }}</template>
			</el-table-column>
			<el-table-column label="操作" width="90" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showQuestion(row)">查看</el-button>
				</template>
			</el-table-column>
			<template #empty>
				<el-empty description="暂无试题"></el-empty>
			</template>
		</el-table>

		<div class="tablefooter" v-if="page.total > 0">
			<el-pagination
				v-model:current-page="page.current"
				v-model:page-size="page.limit"
				:total="page.total"
				layout="total, prev, pager, next"
				background
				@current-change="getData"
			></el-pagination>
		</div>

		<!-- 预览试题 -->
		<el-dialog v-model="showPage" title="预览试题" width="960px" destroy-on-close>
			<div class="previewBody">
				<template v-if="question.questionisparent === 1">
					<div v-html="question.question" class="rowsQuestion"></div>
					<template v-for="(children, key) in question.data" :key="key">
						<el-divider content-position="left">第{{ Number(key) + 1 }}题</el-divider>
						<myQuestion
							:question="children"
							:index="1"
							:questionType="questionTypes[children.questiontype]"
							:childIndex="1"
							:disabled="true"
							:userAnswer="children.questionanswer"
						></myQuestion>
					</template>
				</template>
				<template v-else>
					<myQuestion
						:question="question"
						:index="1"
						:questionType="questionTypes[question.questiontype]"
						:childIndex="0"
						:disabled="true"
						:userAnswer="question.questionanswer"
					></myQuestion>
				</template>
			</div>
			<template #footer>
				<el-button @click="showPage = false">关闭</el-button>
			</template>
		</el-dialog>
	</el-card>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import myQuestion from '@/views/components/desktop/Question.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	components: { myQuestion, frontBread },
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	mixins: [baseMixin],
	data() {
		return {
			basic: {},
			page: { current: 1, limit: 20, total: 0 },
			dataSource: [],
			sections: [],
			points: [],
			structPoints: {},
			search: {},
			levels: { 1: '易', 2: '中', 3: '难' },
			questionTypes: {},
			question: {},
			showPage: false
		};
	},
	async mounted() {
		this.basic = this.authStore.basic;
		await Promise.all([this.getQuestionTypes(), this.getSections(), this.getData()]);
	},
	methods: {
		safeStripHtml(html) {
			if (!html) return '';
			const doc = new DOMParser().parseFromString(html, 'text/html');
			return doc.body.textContent || '';
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getQuestionTypes();
		},
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getQuestionList({
					limit: this.page.limit,
					page: this.page.current,
					search: this.search
				});
				this.page.current = Number(data.page) || 1;
				this.page.total = Number(data.total) || 0;
				this.page.limit = Number(data.limit) || 20;
				this.dataSource = data.data || [];
			}, null, null);
		},
		getSections: async function () {
			const data = await examApi.getSectionPoint();
			this.sections = data.sections;
			this.structPoints = data.points;
		},
		changeSection: function (sections) {
			if (sections && sections.length > 0) {
				let points = [];
				sections.map((item) => {
					points = points.concat(this.structPoints[item] ?? []);
				});
				this.points = points;
			} else {
				this.points = [];
			}
		},
		showQuestion: function (row) {
			this.execute(async () => {
				this.question = await examApi.getQuestionDetail(row.questionid);
				this.showPage = true;
			}, null, null);
		}
	}
};
</script>
<style scoped>
.qText {
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
	overflow: hidden;
	line-height: 1.8;
}

.tablefooter {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}

.previewBody {
	padding: 6px 10px;
	max-height: 66vh;
	overflow-y: auto;
}

.rowsQuestion {
	margin-top: 10px;
	padding: 10px;
	line-height: 3;
	font-size: 16px;
}

.rowsQuestion :deep(p) {
	text-indent: 2em;
}
</style>