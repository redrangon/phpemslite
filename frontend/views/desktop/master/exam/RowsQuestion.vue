<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable class="w150" />
				</el-form-item>
				<el-form-item label="题型">
					<el-select v-model="search.questype" clearable placeholder="请选择" class="w150">
						<el-option v-for="(questype, qid) in questionTypes" :key="qid" :label="questype.questype" :value="questype.questid" />
					</el-select>
				</el-form-item>
				<el-form-item label="难度">
					<el-select v-model="search.level" clearable placeholder="请选择" class="w110">
						<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="录入时间">
					<el-date-picker v-model="search.range" type="daterange" value-format="YYYY-MM-DD"
						start-placeholder="开始日期" end-placeholder="结束日期" class="w250" />
				</el-form-item>
				<el-form-item label="科目">
					<el-select v-model="search.subjectid" clearable placeholder="请选择" class="w160"
						@change="changeSubject(search.subjectid)">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="章节">
					<el-select v-model="search.sections" multiple clearable placeholder="请选择" class="w180"
						@change="changeSection(search.sections)">
						<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="知识点">
					<el-select v-model="search.points" multiple clearable placeholder="请选择" class="w180">
						<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
				<el-button type="danger" @click="batDelQuestions">删除</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">添加或删除试题后，请到科目管理中，更新对应科目的缓存。批量导入请在普通试题管理页面进行导入。</div>
		<div class="tableToolbar">
			<el-button type="primary" @click="openAdd">添加试题</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="qkid" stripe @selection-change="selectedKeys = $event.map(i => i.qkid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column v-if="colVisible('qkid')" prop="qkid" label="ID" width="70" />
			<el-table-column v-if="colVisible('questionid')" prop="questionid" label="题目ID" width="80" />
			<el-table-column v-if="colVisible('col3')" label="试题" min-width="200">
				<template #default="{ row }">
					<div class="questionCell" v-html="row.question"></div>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col4')" label="题型" width="85">
				<template #default="{ row }">{{ questionTypes[row.questiontype]?.questype }}</template>
			</el-table-column>
			<el-table-column v-if="colVisible('point')" prop="point" label="知识点" width="120" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col6')" label="难度" width="60">
				<template #default="{ row }">{{ levels[row.questionlevel] }}</template>
			</el-table-column>
			<el-table-column v-if="colVisible('questionchildnumber')" prop="questionchildnumber" label="子题数" width="68" />
			<el-table-column label="操作" width="215" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showQuestion(row.questionid)">预览</el-button>
					<el-button link type="primary" size="small" @click="showChildQuestion(row.questionid)">子试题</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delQuestion(row.qkid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delQuestion()">删除选中数据</el-button>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="showInsertPoint()">插入知识点</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<!-- 预览 -->
	<el-dialog v-model="showQuestionPage" title="预览试题" width="960px" top="6vh">
		<div class="parentQuestion" v-html="modelShow.question"></div>
		<div v-for="(children, key) in modelShow.data" :key="key" class="childBlock">
			<span class="legend">第{{ key + 1 }}题</span>
			<myQuestion :disabled="true" :question="children" :questionType="questionTypes[children.questiontype]"
				:userAnswer="children.questionanswer" childIndex="1" index="1" />
		</div>
	</el-dialog>

	<!-- 插入知识点 -->
	<el-dialog v-model="showInsertPointPage" title="插入知识点" width="720px">
		<div class="quoteBlock">知识点仅插入，不删除，需要删除知识点对应关系请直接删除试题。</div>
		<el-form ref="insertPointPageFrom" :model="model" :rules="pointRules" label-width="100px">
			<el-form-item label="科目">
				<el-select v-model="model.subjectid" clearable placeholder="请选择" class="w-full"
					@change="changeSubject(model.subjectid)">
					<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="章节">
				<el-select v-model="model.sections" multiple clearable placeholder="请选择" class="w-full"
					@change="changeSection(model.sections)">
					<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="知识点" prop="points">
				<el-select v-model="model.points" multiple clearable placeholder="请选择" class="w-full">
					<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showInsertPointPage = false">取消</el-button>
			<el-button type="primary" @click="insertPoint">确认</el-button>
		</template>
	</el-dialog>

	<!-- 添加试题 -->
	<el-dialog v-model="showAddPage" title="添加试题" width="960px" top="5vh">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="科目/章节">
				<el-space wrap>
					<el-select v-model="model.subjectid" clearable placeholder="科目" class="w180"
						@change="changeSubject(model.subjectid)">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
					</el-select>
					<el-select v-model="model.sections" multiple clearable placeholder="章节" class="w440"
						@change="changeSection(model.sections)">
						<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
					</el-select>
				</el-space>
			</el-form-item>
			<el-form-item label="知识点" prop="points">
				<el-select v-model="model.points" multiple clearable placeholder="请选择" class="w-full">
					<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="题型" prop="questiontype">
				<el-select v-model="model.questiontype" placeholder="请选择" class="w240">
					<el-option v-for="(questype, questid) in questionTypes" :key="questid" :label="questype.questype"
						:value="questype.questid" />
				</el-select>
			</el-form-item>
			<el-form-item label="题干" prop="question">
				<myEditor v-model:content="model.question" />
			</el-form-item>
			<el-form-item label="难度" prop="questionlevel">
				<el-select v-model="model.questionlevel" placeholder="请选择" class="w160">
					<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="addQuestion">确认</el-button>
		</template>
	</el-dialog>

	<!-- 修改试题 -->
	<el-dialog v-model="showModifyPage" title="修改试题" width="960px" top="5vh">
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="rules" label-width="100px">
			<el-form-item label="题型" prop="questiontype">
				<el-select v-model="modelModify.questiontype" placeholder="请选择" class="w240">
					<el-option v-for="(questype, questid) in questionTypes" :key="questid" :label="questype.questype"
						:value="questype.questid" />
				</el-select>
			</el-form-item>
			<el-form-item label="题干" prop="question">
				<myEditor v-model:content="modelModify.question" />
			</el-form-item>
			<el-form-item label="难度" prop="questionlevel">
				<el-select v-model="modelModify.questionlevel" placeholder="请选择" class="w160">
					<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="modifyQuestion">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.questionCell :deep(p) {
	margin: 0;
}
.questionCell :deep(img) {
	max-width: 100%;
}
.parentQuestion {
	margin-top: 10px;
	padding: 10px;
	font-size: 16px;
	line-height: 2;
}
.childBlock {
	border-top: 1px dashed var(--el-border-color);
	padding-top: 8px;
	margin-top: 8px;
}
.legend {
	display: inline-block;
	font-size: 13px;
	color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
	padding: 2px 8px;
	border-radius: 3px;
	margin-bottom: 4px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import myEditor from '@/views/components/master/Editor.vue';
import myQuestion from '@/views/components/master/Question.vue';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/RowsQuestion',
	tableColumnDefs: [
		{ key: 'qkid', label: 'ID' },
		{ key: 'questionid', label: '题目ID' },
		{ key: 'col3', label: '试题' },
		{ key: 'col4', label: '题型' },
		{ key: 'point', label: '知识点' },
		{ key: 'col6', label: '难度' },
		{ key: 'questionchildnumber', label: '子题数' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting, myEditor, myQuestion },
	data() {
		return {
			dataSource: [],
			subjects: [],
			sections: [],
			points: [],
			search: {},
			selectedKeys: [],
			levels: { '1': '易', '2': '中', '3': '难' },
			page: { limit: 20, current: 1, total: 0 },
			questionTypes: {},
			insertPoints: [],
			showInsertPointPage: false,
			showAddPage: false,
			showModifyPage: false,
			showQuestionPage: false,
			model: {},
			modelModify: {},
			modelShow: {},
			rules: {
				points: [{ required: true, message: '请选择知识点', trigger: 'change' }],
				questiontype: [{ required: true, message: '请选择题型', trigger: 'change' }],
				question: [{ required: true, message: '请填写题干', trigger: 'blur' }],
				questionlevel: [{ required: true, message: '请选择难度', trigger: 'change' }]
			},
			pointRules: {
				points: [{ required: true, message: '请选择知识点', trigger: 'change' }]
			}
		};
	},
	async mounted() {
		if (this.$route.params.questionid) this.search.questionid = this.$route.params.questionid;
		await this.getQuestionTypes();
		await this.getSubjects();
	},
	async activated() {
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getSubjects: async function () {
			this.subjects = await examApi.getAllSubjects();
		},
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getQuestionList({
					search: this.search,
					haschildren: 1,
					limit: this.page.limit,
					page: this.page.current
				});
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		showQuestion: async function (id) {
			this.modelShow = await examApi.getQuestion(id);
			this.showQuestionPage = true;
		},
		showModify: function (row) {
			this.modelModify = { ...row };
			this.showModifyPage = true;
		},
		batDelQuestions: function () {
			this.confirmDelete(async () => {
				await examApi.delQuestions({ search: this.search });
			}, this.getData);
		},
		delQuestion: function (id) {
			this.confirmDelete(async () => {
				await examApi.delQuestions({ ids: id ? [id] : this.selectedKeys });
			}, this.getData);
		},
		openAdd: function () {
			this.model = { points: [] };
			this.showAddPage = true;
		},
		addQuestion: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.addQuestion({ ...this.model, questionisparent: 1 });
					this.showAddPage = false;
				}, '添加成功', null, this.getData);
			});
		},
		modifyQuestion: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.modifyQuestion(this.modelModify);
					this.showModifyPage = false;
				}, '保存成功', null, this.getData);
			});
		},
		changeSubject: async function (subjectId) {
			if (subjectId > 0) {
				this.sections = await examApi.getAllSections({ subjectid: subjectId });
			} else {
				this.sections = [];
			}
		},
		changeSection: async function (sectionId) {
			if (sectionId && sectionId.length > 0) {
				this.points = await examApi.getAllPoints({ sectionid: sectionId, singletype: true });
			} else {
				this.points = [];
			}
		},
		showChildQuestion: function (qrid) {
			this.$router.push('/desktop/master/exam/children/' + qrid);
		},
		showInsertPoint: function (id) {
			this.insertPoints = id ? [id] : this.selectedKeys;
			if (this.insertPoints.length < 1) {
				this.$message.warning('请选择要插入知识点的试题');
				return;
			}
			this.model = { points: [] };
			this.showInsertPointPage = true;
		},
		insertPoint: function () {
			this.$refs.insertPointPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.insertQuestionPoint({
						ids: this.insertPoints,
						points: this.model.points
					});
					this.showInsertPointPage = false;
				}, '插入成功', null, this.getData);
			});
		}
	}
}
</script>