<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="openAdd">添加用户组</el-button>
		</div>
		<el-table :data="dataSource" row-key="groupid" stripe @selection-change="selectedCheckBox = $event.map(i => i.groupid)">
			<el-table-column type="selection" width="55" />
			<el-table-column prop="groupid" label="ID" width="70" />
			<el-table-column prop="groupname" label="用户组" width="240" />
			<el-table-column label="默认注册" width="110">
				<template #default="{ row }">
					<el-radio v-model="selectedRadio" :value="row.groupid">默认</el-radio>
				</template>
			</el-table-column>
			<el-table-column prop="groupdescribe" label="用户组描述" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="130" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="openModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delGroup(row.groupid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" :disabled="!selectedCheckBox || selectedCheckBox.length < 1" @click="delGroup()">删除选中用户组</el-button>
			<span></span>
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加用户组" width="500px" top="12vh">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="90px">
			<el-form-item label="用户组" prop="groupname">
				<el-input v-model="model.groupname" placeholder="请输入用户组名称" />
			</el-form-item>
			<el-form-item label="组描述" prop="groupdescribe">
				<el-input v-model="model.groupdescribe" placeholder="请输入组描述" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改用户组" width="500px" top="12vh">
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="rules" label-width="90px">
			<el-form-item label="用户组" prop="groupname">
				<el-input v-model="modelModify.groupname" placeholder="请输入用户组名称" />
			</el-form-item>
			<el-form-item label="组描述" prop="groupdescribe">
				<el-input v-model="modelModify.groupdescribe" placeholder="请输入组描述" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<script>
import userApi from "@/framework/api/admin/user.js";
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			selectedCheckBox: [],
			selectedRadio: null,
			model: {},
			modelModify: {},
			showAddPage: false,
			showModifyPage: false,
			rules: {
				groupname: [{ required: true, message: '请输入用户组名称', trigger: 'blur' }],
			},
		}
	},
	async created() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await userApi.getGroups({});
				this.dataSource = data;
				for (const item of data) {
					if (item.groupdefault === 1) {
						this.selectedRadio = item.groupid;
						break;
					}
				}
			}, null, null);
		},
		openAdd() {
			this.model = {};
			this.showAddPage = true;
		},
		openModify(row) {
			this.modelModify = { ...row };
			this.showModifyPage = true;
		},
		submitAdd() {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.addGroup();
			});
		},
		submitModify() {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.modifyGroup();
			});
		},
		delGroup: function (id) {
			const ids = id ? [id] : this.selectedCheckBox;
			if (!ids || !ids.length) return;
			this.confirmDelete(async () => {
				await userApi.deleteGroups(ids);
			}, this.getData);
		},
		addGroup: async function () {
			await this.base(async () => {
				await userApi.addGroup(this.model);
			}, '添加成功');
		},
		modifyGroup: async function () {
			await this.base(async () => {
				await userApi.modifyGroup({
					group: this.modelModify
				});
			}, '修改成功');
		}
	},
	watch: {
		selectedRadio: async function (n, o) {
			if (o && o !== n) {
				await this.base(async () => {
					await userApi.setDefaultGroup(n);
				}, '已设为默认注册组');
			}
		}
	}
}
</script>
