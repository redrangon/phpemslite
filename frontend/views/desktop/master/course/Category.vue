<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-space>
				<span v-if="parentid === 0" class="tableTitle">一级分类</span>
				<el-space v-else>
					<el-button text @click="parentCate(currentcat.catparent)">
						<el-icon><ArrowLeft /></el-icon>
					</el-button>
					<span class="tableTitle">{{ currentcat.catname }}</span>
				</el-space>
			</el-space>
			<el-button type="primary" @click="showAdd">添加分类</el-button>
		</div>
		<el-table :data="dataSource" row-key="catid" stripe @selection-change="selectedKeys = $event.map(i => i.catid)">
			<el-table-column label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.catlite" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column prop="catid" label="ID" width="70" />
			<el-table-column label="缩略图" width="80">
				<template #default="{ row }">
					<el-avatar :src="row.catthumb" :size="40" shape="square">
						<el-icon><Picture /></el-icon>
					</el-avatar>
				</template>
			</el-table-column>
			<el-table-column prop="catname" label="分类名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="190" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="parentCate(row.catid)">子分类</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="deleteData(row.catid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<span></span>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加分类" width="800px" top="6vh" destroy-on-close>
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="model.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="model.catparent" :data="cats" :props="treeProps" check-strictly clearable
					placeholder="选择上级分类" class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="model.catthumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="model.catlite" placeholder="请填写分类排序" />
			</el-form-item>
			<el-form-item label="分类简介" prop="catdes">
				<el-input v-model="model.catdes" type="textarea" :rows="3" placeholder="请输入分类简介" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑分类" width="800px" top="6vh" destroy-on-close>
		<el-form ref="modifyPageFrom" :model="modify" :rules="rules" label-width="100px">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="modify.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="modify.catparent" :data="cats" :props="treeProps" check-strictly
					placeholder="选择上级分类" class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="modify.catthumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="modify.catlite" placeholder="请填写分类排序" />
			</el-form-item>
			<el-form-item label="分类简介" prop="catdes">
				<el-input v-model="modify.catdes" type="textarea" :rows="3" placeholder="请输入分类简介" />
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
import myThumb from '@/views/components/desktop/Thumb.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { withLayer, withConfirm } from '@/framework/utils/decorators.js';

export default {
	mixins: [baseMixin],
	components: { myThumb },
	data() {
		return {
			dataSource: [],
			selectedKeys: [],
			parentid: 0,
			currentcat: {},
			page: { current: 1, limit: 20, total: 0 },
			model: {},
			modify: {},
			cats: [],
			treeProps: { value: 'id', label: 'title', children: 'children' },
			showAddPage: false,
			showModifyPage: false,
			rules: {
				catname: [{ required: true, message: '请填写分类名称', trigger: 'blur' }],
				catlite: [{ required: true, message: '请填写分类排序', trigger: 'blur' }],
			},
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		getData: async function () {
			await withLayer(async () => {
				const data = await courseApi.getCategoryList({
					parentid: this.parentid,
					limit: this.page.limit,
					page: this.page.current
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		parentCate: function (catid) {
			withLayer(async () => {
				this.parentid = catid;
				this.currentcat = await courseApi.getCategory(catid);
			}, null, this.getData);
		},
		showAdd: async function () {
			this.cats = [{ id: 0, title: "顶级分类" }, ...(await courseApi.getCategroyTree())];
			this.model = { catparent: this.parentid || 0 };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await courseApi.addCategory(this.model);
					this.model = {};
				}, '添加成功');
			});
		},
		showModify: async function (row) {
			this.modify = { ...row };
			this.cats = [{ id: 0, title: "顶级分类" }, ...(await courseApi.getCategroyTree())];
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await courseApi.modifyCategory(this.modify);
				}, '修改成功');
			});
		},
		modifySequence: function (row) {
			this.base(async () => {
				await courseApi.modifyCategory({ catid: row.catid, catlite: row.catlite });
			}, '排序已保存');
		},
		deleteData: function (id) {
			const ids = id ? [id] : this.selectedKeys;
			if (!ids || !ids.length) return;
			withConfirm('确定要删除吗？', async () => {
				await courseApi.delCategory(ids);
			}, this.getData);
		}
	}
}
</script>