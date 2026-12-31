<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="任务名称">
					<el-input v-model="search.taskname" clearable placeholder="请输入任务名称" class="w200" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="任务类型">
					<el-select v-model="search.tasktype" clearable placeholder="全部类型" class="w120">
						<el-option value="default" label="默认" />
						<el-option value="report" label="报表" />
						<el-option value="email" label="邮件" />
						<el-option value="payment" label="支付" />
					</el-select>
				</el-form-item>
				<el-form-item label="任务状态">
					<el-select v-model="search.taskstatus" clearable placeholder="全部状态" class="w120">
						<el-option value="pending" label="待执行" />
						<el-option value="locked" label="执行中" />
						<el-option value="finished" label="已完成" />
					</el-select>
				</el-form-item>
				<el-form-item label="执行结果">
					<el-select v-model="search.taskresult" clearable placeholder="全部结果" class="w120">
						<el-option :value="0" label="未执行" />
						<el-option :value="1" label="失败" />
						<el-option :value="2" label="成功" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar isRight">
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="taskid" stripe @selection-change="selectedKeys = $event.map(i => i.taskid)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column v-if="colVisible('taskid')" prop="taskid" label="ID" width="60" />
			<el-table-column v-if="colVisible('taskname')" prop="taskname" label="任务名称" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col3')" label="任务类型" width="90">
				<template #default="{ row }">
					<el-tag v-if="row.tasktype === 'report'" type="primary">报表</el-tag>
					<el-tag v-else-if="row.tasktype === 'email'" type="warning">邮件</el-tag>
					<el-tag v-else-if="row.tasktype === 'payment'" type="success">支付</el-tag>
					<el-tag v-else type="info">默认</el-tag>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col4')" label="任务状态" width="90">
				<template #default="{ row }">
					<el-tag v-if="row.taskstatus === 'pending'" type="primary">待执行</el-tag>
					<el-tag v-else-if="row.taskstatus === 'locked'" type="warning">执行中</el-tag>
					<el-tag v-else-if="row.taskstatus === 'finished'" type="success">已完成</el-tag>
					<el-tag v-else type="info">未知</el-tag>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col5')" label="执行结果" width="90">
				<template #default="{ row }">
					<span v-if="row.taskresult === 0" class="muted">—</span>
					<el-tag v-else-if="row.taskresult === 1" type="danger">失败</el-tag>
					<el-tag v-else-if="row.taskresult === 2" type="success">成功</el-tag>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('taskattempts')" prop="taskattempts" label="重试次数" width="80" />
			<el-table-column v-if="colVisible('col7')" label="计划执行时间" width="160">
				<template #default="{ row }">
					<span v-if="row.taskscheduletime">{{ formatTime(row.taskscheduletime) }}</span>
					<span v-else class="muted">立即执行</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col8')" label="开始时间" width="160">
				<template #default="{ row }">
					<span v-if="row.taskstarttime">{{ formatTime(row.taskstarttime) }}</span>
					<span v-else class="muted">—</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col9')" label="完成时间" width="160">
				<template #default="{ row }">
					<span v-if="row.taskfinishtime">{{ formatTime(row.taskfinishtime) }}</span>
					<span v-else class="muted">—</span>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="160" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showDetail(row)">详情</el-button>
					<el-button link type="warning" size="small" :disabled="row.taskresult !== 1" @click="retryTask(row.taskid)">重试</el-button>
					<el-button link type="danger" size="small" @click="delTask(row.taskid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delTask()">删除选中</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[15, 30, 50]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showDetailPage" title="任务详情" width="650px" top="8vh" destroy-on-close>
		<el-descriptions v-if="detail.taskid" :column="2" border size="small">
			<el-descriptions-item label="任务 ID">{{ detail.taskid }}</el-descriptions-item>
			<el-descriptions-item label="任务名称">{{ detail.taskname }}</el-descriptions-item>
			<el-descriptions-item label="任务类名" :span="2">{{ detail.taskclass }}</el-descriptions-item>
			<el-descriptions-item label="任务类型">
				<el-tag v-if="detail.tasktype === 'report'" type="primary">报表</el-tag>
				<el-tag v-else-if="detail.tasktype === 'email'" type="warning">邮件</el-tag>
				<el-tag v-else-if="detail.tasktype === 'payment'" type="success">支付</el-tag>
				<el-tag v-else type="info">默认</el-tag>
			</el-descriptions-item>
			<el-descriptions-item label="任务状态">
				<el-tag v-if="detail.taskstatus === 'pending'" type="primary">待执行</el-tag>
				<el-tag v-else-if="detail.taskstatus === 'locked'" type="warning">执行中</el-tag>
				<el-tag v-else-if="detail.taskstatus === 'finished'" type="success">已完成</el-tag>
			</el-descriptions-item>
			<el-descriptions-item label="执行结果">
				<el-tag v-if="detail.taskresult === 1" type="danger">失败</el-tag>
				<el-tag v-else-if="detail.taskresult === 2" type="success">成功</el-tag>
				<span v-else class="muted">未执行</span>
			</el-descriptions-item>
			<el-descriptions-item label="重试次数">{{ detail.taskattempts }} / {{ detail.taskmaxattempts }}</el-descriptions-item>
			<el-descriptions-item label="超时设置">{{ detail.tasktimeout > 0 ? detail.tasktimeout + ' 秒' : '不限' }}</el-descriptions-item>
			<el-descriptions-item label="计划执行时间">
				<span v-if="detail.taskscheduletime">{{ formatTime(detail.taskscheduletime) }}</span>
				<span v-else class="muted">立即执行</span>
			</el-descriptions-item>
			<el-descriptions-item label="开始时间">
				<span v-if="detail.taskstarttime">{{ formatTime(detail.taskstarttime) }}</span>
				<span v-else class="muted">—</span>
			</el-descriptions-item>
			<el-descriptions-item label="完成时间">
				<span v-if="detail.taskfinishtime">{{ formatTime(detail.taskfinishtime) }}</span>
				<span v-else class="muted">—</span>
			</el-descriptions-item>
			<el-descriptions-item label="任务参数" :span="2">
				<pre class="codeBlock">{{ JSON.stringify(detail.taskpayload, null, 2) }}</pre>
			</el-descriptions-item>
			<el-descriptions-item v-if="detail.taskinfo" label="处理信息" :span="2">
				<pre class="codeBlock">{{ detail.taskinfo }}</pre>
			</el-descriptions-item>
		</el-descriptions>
		<template #footer>
			<el-button @click="showDetailPage = false">关闭</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.muted {
	color: var(--el-text-color-placeholder);
}
.codeBlock {
	background: var(--el-fill-color-light);
	padding: 10px;
	border-radius: 4px;
	font-size: 12px;
	margin: 0;
	max-height: 140px;
	overflow: auto;
	white-space: pre-wrap;
	word-break: break-all;
}
</style>
<script>
import taskApi from '@/framework/api/admin/task.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'task/Queue',
	tableColumnDefs: [
		{ key: 'taskid', label: 'ID' },
		{ key: 'taskname', label: '任务名称' },
		{ key: 'col3', label: '任务类型' },
		{ key: 'col4', label: '任务状态' },
		{ key: 'col5', label: '执行结果' },
		{ key: 'taskattempts', label: '重试次数' },
		{ key: 'col7', label: '计划执行时间' },
		{ key: 'col8', label: '开始时间', defaultHidden: true },
		{ key: 'col9', label: '完成时间', defaultHidden: true }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 15, total: 0 },
			showDetailPage: false,
			detail: {},
		}
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		formatTime: function (ts) {
			if (!ts) return '';
			const d = new Date(ts * 1000);
			const pad = n => String(n).padStart(2, '0');
			return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
		},
		getData: async function () {
			await this.execute(
				async () => {
					const data = await taskApi.getTaskList({
						page: this.page.current,
						limit: this.page.limit,
						search: this.search
					});
					this.page.total = data.total;
					this.page.limit = data.limit;
					this.dataSource = data.data;
				}, null, null
			);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		showDetail: async function (row) {
			this.detail = await taskApi.getTaskDetail(row.taskid);
			this.showDetailPage = true;
		},
		delTask: function (id) {
			this.confirmDelete(async () => {
				await taskApi.delTask(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		retryTask: function (taskid) {
			this.confirmOperate('确定要重试这个任务吗？', async () => {
				await taskApi.retryTask(taskid);
			}, this.getData);
		},
	}
}
</script>
