<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<span class="tableTitle">{{ subject.cstitle }}</span>
			<el-button type="primary" @click="showAdd">添加价格</el-button>
		</div>
		<el-table :data="dataSource" row-key="cpid" stripe>
			<el-table-column prop="cpid" label="ID" width="80" />
			<el-table-column prop="cpdays" label="天数（天）" min-width="160" />
			<el-table-column prop="cpamount" label="价格（积分）" width="140" />
			<el-table-column label="操作" width="140" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showModify(row)">修改</el-button>
					<el-button link type="danger" size="small" @click="delPrice(row.cpid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加价格" width="800px" top="12vh" destroy-on-close>
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="天数" prop="cpdays">
				<el-input v-model="model.cpdays" placeholder="填写天数" />
			</el-form-item>
			<el-form-item label="价格" prop="cpamount">
				<el-input v-model="model.cpamount" placeholder="填写价格" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑价格" width="800px" top="12vh" destroy-on-close>
		<el-form ref="modifyPageFrom" :model="modify" :rules="rules" label-width="100px">
			<el-form-item label="天数" prop="cpdays">
				<el-input v-model="modify.cpdays" placeholder="填写天数" />
			</el-form-item>
			<el-form-item label="价格" prop="cpamount">
				<el-input v-model="modify.cpamount" placeholder="填写价格" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<script>
import courseApi from '@/framework/api/admin/course.js';
import baseMixin from "@/framework/mixins/baseMixin.js";

export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			csId: 0,
			subject: {},
			selectedKeys: [],
			model: {},
			modify: {},
			showAddPage: false,
			showModifyPage: false,
			rules: {
				cpdays: [{ required: true, message: '请填写天数', trigger: 'blur' }],
				cpamount: [{ required: true, message: '请填写价格', trigger: 'blur' }],
			},
		};
	},
	async mounted() {
		this.csId = this.$route.params.csid;
		this.subject = await courseApi.getSubject(this.csId);
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				this.dataSource = await courseApi.getSubjectPrice(this.csId);
			}, null, null);
		},
		delPrice: function (id) {
			this.confirmOperate('确定要删除吗？', async () => {
				await courseApi.delSubjectPrice(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		showAdd: function () {
			this.model = { cpcsid: this.csId };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await courseApi.addSubjectPrice(this.model);
				}, '添加成功');
			});
		},
		showModify: function (price) {
			this.modify = JSON.parse(JSON.stringify(price));
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await courseApi.modifySubjectPrice(this.modify);
				}, '修改成功');
			});
		}
	}
}
</script>