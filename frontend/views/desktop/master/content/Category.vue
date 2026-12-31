<template>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<div class="catePath">
				<span v-if="parentid === 0" class="cateRoot">一级分类</span>
				<span v-else>
					<el-button link @click="parentCate(currentcat.catparent)">
						<el-icon><ArrowLeft /></el-icon>
					</el-button>
					{{ currentcat.catname }}
				</span>
			</div>
			<el-button type="primary" @click="showAdd()">添加分类</el-button>
		</div>
		<el-table :data="dataSource" v-loading="loading" border stripe>
			<el-table-column label="排序" width="100">
				<template #default="{ row }">
					<el-input v-model="row.catlite" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column prop="catid" label="ID" width="70" />
			<el-table-column label="缩略图" width="80" align="center">
				<template #default="{ row }">
					<el-avatar :size="40" :src="row.catimg ? row.catimg : ''">{{ row.catname?.slice(0, 1) }}</el-avatar>
				</template>
			</el-table-column>
			<el-table-column prop="catname" label="分类名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="200" fixed="right">
				<template #default="{ row }">
					<el-button size="small" type="primary" link @click="parentCate(row.catid)">子分类</el-button>
					<el-button size="small" type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button size="small" type="danger" link @click="deleteData(row.catid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<span></span>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[10, 20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加分类" width="800px" destroy-on-close>
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="model.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="model.catparent" :data="laycats" :props="treeProps" node-key="id"
					check-strictly :render-after-expand="false" clearable placeholder="选择上级分类"
					class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="model.catthumb" style="width:160px;height:120px;"></myThumb>
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="model.catlite" placeholder="请填写分类排序" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑分类" width="800px" destroy-on-close>
		<el-form :model="modify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="分类名称" prop="catname">
				<el-input v-model="modify.catname" placeholder="请填写分类名称" />
			</el-form-item>
			<el-form-item label="上级分类" prop="catparent">
				<el-tree-select v-model="modify.catparent" :data="laycats" :props="treeProps" node-key="id"
					check-strictly :render-after-expand="false" placeholder="选择上级分类" class="w-full" />
			</el-form-item>
			<el-form-item label="缩略图" prop="catthumb">
				<myThumb v-model:src="modify.catthumb" style="width:160px;height:120px;"></myThumb>
			</el-form-item>
			<el-form-item label="分类排序" prop="catlite">
				<el-input v-model="modify.catlite" placeholder="请填写分类排序" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.catePath {
	display: flex;
	align-items: center;
	gap: 4px;
}
.cateRoot {
	color: var(--el-text-color-regular);
}
</style>
<script>
import contentApi from '@/framework/api/admin/content.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource:[],
			loading:false,
			sequence:[],
			currentcat:{},
			parentid:0,
			page:{
				limit:20,
				current:1,
				total:0
			},
			model:{},
			modify:{},
			laycats:[],
			treeProps:{value:'id', label:'title', children:'children'},
			rules:{
				catname:[{required:true, message:'请填写分类名称', trigger:'blur'}],
				catlite:[{required:true, message:'请填写分类排序', trigger:'blur'}]
			},
			showAddPage:false,
			showModifyPage:false
		}
	},
	components:{
		myThumb:myThumb,
	},
	async mounted() {
		await this.getData();
	},
	methods:{
		getData:async function(){
			this.loading = true;
			await this.execute(async () => {
				const data = await contentApi.getCategoryList({
					parentid:this.parentid,
					limit:this.page.limit,
					page:this.page.current
				});
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null, null);
			this.loading = false;
		},
		onPageChange:function(current){
			this.page.current = current;
			this.getData();
		},
		onSizeChange:function(limit){
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		},
		parentCate:function(catid){
			this.execute(async () => {
				this.parentid = catid;
				this.currentcat = await contentApi.getCategory(catid);
			}, null, null, this.getData);
		},
		showAdd:async function(){
			await this.execute(async () => {
				this.model = {catparent:this.parentid ? this.parentid : undefined};
				this.laycats = await contentApi.getCategroyTree();
				this.showAddPage = true;
			});
		},
		submitAdd:async function(){
			const valid = await this.$refs['addPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showAddPage = false;
			this.addCategory();
		},
		submitModify:async function(){
			const valid = await this.$refs['modifyPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showModifyPage = false;
			this.modifyCategory();
		},
		addCategory:function(){
			this.base(async () => {
				await contentApi.addCategory(this.model);
				this.model = {};
			}, '添加成功');
		},
		showModify:async function(row){
			await this.execute(async () => {
				this.modify = {...row};
				this.laycats = await contentApi.getCategroyTree();
				this.showModifyPage = true;
			});
		},
		modifyCategory:function(){
			this.base(async () => {
				await contentApi.modifyCategory(this.modify);
			}, '修改成功');
		},
		modifySequence:function(row){
			this.base(async () => {
				await contentApi.modifyCategory({
					catid:row.catid,
					catlite:row.catlite
				});
			}, '修改成功');
		},
		deleteData:function(id){
			this.confirmDelete(async () => {
				await contentApi.delCategory([id]);
			}, this.getData);
		}
	}
}
</script>