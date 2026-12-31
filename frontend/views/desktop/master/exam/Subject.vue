<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="科目关键字">
					<el-input v-model="search.keyword" placeholder="请输入科目关键字" clearable class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="showAdd">添加科目</el-button>
		</div>
		<el-table :data="dataSource" row-key="subjectid" class="w-full" @selection-change="onSelect">
			<el-table-column type="selection" width="48" fixed="left" />
			<el-table-column prop="subjectid" label="ID" width="70" />
			<el-table-column prop="subject" label="科目名称" min-width="200" show-overflow-tooltip />
			<el-table-column prop="questionnumber" label="题数" width="100" />
			<el-table-column prop="papernumber" label="试卷数" width="100" />
			<el-table-column label="授课教师" width="90">
				<template #default="{ row }">{{ row.teachercount || 0 }} 人</template>
			</el-table-column>
			<el-table-column label="操作" width="300" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showSections(row.subjectid)">章节</el-button>
					<el-button type="primary" link @click="openTeachers(row)">教师授权</el-button>
					<el-button type="primary" link @click="refreshSubject(row.subjectid)">更新缓存</el-button>
					<el-button type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button type="danger" link @click="delSubject(row.subjectid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button :disabled="selectedKeys.length < 1" type="primary" @click="refreshSubject()">更新缓存</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加科目" width="720px">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="科目名称" prop="subject">
				<el-input v-model="model.subject" placeholder="请输入科目名称" />
			</el-form-item>
			<el-form-item label="科目题型" prop="subjectsetting">
				<el-checkbox-group v-model="model.subjectsetting">
					<el-checkbox v-for="(questype, questid) in questionTypes" :key="questid" :value="questype['questid']">
						{{ questype['questype'] }}
					</el-checkbox>
				</el-checkbox-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改科目" width="720px">
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="rules" label-width="100px">
			<el-form-item label="科目名称" prop="subject">
				<el-input v-model="modelModify.subject" placeholder="请输入科目名称" />
			</el-form-item>
			<el-form-item label="科目题型" prop="subjectsetting">
				<el-checkbox-group v-model="modelModify.subjectsetting">
					<el-checkbox v-for="(questype, questid) in questionTypes" :key="questid" :value="questype['questid']">
						{{ questype['questype'] }}
					</el-checkbox>
				</el-checkbox-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
	<TeacherScopeDialog v-model="teacherDialog" scope="exam_subject" :target-id="teacherTarget" title="授课教师授权" @saved="getData" />
</template>
<style scoped></style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import TeacherScopeDialog from '@/views/components/master/TeacherScopeDialog.vue';

export default {
	mixins: [baseMixin],
	components: { TeacherScopeDialog },
	data() {
		return {
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			questionTypes: {},
			model: {},
			modelModify: {},
			showAddPage: false,
			showModifyPage: false,
			teacherDialog: false,
			teacherTarget: 0,
			rules: {
				subject: [{ required: true, message: '请输入科目名称', trigger: 'blur' }],
				subjectsetting: [{ required: true, type: 'array', message: '请选择科目题型', trigger: 'change' }]
			}
		}
	},
	async mounted() {
		await this.getQuestionTypes();
		await this.getData();
	},
		methods: {
		openTeachers(row) {
			this.teacherTarget = Number(row.subjectid || 0);
			this.teacherDialog = true;
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getData: async function () {
			await this.execute(
				async () => {
					const data = await examApi.getSubjectList({
						search: this.search,
						limit: this.page.limit,
						page: this.page.current
					});
					this.page.current = data.page;
					this.page.total = data.total;
					this.page.limit = data.limit;
					this.dataSource = data.data;
				}, null, null
			);
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		onSelect: function (rows) {
			this.selectedKeys = rows.map(r => r.subjectid);
		},
		showAdd: function () {
			this.model = {};
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await examApi.addSubject(this.model);
				});
				await this.getData();
			});
		},
		showModify: function (row) {
			this.modelModify = { ...row };
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await examApi.modifySubject(this.modelModify);
				});
				await this.getData();
			});
		},
		delSubject: function (id) {
			this.confirmDelete(async () => {
				await examApi.delSubjects(id ? [id] : this.selectedKeys);
				await this.getData();
			});
		},
		refreshSubject: function (id) {
			this.confirmOperate('刷新数据可能短暂卡顿，确定要刷新吗？', async () => {
				await examApi.refreshSubjectCache(id ? [id] : this.selectedKeys);
				this.selectedKeys = [];
			}, this.getData)
		},
		showSections: function (id) {
			this.$router.push('/desktop/master/exam/section/' + id);
		}
	}
}
</script>