<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="showAdd">添加题型</el-button>
		</div>
		<el-table :data="dataSource" row-key="questid" class="w-full">
			<el-table-column prop="questid" label="ID" width="70" />
			<el-table-column prop="questype" label="题型" min-width="200" show-overflow-tooltip />
			<el-table-column label="题型分类" width="120">
				<template #default="{ row }">{{ questionTypeSorts[row.questsort] }}</template>
			</el-table-column>
			<el-table-column label="答题方式" width="120">
				<template #default="{ row }">{{ (questionTypeChoices[row.questsort] || {})[row.questchoice] }}</template>
			</el-table-column>
			<el-table-column label="操作" width="160" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button type="danger" link @click="delQuestionType(row.questid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加题型" width="720px">
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="题型名称" prop="questype">
				<el-input v-model="model.questype" placeholder="请输入题型名称" />
			</el-form-item>
			<el-form-item label="题型分类" prop="questsort">
				<el-select v-model="model.questsort" placeholder="请选择" class="w-full">
					<el-option v-for="(qs, id) in questionTypeSorts" :key="id" :value="Number(id)" :label="qs" />
				</el-select>
			</el-form-item>
			<el-form-item label="答题方式" prop="questchoice">
				<el-radio-group v-model="model.questchoice">
					<el-radio v-for="(qc, id) in (model.questsort === 1 ? questionTypeChoices[1] : questionTypeChoices[0])"
						:key="id" :value="Number(id)">{{ qc }}</el-radio>
				</el-radio-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改题型" width="720px">
		<el-form :model="modelModify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="题型名称" prop="questype">
				<el-input v-model="modelModify.questype" placeholder="请输入题型名称" />
			</el-form-item>
			<el-form-item label="题型分类" prop="questsort">
				<el-select v-model="modelModify.questsort" placeholder="请选择" class="w-full">
					<el-option v-for="(qs, id) in questionTypeSorts" :key="id" :value="Number(id)" :label="qs" />
				</el-select>
			</el-form-item>
			<el-form-item label="答题方式" prop="questchoice">
				<el-radio-group v-model="modelModify.questchoice">
					<el-radio v-for="(qc, id) in (modelModify.questsort === 1 ? questionTypeChoices[1] : questionTypeChoices[0])"
						:key="id" :value="Number(id)">{{ qc }}</el-radio>
				</el-radio-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped></style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			page: { current: 1, limit: 20, total: 0 },
			model: {
				questsort: 0
			},
			modelModify: {},
			showAddPage: false,
			showModifyPage: false,
			questionTypeSorts: examApi.questionSort,
			questionTypeChoices: examApi.questionChoice,
			rules: {
				questype: [{ required: true, message: '请输入题型名称', trigger: 'blur' }],
				questsort: [{ required: true, message: '请选择题型分类', trigger: 'change' }],
				questchoice: [{ required: true, message: '请选择答题方式', trigger: 'change' }]
			}
		}
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(
				async () => {
					const data = await examApi.getQuestionTypeList();
					this.page.current = data.page || 1;
					this.page.total = data.total ?? (data.data ? data.data.length : 0);
					this.page.limit = data.limit || this.page.limit;
					this.dataSource = data.data || [];
				}, null, null
			);
		},
		showAdd: function () {
			this.model = { questsort: 0 };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await examApi.addQuestionType(this.model);
				});
				await this.getData();
			});
		},
		showModify: function (row) {
			this.modelModify = JSON.parse(JSON.stringify(row));
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await examApi.modifyQuestionType(this.modelModify);
				});
				await this.getData();
			});
		},
		delQuestionType: function (id) {
			this.confirmDelete(async () => {
				await examApi.delQuestionTypes([id]);
				await this.getData();
			});
		}
	}
}
</script>