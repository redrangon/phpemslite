<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="计划名称">
					<el-input v-model="search.tsname" clearable placeholder="请输入计划名称" class="w200" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="任务类型">
					<el-select v-model="search.tstype" clearable placeholder="全部类型" class="w120">
						<el-option value="default" label="默认" />
						<el-option value="report" label="报表" />
						<el-option value="email" label="邮件" />
						<el-option value="payment" label="支付" />
					</el-select>
				</el-form-item>
				<el-form-item label="启用状态">
					<el-select v-model="search.tsenabled" clearable placeholder="全部" class="w110">
						<el-option :value="1" label="已启用" />
						<el-option :value="0" label="已停用" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">
			立即执行和定时执行的一次性任务将直接加入任务队列中，循环任务将加入计划任务中。
		</div>
		<div class="tableToolbar">
			<el-button type="primary" @click="openAdd">添加任务计划</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="tsid" stripe @selection-change="selectedKeys = $event.map(i => i.tsid)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column v-if="colVisible('tsid')" prop="tsid" label="ID" width="60" />
			<el-table-column v-if="colVisible('tsname')" prop="tsname" label="计划名称" min-width="160" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col3')" label="任务类型" width="90">
				<template #default="{ row }">
					<el-tag v-if="row.tstype === 'report'" type="primary">报表</el-tag>
					<el-tag v-else-if="row.tstype === 'email'" type="warning">邮件</el-tag>
					<el-tag v-else-if="row.tstype === 'payment'" type="success">支付</el-tag>
					<el-tag v-else type="info">默认</el-tag>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col4')" label="优先级" width="160">
				<template #default="{ row }">
					<el-progress :percentage="Math.min(row.tspriority * 10, 100)" :stroke-width="8"
						:color="row.tspriority >= 8 ? '#f56c6c' : row.tspriority >= 5 ? '#e6a23c' : '#1e9fff'" />
					<span class="priorityText">{{ row.tspriority }}/10</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col5')" label="Cron 表达式" width="150">
				<template #default="{ row }">
					<code class="cronCode">{{ row.tsloop }}</code>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('tstimes')" prop="tstimes" label="执行次数" width="80" />
			<el-table-column v-if="colVisible('col7')" label="启用状态" width="100">
				<template #default="{ row }">
					<el-tag :type="row.tsenabled === 1 ? 'success' : 'info'">{{ row.tsenabled === 1 ? '开启' : '关闭' }}</el-tag>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col8')" label="上次执行" width="160">
				<template #default="{ row }">
					<span v-if="row.tslastrun">{{ formatTime(row.tslastrun) }}</span>
					<span v-else class="muted">从未执行</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col9')" label="下次执行" width="160">
				<template #default="{ row }">
					<span v-if="row.tsnextrun">{{ formatTime(row.tsnextrun) }}</span>
					<span v-else class="muted">待计算</span>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="110" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delSchedule(row.tsid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delSchedule()">删除选中</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加任务计划" width="700px" top="6vh" destroy-on-close>
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="120px">
			<el-form-item label="计划名称" prop="tsname">
				<el-input v-model="model.tsname" placeholder="请输入计划名称" />
			</el-form-item>
			<el-form-item label="计划描述" prop="tsdescribe">
				<el-input v-model="model.tsdescribe" type="textarea" :rows="2" placeholder="请描述该计划的任务内容和目标" />
			</el-form-item>
			<el-form-item label="任务类名" prop="tsclass">
				<el-select v-model="model.tsclass" placeholder="请选择任务类名" class="w-full">
					<el-option v-for="event in events" :key="event.class" :value="event.class" :label="event.name" />
				</el-select>
			</el-form-item>
			<el-form-item label="任务类型" prop="tstype">
				<el-select v-model="model.tstype" placeholder="请选择任务类型" class="w-full">
					<el-option value="default" label="默认" />
					<el-option value="report" label="报表" />
					<el-option value="email" label="邮件" />
					<el-option value="payment" label="支付" />
				</el-select>
			</el-form-item>
			<el-form-item label="优先级" prop="tspriority">
				<el-slider v-model="model.tspriority" :min="1" :max="10" :step="1" show-input />
			</el-form-item>
			<el-form-item label="执行类型" prop="tsexetype">
				<el-radio-group v-model="model.tsexetype">
					<el-radio :value="1">立即执行</el-radio>
					<el-radio :value="2">定时执行</el-radio>
					<el-radio :value="3">循环任务</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item v-if="model.tsexetype === 2" label="执行时间" prop="tsloop">
				<el-date-picker v-model="model.tsloop" type="datetime" placeholder="选择时间"
					value-format="YYYY-MM-DD HH:mm:ss" class="w-full" />
			</el-form-item>
			<el-form-item v-if="model.tsexetype === 3" label="Cron 表达式" prop="tsloop">
				<el-input v-model="model.tsloop" placeholder="如: 0 0 * * * (每天凌晨)" />
			</el-form-item>
			<el-form-item label="失败重试" prop="tsattempts">
				<el-input-number v-model="model.tsattempts" :min="0" :max="10" />
			</el-form-item>
			<el-form-item v-if="model.tsexetype === 3" label="启用状态" prop="tsenabled">
				<el-radio-group v-model="model.tsenabled">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">启用</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="类参数" prop="tspayload">
				<el-input v-model="model.tspayload" type="textarea" :rows="3" placeholder="请输入JSON格式的类参数" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改任务计划" width="700px" top="6vh" destroy-on-close>
		<el-form ref="modifyPageFrom" :model="modify" :rules="rules" label-width="120px">
			<el-form-item label="计划名称" prop="tsname">
				<el-input v-model="modify.tsname" placeholder="请输入计划名称" />
			</el-form-item>
			<el-form-item label="计划描述" prop="tsdescribe">
				<el-input v-model="modify.tsdescribe" type="textarea" :rows="2" placeholder="请描述该计划的任务内容和目标" />
			</el-form-item>
			<el-form-item label="任务类名" prop="tsclass">
				<el-select v-model="modify.tsclass" placeholder="请选择任务类名" class="w-full">
					<el-option v-for="event in events" :key="event.class" :value="event.class" :label="event.name" />
				</el-select>
			</el-form-item>
			<el-form-item label="任务类型" prop="tstype">
				<el-select v-model="modify.tstype" placeholder="请选择任务类型" class="w-full">
					<el-option value="default" label="默认" />
					<el-option value="report" label="报表" />
					<el-option value="email" label="邮件" />
					<el-option value="payment" label="支付" />
				</el-select>
			</el-form-item>
			<el-form-item label="优先级" prop="tspriority">
				<el-slider v-model="modify.tspriority" :min="1" :max="10" :step="1" show-input />
			</el-form-item>
			<el-form-item label="Cron 表达式" prop="tsloop">
				<el-input v-model="modify.tsloop" placeholder="如: 0 0 * * * (每天凌晨)" />
			</el-form-item>
			<el-form-item label="失败重试" prop="tsattempts">
				<el-input-number v-model="modify.tsattempts" :min="0" :max="10" />
			</el-form-item>
			<el-form-item label="启用状态" prop="tsenabled">
				<el-radio-group v-model="modify.tsenabled">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">启用</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="类参数" prop="tspayload">
				<el-input v-model="modify.tspayload" type="textarea" :rows="3" placeholder="请输入JSON格式的类参数" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	margin-bottom: 14px;
	color: var(--el-text-color-regular);
}
.priorityText {
	margin-left: 8px;
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.cronCode {
	background: var(--el-fill-color-light);
	padding: 2px 6px;
	border-radius: 3px;
	font-size: 12px;
}
.muted {
	color: var(--el-text-color-placeholder);
}
</style>
<script>
import taskApi from '@/framework/api/admin/task.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

const emptyModel = () => ({
	tsname: '',
	tsdescribe: '',
	tsclass: '',
	tstype: 'default',
	tspriority: 5,
	tsloop: '',
	tsexetype: 1,
	tsattempts: 3,
	tsenabled: 1,
	tspayload: '',
});

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'task/Schedule',
	tableColumnDefs: [
		{ key: 'tsid', label: 'ID' },
		{ key: 'tsname', label: '计划名称' },
		{ key: 'col3', label: '任务类型' },
		{ key: 'col4', label: '优先级' },
		{ key: 'col5', label: 'Cron 表达式' },
		{ key: 'tstimes', label: '执行次数' },
		{ key: 'col7', label: '启用状态' },
		{ key: 'col8', label: '上次执行', defaultHidden: true },
		{ key: 'col9', label: '下次执行', defaultHidden: true }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			events: [],
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 10, total: 0 },
			showAddPage: false,
			showModifyPage: false,
			model: emptyModel(),
			modify: {},
			rules: {
				tsname: [{ required: true, message: '请输入计划名称', trigger: 'blur' }],
				tstype: [{ required: true, message: '请选择任务类型', trigger: 'change' }],
				tspriority: [{ required: true, message: '请设置优先级', trigger: 'change' }],
				tsexetype: [{ required: true, message: '请选择执行类型', trigger: 'change' }],
				tsloop: [{ required: true, message: '请填写执行时间或 Cron 表达式', trigger: 'change' }],
			},
		}
	},
	async mounted() {
		await this.getEventList();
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
					const data = await taskApi.getScheduleList({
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
		getEventList: async function () {
			try {
				this.events = await taskApi.getEventList();
			} catch (e) {
				this.events = [];
			}
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		openAdd() {
			this.model = emptyModel();
			this.showAddPage = true;
		},
		showModify: function (row) {
			this.modify = JSON.parse(JSON.stringify(row));
			this.showModifyPage = true;
		},
		delSchedule: function (id) {
			this.confirmDelete(async () => {
				await taskApi.delSchedule(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		submitAdd() {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				this.addSchedule();
			});
		},
		submitModify() {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				this.modifySchedule();
			});
		},
		addSchedule: function () {
			this.base(async () => {
				await taskApi.addSchedule(this.model);
				this.model = emptyModel();
			});
		},
		modifySchedule: function () {
			this.base(async () => {
				await taskApi.modifySchedule(this.modify);
			});
		}
	}
}
</script>

