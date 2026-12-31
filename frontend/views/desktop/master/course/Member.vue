<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="通行证ID">
					<el-input v-model="search.passport" clearable class="w180" />
				</el-form-item>
				<el-form-item label="用户名">
					<el-input v-model="search.username" clearable class="w180" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button v-if="!$route.path.startsWith('/desktop/teach')" type="primary" @click="userAddPage">添加人员</el-button>
			<el-space>
				<el-button type="warning" @click="refreshStats">更新学习状态</el-button>
				<el-button type="warning" @click="refreshNumber">更新人员数量</el-button>
			</el-space>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="cmid" stripe @selection-change="selectedKeys = $event.map(i => i.cmid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column v-if="colVisible('cmid')" prop="cmid" label="ID" width="60" />
			<el-table-column v-if="colVisible('mname')" prop="mname" label="姓名" width="90" />
			<el-table-column v-if="colVisible('cmpassport')" prop="cmpassport" label="通行证ID" min-width="150" show-overflow-tooltip />
			<el-table-column v-if="colVisible('cmendtime')" prop="cmendtime" label="到期时间" width="112" />
			<el-table-column v-if="colVisible('col5')" label="学习状态" width="85">
				<template #default="{ row }">
					<el-tag v-if="row.cmstatus === 1" type="success" size="small">已完成</el-tag>
					<el-tag v-else type="info" size="small">训练中</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="160" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showPageData(row)">档案</el-button>
					<el-button link type="primary" size="small" @click="showProgress(row.cmpassport)">进度</el-button>
					<el-button v-if="!$route.path.startsWith('/desktop/teach')" link type="danger" size="small" @click="delCourseMember(row.cmid)">移出</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button v-if="!$route.path.startsWith('/desktop/teach')" type="primary" :disabled="selectedKeys.length < 1" @click="delCourseMember()">移除成员</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showProgressPage" title="进度详情" width="1000px" top="8vh">
		<el-table :data="progressSource" row-key="logid" stripe max-height="60vh">
			<el-table-column prop="coursetitle" label="课件名称" min-width="200" show-overflow-tooltip />
			<el-table-column prop="logtime" label="开始学习时间" width="170" />
			<el-table-column prop="logprogress" label="已学时长" width="120" />
			<el-table-column label="学完时间" width="170">
				<template #default="{ row }">
					<span v-if="row.logendtime && row.logendtime !== 0">{{ row.logendtime }}</span>
					<span v-else>未学完</span>
				</template>
			</el-table-column>
			<el-table-column label="完成情况" width="100">
				<template #default="{ row }">
					<el-icon v-if="row.logstatus === 1" color="#67c23a"><CircleCheckFilled /></el-icon>
					<el-icon v-else color="#f56c6c"><CircleCloseFilled /></el-icon>
				</template>
			</el-table-column>
			<el-table-column label="人脸识别" width="110">
				<template #default="{ row }">
					<el-button v-if="row.logfaces && row.logfaces.length > 0" link type="primary" size="small"
						@click="openCamera(row.logfaces)">{{ row.logfaces.length }}图</el-button>
					<span v-else>无</span>
				</template>
			</el-table-column>
		</el-table>
	</el-dialog>

	<el-dialog v-model="showCameraPage" title="人脸识别照片" width="800px" top="8vh">
		<div class="faceList">
			<el-image v-for="(face, index) in faceList" :key="index" :src="face" fit="cover" class="faceItem"
				:preview-src-list="faceList" :initial-index="index" preview-teleported />
		</div>
	</el-dialog>

	<el-dialog v-model="showAddPage" title="添加人员" width="840px" top="8vh">
		<el-form :inline="true" class="searchbar" @submit.prevent>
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
		<el-table :data="usersSource" row-key="mid" stripe max-height="45vh"
			@selection-change="memberSelectedKeys = $event.map(i => i.mid)">
			<el-table-column type="selection" width="50" />
			<el-table-column prop="mid" label="ID" width="70" />
			<el-table-column prop="mname" label="姓名" width="140" />
			<el-table-column prop="mpassport" label="通行证ID" min-width="220" show-overflow-tooltip />
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-date-picker v-model="endTime" type="date" placeholder="选择到期时间" value-format="YYYY-MM-DD" clearable />
				<el-button type="primary" @click="addCourseMember">开通课程</el-button>
			</el-space>
			<el-pagination v-model:current-page="memberPage.current" v-model:page-size="memberPage.limit"
				:total="memberPage.total" :page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next"
				@current-change="getUsersData" @size-change="memberChangeSize" />
		</div>
	</el-dialog>

	<el-dialog v-model="showPage" title="档案详情" width="900px" top="5vh">
		<div style="padding:4px 0">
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
						<td rowspan="4"><el-image :src="member.mphoto" style="width:90px;height:120px" fit="cover" /></td>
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
			<el-tabs v-model="searchType" style="margin-top:12px">
				<el-tab-pane label="个人经历" name="files">
					<table class="table">
						<tbody>
							<tr><th colspan="7">证件信息</th></tr>
							<tr>
								<td colspan="7">
									<el-image :src="member.mpassportimg" style="max-width:100%;max-height:320px;margin:5px" fit="contain" />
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
	</el-dialog>
</template>
<script>
import courseApi from '@/framework/api/admin/course.js';
import memberApi from '@/framework/api/admin/member.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'course/Member',
	tableColumnDefs: [
		{ key: 'cmid', label: 'ID' },
		{ key: 'mname', label: '姓名' },
		{ key: 'cmpassport', label: '通行证ID' },
		{ key: 'cmendtime', label: '到期时间' },
		{ key: 'col5', label: '学习状态' }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			usersSource: [],
			progressSource: [],
			faceList: [],
			selectedKeys: [],
			memberSelectedKeys: [],
			page: { limit: 20, current: 1, total: 0 },
			memberPage: { limit: 20, current: 1, total: 0 },
			statsPage: { limit: 200, current: 1, total: 0 },
			search: {},
			memberSearch: {},
			csId: 0,
			logPassport: '',
			course: {},
			member: {},
			endTime: '',
			searchType: 'files',
			showAddPage: false,
			showPage: false,
			showProgressPage: false,
			showCameraPage: false,
		};
	},
	async mounted() {
		this.csId = this.$route.params.csid;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await courseApi.getMemberList({
					csId: this.csId,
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
		changeSize: function () {
			this.page.current = 1;
			this.getData();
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
		memberChangeSize: function () {
			this.memberPage.current = 1;
			this.getUsersData();
		},
		refreshStats: async function () {
			await this.base(async () => {
				let status = true;
				let data;
				while (status) {
					data = await courseApi.refreshMemberStats({
						csId: this.csId,
						limit: this.statsPage.limit,
						page: this.statsPage.current
					});
					this.statsPage.current = data.page + 1;
					this.statsPage.total = data.total;
					this.statsPage.limit = data.limit;
					status = data.status;
				}
				this.statsPage.current = 1;
			}, '学习状态已更新');
		},
		userAddPage: function () {
			this.memberSelectedKeys = [];
			this.getUsersData();
			this.showAddPage = true;
		},
		addCourseMember: async function () {
			if (!this.memberSelectedKeys.length) {
				this.$message.warning('请先选择人员');
				return;
			}
			await this.base(async () => {
				this.showAddPage = false;
				await courseApi.addMemberByPassport({
					csId: this.csId,
					mids: this.memberSelectedKeys,
					endTime: this.endTime
				});
			}, '开通成功');
		},
		delCourseMember: function (cmid) {
			const ids = cmid ? [cmid] : this.selectedKeys;
			if (!ids || !ids.length) return;
			this.confirmDelete(async () => {
				await courseApi.deleteMember(ids);
			}, this.getData);
		},
		showPageData: async function (row) {
			this.member = await memberApi.getMember({ passport: row.cmpassport });
			this.showPage = true;
		},
		refreshNumber: function () {
			this.confirmOperate('确定要刷新吗？', async () => {
				await courseApi.refreshNumber(this.csId);
			}, this.getData);
		},
		showProgress: async function (cmpassport) {
			this.logPassport = cmpassport;
			await this.getLogsData();
			this.showProgressPage = true;
		},
		getLogsData: async function () {
			await this.execute(async () => {
				this.progressSource = await courseApi.getCourseProgress({
					passport: this.logPassport,
					csId: this.csId
				});
			}, null, null);
		},
		openCamera: function (faces) {
			this.faceList = Array.isArray(faces) ? faces : [faces];
			this.showCameraPage = true;
		}
	}
}
</script>
<style scoped>
.table {
	border-collapse: collapse;
	border: 1px solid #aaa;
	width: 100%;
	text-align: center;
}
.table thead {
	background-color: var(--el-fill-color-light);
	font-weight: bold;
}
.table th {
	border: 1px solid var(--el-border-color);
	padding: 10px;
	width: 80px;
}
.table td {
	padding: 10px;
	border: 1px solid var(--el-border-color);
	min-width: 80px;
}
.table .text-left {
	text-align: left;
}
.faceList {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	max-height: 60vh;
	overflow: auto;
}
.faceItem {
	width: 150px;
	height: 110px;
	border: 1px solid var(--el-border-color-lighter);
	border-radius: 3px;
}
</style>