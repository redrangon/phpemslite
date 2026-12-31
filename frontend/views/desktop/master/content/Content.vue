<template>
	<el-card shadow="never" class="pagecontent">
		<el-form inline class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable class="w180" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="分类">
					<el-tree-select v-model="search.contentcatid" :data="laycats" :props="treeProps" node-key="id"
						check-strictly :render-after-expand="false" clearable placeholder="选择分类" class="w200" />
				</el-form-item>
				<el-form-item label="状态">
					<el-select v-model="search.contentstatus" placeholder="选择状态" clearable class="w120">
						<el-option :value="0" label="禁用" />
						<el-option :value="1" label="启用" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="openAdd">添加内容</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" v-loading="loading" border stripe @selection-change="onSelectionChange">
			<el-table-column type="selection" width="48" />
			<el-table-column v-if="colVisible('col1')" label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.contentsequence" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('contentid')" prop="contentid" label="ID" width="60" />
			<el-table-column v-if="colVisible('col3')" label="缩略图" width="80" align="center">
				<template #default="{ row }">
					<el-avatar :size="40" :src="row.contentthumb ? row.contentthumb : ''">
						{{ row.contenttitle?.slice(0, 1) }}
					</el-avatar>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('contenttitle')" prop="contenttitle" label="内容标题" min-width="220" show-overflow-tooltip />
			<el-table-column v-if="colVisible('catname')" prop="catname" label="内容分类" width="130" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col6')" label="状态" width="80" align="center">
				<template #default="{ row }">
					<el-switch :model-value="!!row.contentstatus" @change="modifyStatus(row, $event)" />
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('contentinputtime')" prop="contentinputtime" label="发布时间" width="180" />
			<el-table-column label="操作" width="120" fixed="right">
				<template #default="{ row }">
					<el-button size="small" type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button size="small" type="danger" link @click="delContent(row.contentid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delContent()">
				删除选中数据
			</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[10, 20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加内容" width="1060px" top="5vh" destroy-on-close>
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="内容标题" prop="contenttitle">
				<el-input v-model="model.contenttitle" placeholder="请填写内容标题" />
			</el-form-item>
			<el-form-item label="缩略图" prop="contentthumb">
				<myThumb v-model:src="model.contentthumb" style="width:160px;height:120px;"></myThumb>
			</el-form-item>
			<el-form-item label="内容分类" prop="contentcatid">
				<el-tree-select v-model="model.contentcatid" :data="laycats" :props="treeProps" node-key="id"
					check-strictly :render-after-expand="false" placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="标签" prop="contenttags">
				<el-input v-model="model.contenttags" placeholder="请填写标签" />
			</el-form-item>
			<el-form-item label="关键字" prop="contentkeywords">
				<el-input v-model="model.contentkeywords" placeholder="请填写关键字" />
			</el-form-item>
			<el-form-item label="外部链接" prop="contentlink">
				<el-input v-model="model.contentlink" placeholder="请填写外部链接" />
			</el-form-item>
			<el-form-item label="排序" prop="contentsequence">
				<el-input-number v-model="model.contentsequence" placeholder="请填写排序值" />
			</el-form-item>
			<el-form-item label="状态" prop="contentstatus">
				<el-radio-group v-model="model.contentstatus">
					<el-radio :value="0">禁用</el-radio>
					<el-radio :value="1">启用</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="内容摘要" prop="contentdescribe">
				<el-input type="textarea" :rows="3" placeholder="请输入内容摘要" v-model="model.contentdescribe" />
			</el-form-item>
			<el-form-item label="内容详情" prop="contenttext">
				<myEditor v-model:content="model.contenttext"></myEditor>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑内容" width="1060px" top="5vh" destroy-on-close>
		<el-form :model="modify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="内容标题" prop="contenttitle">
				<el-input v-model="modify.contenttitle" placeholder="请填写内容标题" />
			</el-form-item>
			<el-form-item label="缩略图" prop="contentthumb">
				<myThumb v-model:src="modify.contentthumb" style="width:160px;height:120px;"></myThumb>
			</el-form-item>
			<el-form-item label="内容分类" prop="contentcatid">
				<el-tree-select v-model="modify.contentcatid" :data="laycats" :props="treeProps" node-key="id"
					check-strictly :render-after-expand="false" placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="标签" prop="contenttags">
				<el-input v-model="modify.contenttags" placeholder="请填写标签" />
			</el-form-item>
			<el-form-item label="关键字" prop="contentkeywords">
				<el-input v-model="modify.contentkeywords" placeholder="请填写关键字" />
			</el-form-item>
			<el-form-item label="外部链接" prop="contentlink">
				<el-input v-model="modify.contentlink" placeholder="请填写外部链接" />
			</el-form-item>
			<el-form-item label="排序" prop="contentsequence">
				<el-input-number v-model="modify.contentsequence" placeholder="请填写排序值" />
			</el-form-item>
			<el-form-item label="状态" prop="contentstatus">
				<el-radio-group v-model="modify.contentstatus">
					<el-radio :value="0">禁用</el-radio>
					<el-radio :value="1">启用</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="内容摘要" prop="contentdescribe">
				<el-input type="textarea" :rows="3" placeholder="请输入内容摘要" v-model="modify.contentdescribe" />
			</el-form-item>
			<el-form-item label="内容详情" prop="contenttext">
				<myEditor v-model:content="modify.contenttext"></myEditor>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
</style>
<script>
import contentApi from '@/framework/api/admin/content.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import myEditor from '@/views/components/master/Editor.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { TREE_PROPS } from '@/framework/utils/dataProps';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'content/Content',
	tableColumnDefs: [
		{ key: 'col1', label: '排序' },
		{ key: 'contentid', label: 'ID' },
		{ key: 'col3', label: '缩略图' },
		{ key: 'contenttitle', label: '内容标题' },
		{ key: 'catname', label: '内容分类' },
		{ key: 'col6', label: '状态' },
		{ key: 'contentinputtime', label: '发布时间' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource:[],
			loading:false,
			laycats:[],
			treeProps: TREE_PROPS,
			search:{},
			selectedKeys:[],
			page:{ current: 1, limit: 10, total: 0 },
			model:{},
			modify:{},
			rules:{
				contenttitle:[{required:true, message:'请填写内容标题', trigger:'blur'}],
				contentcatid:[{required:true, message:'请选择内容分类', trigger:'change'}]
			},
			showAddPage:false,
			showModifyPage:false
		}
	},
	async mounted() {
		this.laycats = await contentApi.getCategroyTree();
		await this.getData();
	},
	components:{
		ColumnSetting,
		myThumb:myThumb,
		myEditor:myEditor
	},
	methods:{
		getData:async function(){
			this.loading = true;
			await this.execute(async () => {
				const data = await contentApi.getContentList({
					search:this.search,
					limit:this.page.limit,
					page:this.page.current
				})
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null, null);
			this.loading = false;
		},
		onSelectionChange:function(rows){
			this.selectedKeys = rows.map(row => row.contentid);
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
		openAdd:function(){
			this.model = {contentstatus:1, contentsequence:0};
			this.showAddPage = true;
		},
		submitAdd:async function(){
			const valid = await this.$refs['addPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showAddPage = false;
			this.addContent();
		},
		submitModify:async function(){
			const valid = await this.$refs['modifyPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showModifyPage = false;
			this.modifyContent();
		},
		addContent:function(){
			this.base(async () => {
				await contentApi.addContent(this.model);
			}, '添加成功');
		},
		modifyContent:function(){
			this.base(async () => {
				await contentApi.modifyContent(this.modify);
			}, '修改成功');
		},
		modifySequence:function(row){
			this.base(async () => {
				await contentApi.modifyContent({
					contentid:row.contentid,
					contentsequence:row.contentsequence,
				});
			}, '修改成功');
		},
		modifyStatus:function(row, value){
			this.base(async () => {
				await contentApi.modifyContent({
					contentid:row.contentid,
					contentstatus:value ? 1 : 0,
				});
			}, '修改成功');
		},
		delContent:function(id){
			this.confirmDelete(async () => {
				await contentApi.delContent(id?[id]:this.selectedKeys);
			}, this.getData);
		},
		showModify:function(content){
			this.modify = {...content};
			this.showModifyPage = true;
		}
	}
}
</script>