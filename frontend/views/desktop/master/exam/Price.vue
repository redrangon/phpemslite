<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableTitle">
			{{ basic.basic }}
			<el-button v-if="!isTeach" type="primary" size="small" style="float:right" @click="showAdd">添加价格</el-button>
		</div>
		<el-table :data="dataSource" row-key="epid" class="w-full">
			<el-table-column prop="epid" label="ID" width="80" />
			<el-table-column prop="epdays" label="天数（天）" min-width="160" />
			<el-table-column prop="epamount" label="价格（积分）" width="120" />
			<el-table-column v-if="!isTeach" label="操作" width="140" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showModify(row)">修改</el-button>
					<el-button type="danger" link @click="delPrice(row.epid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加价格" width="800px">
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="天数" prop="epdays">
				<el-input v-model="model.epdays" placeholder="填写天数" />
			</el-form-item>
			<el-form-item label="价格" prop="epamount">
				<el-input v-model="model.epamount" placeholder="填写价格" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑价格" width="800px">
		<el-form :model="modify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="天数" prop="epdays">
				<el-input v-model="modify.epdays" placeholder="填写天数" />
			</el-form-item>
			<el-form-item label="价格" prop="epamount">
				<el-input v-model="modify.epamount" placeholder="填写价格" />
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
	computed: {
		/* 教师端价格只读：可查看，不可增删改 */
		isTeach() {
			return this.$route.path.startsWith('/desktop/teach');
		}
	},
	data() {
		return {
			dataSource: [],
			basicId: 0,
			basic: {},
			model: {},
			modify: {},
			showAddPage: false,
			showModifyPage: false,
			rules: {
				epdays: [{ required: true, message: '请填写天数', trigger: 'blur' }],
				epamount: [{ required: true, message: '请填写价格', trigger: 'blur' }]
			}
		}
	},
	async mounted() {
		this.basicId = this.$route.params.basicid;
		this.basic = await examApi.getBasic(this.basicId);
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				this.dataSource = await examApi.getBasicPrice(this.basicId);
			}, null, null);
		},
		delPrice: function (id) {
			this.confirmOperate('确定要删除吗？', async () => {
				await examApi.delBasicPrice([id]);
			}, this.getData)
		},
		showAdd: function () {
			this.model = {
				epbasicid: this.basicId
			};
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await examApi.addBasicPrice(this.model);
				});
				await this.getData();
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
					await examApi.modifyBasicPrice(this.modify);
				});
				await this.getData();
			});
		}
	}
}
</script>