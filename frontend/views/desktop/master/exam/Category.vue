<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableTitle">
			<span v-if="parentid === 0">一级分类</span>
			<span v-else class="backTitle">
				<el-button link @click="parentCate(currentcat.catparent)">
					<el-icon><ArrowLeft /></el-icon>
				</el-button>
				{{ currentcat.catname }}
			</span>
			<el-button type="primary" size="small" @click="showAdd" style="float:right">添加分类</el-button>
		</div>
		<el-table :data="dataSource" row-key="catid" class="w-full">
			<el-table-column label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.catlite" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column prop="catid" label="ID" width="70" />
			<el-table-column label="缩略图" width="76">
				<template #default="{ row }">
					<el-image v-if="row.catthumb" :src="row.catthumb" fit="cover" class="listThumb" />
					<div v-else class="listThumb empty"><el-icon><Picture /></el-icon></div>
				</template>
			</el-table-column>
			<el-table-column prop="catname" label="分类名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="200" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="parentCate(row.catid)">子分类</el-button>
					<el-button type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button type="danger" link @click="deleteData(row.catid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加分类" width="800px">
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="model.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="model.catparent" :data="cats" :props="treeProps" node-key="id" check-strictly
					clearable placeholder="选择上级分类" class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="model.catthumb" style="width:160px;height:120px;" />
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="model.catlite" placeholder="请填写分类排序" />
			</el-form-item>
			<el-form-item label="分类简介" prop="catdes">
				<el-input v-model="model.catdes" type="textarea" :rows="4" placeholder="请输入分类简介" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑分类" width="800px">
		<el-form :model="modify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="modify.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="modify.catparent" :data="cats" :props="treeProps" node-key="id" check-strictly
					placeholder="选择上级分类" class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="modify.catthumb" style="width:160px;height:120px;" />
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="modify.catlite" placeholder="请填写分类排序" />
			</el-form-item>
			<el-form-item label="分类简介" prop="catdes">
				<el-input v-model="modify.catdes" type="textarea" :rows="4" placeholder="请输入分类简介" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.backTitle {
	display: inline-flex;
	align-items: center;
	gap: 4px;
}
.listThumb {
	width: 40px;
	height: 40px;
	border-radius: 3px;
}
.listThumb.empty {
	display: flex;
	align-items: center;
	justify-content: center;
	background: var(--el-fill-color-lighter);
	color: var(--el-text-color-placeholder);
	font-size: 18px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { TREE_PROPS } from '@/framework/utils/dataProps';
export default {
	mixins: [baseMixin],
	components: {
		myThumb: myThumb,
	},
	data() {
		return {
			dataSource: [],
			currentcat: {},
			parentid: 0,
			page: {
				limit: 20,
				current: 1,
				total: 0
			},
			model: {},
			modify: {},
			cats: [],
			showAddPage: false,
			showModifyPage: false,
			treeProps: TREE_PROPS,
			rules: {
				catname: [{ required: true, message: '请填写分类名称', trigger: 'blur' }],
				catlite: [{ required: true, message: '请填写分类排序', trigger: 'blur' }]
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
					const data = await examApi.getCategoryList({
						parentid: this.parentid,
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
		parentCate: async function (catid) {
			this.parentid = catid;
			this.currentcat = catid ? (await examApi.getCategory(catid)) : {};
			this.page.current = 1;
			await this.getData();
		},
		showAdd: async function () {
			this.model = {};
			this.cats = await examApi.getCategroyTree();
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await examApi.addCategory(this.model);
					this.model = {};
				});
				await this.getData();
			});
		},
		showModify: async function (row) {
			this.modify = { ...row };
			this.cats = await examApi.getCategroyTree();
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await examApi.modifyCategory(this.modify);
				});
				await this.getData();
			});
		},
		modifySequence: function (row) {
			this.base(async () => {
				await examApi.modifyCategory({
					catid: row.catid,
					catlite: row.catlite
				});
			});
		},
		deleteData: function (id) {
			this.confirmDelete(async () => {
				await examApi.delCategory([id]);
				await this.getData();
			});
		}
	}
}
</script>