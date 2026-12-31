<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="通行证ID">
					<el-input v-model="search.passport" clearable class="w180" placeholder="请输入通行证ID" />
				</el-form-item>
				<el-form-item label="用户名">
					<el-input v-model="search.username" clearable class="w180" placeholder="请输入用户名" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div v-if="!$route.path.startsWith('/desktop/teach')" class="quoteBlock">批量文件中，到期时间请设置为文本格式，按照 年/月/日 格式录入。</div>
		<div class="tableToolbar">
			<template v-if="!$route.path.startsWith('/desktop/teach')">
				<el-button type="primary" @click="userAddPage">添加人员</el-button>
				<div class="rightTools">
					<el-button type="primary" @click="importMember">导入人员</el-button>
					<el-button @click="downloadTpl">下载模板</el-button>
					<el-button type="danger" @click="refreshNumber">更新数量</el-button>
				</div>
			</template>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="emid" class="w-full" @selection-change="onSelect">
			<el-table-column v-if="!$route.path.startsWith('/desktop/teach')" type="selection" width="48" fixed="left" />
			<el-table-column v-if="colVisible('emid')" prop="emid" label="ID" width="70" />
			<el-table-column v-if="colVisible('mname')" prop="mname" label="姓名" width="140" show-overflow-tooltip />
			<el-table-column v-if="colVisible('empassport')" prop="empassport" label="通行证ID" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('emendtime')" prop="emendtime" label="到期时间" width="130" />
			<el-table-column v-if="!$route.path.startsWith('/desktop/teach')" label="操作" width="140" fixed="right">
				<template #default="{ row }">
					<el-button v-if="!$route.path.startsWith('/desktop/teach')" type="primary" link @click="showPageData(row)">档案</el-button>
					<el-button type="danger" link v-if="!$route.path.startsWith('/desktop/teach')" @click="delExamMember(row.emid)">移出</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button v-if="!$route.path.startsWith('/desktop/teach')" :disabled="selectedKeys.length < 1" type="primary" @click="delExamMember()">移除成员</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加人员" width="960px">
		<el-form :inline="true" class="searchbar">
			<el-form-item label="通行证ID">
				<el-input v-model="memberSearch.mpassport" clearable size="small" class="w140" />
			</el-form-item>
			<el-form-item label="姓名">
				<el-input v-model="memberSearch.mname" clearable size="small" class="w140" />
			</el-form-item>
			<el-form-item>
				<el-button type="primary" @click="memberSearchData">搜索</el-button>
			</el-form-item>
		</el-form>
		<el-table :data="usersSource" row-key="mid" max-height="380" @selection-change="onMemberSelect">
			<el-table-column type="selection" width="48" fixed="left" />
			<el-table-column prop="mid" label="ID" width="70" />
			<el-table-column prop="mname" label="姓名" min-width="120" show-overflow-tooltip />
			<el-table-column prop="mpassport" label="通行证ID" min-width="220" show-overflow-tooltip />
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-date-picker v-model="endTime" type="date" value-format="YYYY-MM-DD" placeholder="选择到期时间" class="w160" />
				<el-button type="primary" :disabled="memberSelectedKeys.length < 1" @click="addExamMember">开通课程</el-button>
			</el-space>
			<el-pagination background layout="total, prev, pager, next" :total="memberPage.total"
				v-model:current-page="memberPage.current" v-model:page-size="memberPage.limit" @current-change="getUsersData" />
		</div>
	</el-dialog>

	<el-dialog v-model="showPage" title="档案详情" width="900px">
		<div v-loading="loadingMember">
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
						<td rowspan="4">
							<el-image v-if="member.mphoto" :src="member.mphoto" :preview-src-list="[member.mphoto]"
								fit="contain" style="width:90px;height:110px" />
							<span v-else>无</span>
						</td>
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
						<th>科队名称</th>
						<td>{{ member.mteam }}</td>
						<th>参加工作年份</th>
						<td>{{ member.mjobtime }}年</td>
					</tr>
					<tr>
						<th colspan="3">单位名称</th>
						<td colspan="4">{{ member.munit }}</td>
					</tr>
				</tbody>
			</table>
			<el-tabs v-model="searchType" class="detailTabs">
				<el-tab-pane label="个人经历" name="files">
					<table class="table">
						<tbody>
							<tr><th colspan="7">证件信息</th></tr>
							<tr>
								<td colspan="7">
									<el-image v-if="member.mpassportimg" :src="member.mpassportimg"
										:preview-src-list="[member.mpassportimg]" fit="contain" style="max-width:420px" />
									<span v-else>无</span>
								</td>
							</tr>
							<tr><th colspan="7">工作经历</th></tr>
							<tr><td class="text-left" colspan="7" v-html="member.mworktext"></td></tr>
							<tr><th colspan="7">其他有关情况陈述</th></tr>
							<tr><td class="text-left" colspan="7" v-html="member.mtext"></td></tr>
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
import examApi from '@/framework/api/admin/exam.js';
import memberApi from '@/framework/api/admin/member.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { ElMessage } from 'element-plus';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/Member',
	tableColumnDefs: [
		{ key: 'emid', label: 'ID' },
		{ key: 'mname', label: '姓名' },
		{ key: 'empassport', label: '通行证ID' },
		{ key: 'emendtime', label: '到期时间' }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			usersSource: [],
			searchType: 'files',
			memberSelectedKeys: [],
			selectedKeys: [],
			page: {
				limit: 20,
				current: 1,
				total: 0
			},
			memberPage: {
				limit: 20,
				current: 1,
				total: 0
			},
			search: {},
			memberSearch: {},
			basicId: 0,
			member: {},
			endTime: '',
			loadingMember: false,
			showAddPage: false,
			showPage: false
		}
	},
	async mounted() {
		this.basicId = this.$route.params.basicid;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamMemberList({
					basicId: this.basicId,
					search: this.search,
					limit: this.page.limit,
					page: this.page.current
				});
				this.dataSource = data.data;
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
			}, null, null);
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		onSelect: function (rows) {
			this.selectedKeys = rows.map(r => r.emid);
		},
		onMemberSelect: function (rows) {
			this.memberSelectedKeys = rows.map(r => r.mid);
		},
		getUsersData: async function () {
			await this.execute(async () => {
				const data = await memberApi.getMemberList({
					search: this.memberSearch,
					page: this.memberPage.current,
					limit: this.memberPage.limit
				});
				this.memberPage.current = data.page;
				this.memberPage.limit = data.limit;
				this.memberPage.total = data.total;
				this.usersSource = data.data;
			}, null, null);
		},
		memberSearchData: function () {
			this.memberPage.current = 1;
			this.getUsersData();
		},
		userAddPage: function () {
			this.memberSelectedKeys = [];
			this.endTime = '';
			this.getUsersData();
			this.showAddPage = true;
		},
		addExamMember: async function () {
			await this.base(async () => {
				this.showAddPage = false;
				await examApi.addMemberByPassport({
					basicId: this.basicId,
					mids: this.memberSelectedKeys,
					endTime: this.endTime
				});
			});
			await this.getData();
		},
		delExamMember: function (emid) {
			this.confirmDelete(async () => {
				await examApi.deleteMember(emid ? [emid] : this.selectedKeys);
			}, this.getData);
		},
		showPageData: async function (row) {
			this.member = {};
			this.loadingMember = true;
			this.showPage = true;
			try {
				this.member = await memberApi.getMember({ passport: row.empassport });
			} catch (e) {
				ElMessage.warning('未找到该学员的档案');
			} finally {
				this.loadingMember = false;
			}
		},
		downloadTpl: function () {
			window.open('public/attach/basic.xlsx');
		},
		refreshNumber: function () {
			this.confirmOperate('确定要刷新吗？', async () => {
				await examApi.refreshNumber(this.basicId);
			});
		},
		importMember: function () {
			const input = document.createElement('input');
			input.setAttribute('type', 'file');
			input.setAttribute('accept', '.xlsx');
			input.click();
			input.onchange = async () => {
				if (!input.files[0]) return;
				await this.base(async () => {
					const formData = new FormData();
					formData.append('basicId', this.basicId);
					formData.append('file', input.files[0], input.files[0].name);
					await examApi.importMember(formData);
				});
				await this.getData();
			};
		}
	}
}
</script>
<style scoped>
.rightTools {
	float: right;
	display: inline-flex;
	gap: 8px;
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
	width: 90px;
	font-weight: 600;
	background: #fafafa;
}
.table td {
	padding: 10px;
	border: 1px solid #ddd;
	min-width: 80px;
}
.table .text-left {
	text-align: left;
}
.detailTabs {
	margin-top: 14px;
}
</style>