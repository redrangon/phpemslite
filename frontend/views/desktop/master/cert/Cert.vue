<template>
	<el-card shadow="never" class="pagecontent">
		<el-form inline @submit.prevent class="searchbar">
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable placeholder="凭证名称" class="w220"
						@keyup.enter="getData" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="openAdd">添加凭证</el-button>
		</div>
		<el-table :data="dataSource" v-loading="loading" border stripe
			@selection-change="onSelectionChange">
			<el-table-column type="selection" width="48" />
			<el-table-column prop="ceid" label="ID" width="70" />
			<el-table-column label="缩略图" width="110">
				<template #default="{ row }">
					<img class="thumb" :src="row.cethumb ? row.cethumb : noImage" alt="">
				</template>
			</el-table-column>
			<el-table-column prop="cetitle" label="凭证名称" min-width="180" show-overflow-tooltip />
			<el-table-column prop="cedays" label="有效期（天）" width="120" align="center" />
			<el-table-column label="操作" width="200" fixed="right">
				<template #default="{ row }">
					<el-button size="small" type="primary" link @click="showMember(row.ceid)">人员</el-button>
					<el-button size="small" type="primary" link @click="openModify(row)">编辑</el-button>
					<el-button size="small" type="danger" link @click="delCert(row.ceid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delCert()">
				删除选中数据
			</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[10, 20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加凭证" width="800px" top="6vh" destroy-on-close>
		<el-form :model="model" :rules="rules" label-width="100px" ref="addPageFrom">
			<el-form-item label="凭证名称" prop="cetitle">
				<el-input v-model="model.cetitle" placeholder="请输入凭证名称" />
			</el-form-item>
			<el-form-item label="有效期" prop="cedays">
				<el-input v-model="model.cedays" placeholder="请输入有效期" class="w150">
					<template #append>天</template>
				</el-input>
			</el-form-item>
			<el-form-item label="缩略图" prop="cethumb">
				<myThumb v-model:src="model.cethumb"></myThumb>
			</el-form-item>
			<el-form-item label="凭证模板" prop="cetpl">
				<myThumb v-model:src="model.cetpl"></myThumb>
			</el-form-item>
			<el-form-item label="标签定位" prop="cetags">
				<el-input type="textarea" :rows="3" placeholder="请输入标签定位" v-model="model.cetags" />
			</el-form-item>
			<el-form-item label="凭证简介" prop="cedescribe">
				<el-input type="textarea" :rows="3" placeholder="请输入凭证简介" v-model="model.cedescribe" />
			</el-form-item>
			<el-form-item label="凭证详情" prop="cetext">
				<myEditor v-model:content="model.cetext">{{ model.cetext }}</myEditor>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改凭证" width="800px" top="6vh" destroy-on-close>
		<el-form :model="modelModify" :rules="rules" label-width="100px" ref="modifyPageFrom">
			<el-form-item label="凭证名称" prop="cetitle">
				<el-input v-model="modelModify.cetitle" placeholder="请输入凭证名称" />
			</el-form-item>
			<el-form-item label="有效期" prop="cedays">
				<el-input v-model="modelModify.cedays" placeholder="请输入有效期" class="w150">
					<template #append>天</template>
				</el-input>
			</el-form-item>
			<el-form-item label="缩略图" prop="cethumb">
				<myThumb v-model:src="modelModify.cethumb"></myThumb>
			</el-form-item>
			<el-form-item label="凭证模板" prop="cetpl">
				<myThumb v-model:src="modelModify.cetpl"></myThumb>
			</el-form-item>
			<el-form-item label="标签定位" prop="cetags">
				<el-input type="textarea" :rows="3" placeholder="请输入标签定位" v-model="modelModify.cetags" />
			</el-form-item>
			<el-form-item label="凭证简介" prop="cedescribe">
				<el-input type="textarea" :rows="3" placeholder="请输入凭证简介" v-model="modelModify.cedescribe" />
			</el-form-item>
			<el-form-item label="凭证详情" prop="cetext">
				<myEditor v-model:content="modelModify.cetext">{{ modelModify.cetext }}</myEditor>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.thumb {
	height: 40px;
	max-width: 80px;
	object-fit: cover;
	vertical-align: middle;
}
</style>
<script>
import certApi from '@/framework/api/admin/cert.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import myThumb from "@/views/components/desktop/Thumb.vue";
import myEditor from "@/views/components/master/Editor.vue";

export default {
	data() {
		return {
			noImage: '/src/assets/images/noimages.png',
			dataSource:[],
			search:{},
			selectedKeys:[],
			loading:false,
			page:{ current: 1, limit: 20, total: 0 },
			showAddPage:false,
			showModifyPage:false,
			model:{},
			modelModify:{},
			rules:{
				cetitle:[{required:true, message:'请输入凭证名称', trigger:'blur'}],
				cedays:[{required:true, message:'请输入有效期', trigger:'blur'}],
				cethumb:[{required:true, message:'请上传缩略图', trigger:'change'}],
				cetpl:[{required:true, message:'请上传凭证模板', trigger:'change'}],
				cetags:[{required:true, message:'请输入标签定位', trigger:'blur'}],
				cedescribe:[{required:true, message:'请输入凭证简介', trigger:'blur'}],
				cetext:[{required:true, message:'请输入凭证详情', trigger:'change'}]
			}
		}
	},
	mixins:[baseMixin],
	components:{
		myEditor,
		myThumb
	},
	async mounted() {
		await this.getData();
	},
	methods:{
		getData:async function(){
			this.loading = true;
			await this.execute(async () => {
				const data = await certApi.getCertList({
					page:this.page.current,
					limit:this.page.limit,
					search:this.search
				});
				this.dataSource = data.data;
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
			}, null, null);
			this.loading = false;
		},
		onSelectionChange:function(rows){
			this.selectedKeys = rows.map(row => row.ceid);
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
			this.model = {contentstatus:1};
			this.showAddPage = true;
		},
		openModify:function(row){
			this.modelModify = {...row};
			this.showModifyPage = true;
		},
		submitAdd:async function(){
			const valid = await this.$refs['addPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showAddPage = false;
			this.addCert();
		},
		submitModify:async function(){
			const valid = await this.$refs['modifyPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showModifyPage = false;
			this.modifyCert();
		},
		delCert:function(id){
			this.confirmDelete(async () => {
				await certApi.delCert(id?[id]:this.selectedKeys);
			}, this.getData);
		},
		addCert:function(){
			this.base(async () => {
				await certApi.addCert(this.model);
			}, '添加成功');
		},
		modifyCert:function(){
			this.base(async () => {
				await certApi.modifyCert(this.modelModify);
			}, '修改成功');
		},
		showMember:function(ceId){
			this.$router.push(`/desktop/master/cert/member/`+ ceId);
		},
	}
}
</script>