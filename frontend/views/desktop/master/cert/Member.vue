<template>
	<el-card shadow="never" class="pagecontent">
		<el-form inline @submit.prevent class="searchbar">
			<div class="searchFields">
				<el-form-item label="通行证ID">
					<el-input v-model="search.passport" clearable class="w180" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="用户名">
					<el-input v-model="search.username" clearable class="w180" @keyup.enter="getData" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="userAddPage">添加人员</el-button>
			<el-button type="primary" @click="showImport()">导入人员信息</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" v-loading="loading" border stripe @selection-change="onSelectionChange">
			<el-table-column type="selection" width="48" />
			<el-table-column v-if="colVisible('cemid')" prop="cemid" label="ID" width="70" />
			<el-table-column v-if="colVisible('mname')" prop="mname" label="姓名" width="150" show-overflow-tooltip />
			<el-table-column v-if="colVisible('cemsn')" prop="cemsn" label="证书编号" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('cempassport')" prop="cempassport" label="通行证ID" min-width="200" show-overflow-tooltip />
			<el-table-column v-if="colVisible('cemexpirytime')" prop="cemexpirytime" label="到期时间" width="120" />
			<el-table-column v-if="colVisible('col6')" label="状态" width="100" align="center">
				<template #default="{ row }">
					<el-tag v-if="row.cemstatus === 1" type="success" size="small">已审核</el-tag>
					<el-tag v-else type="info" size="small">待审核</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="140" fixed="right">
				<template #default="{ row }">
					<el-button size="small" type="primary" link @click="showPageData(row)">档案</el-button>
					<el-button size="small" type="danger" link @click="delMember(row.cemid)">移出</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<div>
				<el-button :disabled="selectedKeys.length < 1" type="primary" @click="verifyMember()">
					通过审核
				</el-button>
				<el-button :disabled="selectedKeys.length < 1" type="danger" @click="delMember()">
					移除成员
				</el-button>
			</div>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[10, 20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加人员" width="840px" top="6vh" destroy-on-close>
		<el-form inline @submit.prevent class="innerSearch">
			<el-form-item label="通行证ID">
				<el-input v-model="memberSearch.mpassport" clearable class="w160" />
			</el-form-item>
			<el-form-item label="姓名">
				<el-input v-model="memberSearch.mname" clearable class="w160" />
			</el-form-item>
			<el-form-item>
				<el-button type="primary" @click="getUsersData">搜索</el-button>
			</el-form-item>
		</el-form>
		<el-table :data="usersSource" v-loading="memberLoading" border stripe
			@selection-change="onMemberSelectionChange">
			<el-table-column type="selection" width="48" />
			<el-table-column prop="mid" label="ID" width="70" />
			<el-table-column prop="mname" label="姓名" width="120" />
			<el-table-column prop="mpassport" label="通行证ID" min-width="240" show-overflow-tooltip />
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" @click="addMember">下发证书</el-button>
			<el-pagination background layout="total, prev, pager, next" :total="memberPage.total"
				:current-page="memberPage.current" :page-size="memberPage.limit" @current-change="onMemberPageChange" />
		</div>
	</el-dialog>

	<el-dialog v-model="showImportPage" title="人员导入" width="900px" destroy-on-close>
		<el-form :model="importModel" :rules="importRules" label-width="100px" ref="importPageFrom">
			<el-form-item label="识别字段" prop="importType">
				<el-radio-group v-model="importModel.importType">
					<el-radio :value="1">用户名</el-radio>
					<el-radio :value="2">通行证ID</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="人员数据" prop="importData">
				<el-input type="textarea" :rows="18" placeholder="请输入人员数据，一行一个"
					v-model="importModel.importData" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showImportPage = false">关闭</el-button>
			<el-button type="primary" @click="submitImport">提交</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showPage" title="档案详情" width="900px" top="5vh">
		<div class="profileBody">
			<table class="table">
				<thead>
					<tr><th colspan="7">学员登记表</th></tr>
				</thead>
				<tbody>
					<tr>
						<th>职称</th>
						<td colspan="3">{{ member.mjobtitle }}</td>
						<th>职务</th>
						<td>{{ member.mjob }}</td>
						<td rowspan="4"><img :src="member.mphoto" width="90" alt=""></td>
					</tr>
					<tr>
						<th>姓名</th>
						<td>{{ member.mname }}</td>
						<th>性别</th>
						<td>{{ member.msex }}</td>
						<th>通行证ID</th>
						<td>{{ member.mpassport }}</td>
					</tr>
					<tr>
						<th>出生年月</th>
						<td>{{ member.mbirthday }}</td>
						<th>参加工作年份</th>
						<td>{{ member.mjobtime }}</td>
						<th>文化程度</th>
						<td>{{ member.medu }}</td>
					</tr>
					<tr>
						<th>政治面貌</th>
						<td>{{ member.mpolitic }}</td>
						<th>部门名称</th>
						<td>{{ member.mteam }}</td>
						<th>参加工作年份</th>
						<td>{{ member.mjobtime }}年</td>
					</tr>
					<tr>
						<th>手机号</th>
						<td colspan="2">{{ member.mphone }}</td>
						<th>地址</th>
						<td colspan="3">{{ member.maddress }}</td>
					</tr>
					<tr>
						<th colspan="3">单位名称</th>
						<td colspan="4">{{ member.munit }}</td>
					</tr>
				</tbody>
			</table>
			<el-tabs v-model="searchType">
				<el-tab-pane label="个人经历" name="files">
					<table class="table">
						<tbody>
							<tr><th colspan="7">证件信息</th></tr>
							<tr>
								<td colspan="7">
									<img :src="member.mpassportimg" class="passportImg" alt="">
								</td>
							</tr>
							<tr><th colspan="7">工作经历</th></tr>
							<tr>
								<td class="text-left" colspan="7" v-html="member.mworktext"></td>
							</tr>
							<tr><th colspan="7">其他有关情况陈述</th></tr>
							<tr>
								<td class="text-left" colspan="7" v-html="member.mtext"></td>
							</tr>
						</tbody>
					</table>
				</el-tab-pane>
			</el-tabs>
		</div>
		<template #footer>
			<el-button @click="showPage = false">关闭</el-button>
		</template>
	</el-dialog>
</template>
<script>
import certApi from '@/framework/api/admin/cert.js';
import memberApi from '@/framework/api/admin/member.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'cert/Member',
	tableColumnDefs: [
		{ key: 'cemid', label: 'ID' },
		{ key: 'mname', label: '姓名' },
		{ key: 'cemsn', label: '证书编号' },
		{ key: 'cempassport', label: '通行证ID' },
		{ key: 'cemexpirytime', label: '到期时间' },
		{ key: 'col6', label: '状态' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource:[],
			usersSource:[],
			loading:false,
			memberLoading:false,
			searchType: 'files',
			file:{},
			memberSelectedKeys:[],
			selectedKeys:[],
			page:{
				limit:20,
				current:1,
				total:0
			},
			memberPage:{
				limit:20,
				current:1,
				total:0
			},
			search:{},
			memberSearch:{},
			ceId:0,
			cert:{},
			model:{},
			modify:{},
			importModel:{
				importType:1,
				importData:''
			},
			importRules:{
				importType:[{required:true, message:'请选择识别字段', trigger:'change'}],
				importData:[{required:true, message:'请输入人员数据', trigger:'blur'}]
			},
			member:{},
			showAddPage:false,
			showPage:false,
			showMemberPage:false,
			showImportPage:false
		}
	},
	async mounted() {
		this.ceId = this.$route.params.ceid;
		await this.getData()
	},
	components:{
		ColumnSetting
	},
	methods:{
		getData:async function(){
			this.loading = true;
			await this.execute(async () => {
				const data = await certApi.getMemberList({
					ceId:this.ceId,
					search:this.search,
					limit:this.page.limit,
					page:this.page.current
				});
				this.dataSource = data.data;
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
			}, null, null);
			this.loading = false;
		},
		getUsersData:async function(){
			this.memberLoading = true;
			await this.execute(async () => {
				const data = await memberApi.getMemberList({
					search:this.memberSearch,
					page:this.memberPage.current,
					limit:this.memberPage.limit
				});
				this.memberPage.current = data.page;
				this.memberPage.limit = data.limit;
				this.memberPage.total = data.total;
				this.usersSource = data.data;
			}, null, null);
			this.memberLoading = false;
		},
		onSelectionChange:function(rows){
			this.selectedKeys = rows.map(row => row.cemid);
		},
		onMemberSelectionChange:function(rows){
			this.memberSelectedKeys = rows.map(row => row.mid);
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
		onMemberPageChange:function(current){
			this.memberPage.current = current;
			this.getUsersData();
		},
		userAddPage:function(){
			this.memberSelectedKeys = [];
			this.getUsersData();
			this.showAddPage = true;
		},
		addMember:async function(){
			await this.base(async () => {
				this.showAddPage = false;
				await certApi.addMemberByPassport({
					ceId:this.ceId,
					mids:this.memberSelectedKeys
				});
			});
		},
		delMember:function(cemid){
			this.confirmDelete(async () => {
				await certApi.deleteMember(cemid?[cemid]:this.selectedKeys);
			},this.getData);
		},
		showPageData:async function(row){
			this.member = await memberApi.getMember({passport:row.cempassport});
			this.showPage = true
		},
		refreshNumber:function(){
			this.confirmOperate('确定要刷新吗？',async () => {
				await certApi.refreshNumber(this.ceId);
			});
		},
		verifyMember:function(){
			this.confirmOperate('确定要通过审核吗？',async () => {
				await certApi.verifyMember(this.selectedKeys);
			},this.getData);
		},
		showImport:function(){
			this.showImportPage = true;
			this.importModel = {
				importType:1,
				importData:'',
				ceId:this.ceId
			};
		},
		submitImport:async function(){
			const valid = await this.$refs['importPageFrom'].validate().catch(() => false);
			if(!valid) return;
			this.showImportPage = false;
			this.importCertMember();
		},
		importCertMember:async function(){
			await this.base(async () => {
				this.showImportPage = false;
				await certApi.importCertMember(this.importModel);
			});
		}
	}
}
</script>
<style scoped>
.innerSearch {
	margin-bottom: 8px;
}
.profileBody {
	max-height: 70vh;
	overflow: auto;
}
.passportImg {
	margin: 5px;
	max-width: 96%;
}
.table {
	border-collapse: collapse;
	border: 1px solid #aaa;
	width: 100%;
	text-align: center;
}
.table thead {
	background-color: #fafafa;
	font-weight: bold;
}
.table th {
	border: 1px solid #ddd;
	padding: 10px;
	width: 80px;
}
.table td {
	padding: 10px;
	border: 1px solid #ddd;
	min-width: 80px;
}
.table .text-left {
	text-align: left;
}
</style>