<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="通行证ID">
					<el-input v-model="search.ehpassport" clearable class="w180" placeholder="请输入通行证ID" />
				</el-form-item>
				<el-form-item label="考试分数">
					<el-input-number v-model="search.minscore" :max="100" :min="0" :step="10" controls-position="right" class="w110" />
					<span style="margin:0 6px">-</span>
					<el-input-number v-model="search.maxscore" :max="100" :min="0" :step="10" controls-position="right" class="w110" />
				</el-form-item>
				<el-form-item label="考试类型">
					<el-select v-model="search.ehtype" clearable placeholder="请选择考试类型" class="w140">
						<el-option :value="1" label="模拟考试" />
						<el-option :value="2" label="正式考试" />
					</el-select>
				</el-form-item>
				<el-form-item label="考试时间">
					<el-date-picker v-model="search.range" type="daterange" value-format="YYYY-MM-DD" range-separator="至"
						start-placeholder="开始日期" end-placeholder="结束日期" class="w260" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div class="tableTitle">
			<span>{{ basic.basic }} 成绩统计</span>
			<el-space>
				<el-button type="primary" @click="exportScore">导出成绩</el-button>
				<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
					@update:model-value="setVisible" @reset="resetColumns" />
			</el-space>
		</div>
		<el-table :data="dataSource" row-key="ehid" class="w-full">
			<el-table-column v-if="colVisible('ehid')" prop="ehid" label="ID" width="56" />
			<el-table-column v-if="colVisible('mname')" prop="mname" label="姓名" width="80" show-overflow-tooltip />
			<el-table-column v-if="colVisible('ehpassport')" prop="ehpassport" label="通行证ID" min-width="110" show-overflow-tooltip />
			<el-table-column v-if="colVisible('ehscore')" prop="ehscore" label="分数" width="70" />
			<el-table-column v-if="colVisible('ehexam')" prop="ehexam" label="考试名称" min-width="120" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col6')" label="类型" width="80">
				<template #default="{ row }">
					<span v-if="row.ehtype === 2">正式考试</span>
					<span v-else>模拟考试</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('ehstarttime')" prop="ehstarttime" label="考试时间" width="155" />
			<el-table-column v-if="colVisible('col8')" label="考试用时" width="80">
				<template #default="{ row }">{{ Math.floor(row.ehtime / 60) }}分{{ row.ehtime % 60 }}秒</template>
			</el-table-column>
			<el-table-column label="操作" width="190" fixed="right">
				<template #default="{ row }">
					<el-button v-if="!$route.path.startsWith('/desktop/teach')" type="primary" link @click="readPaper(row.ehid)">阅卷</el-button>
					<el-button v-if="!$route.path.startsWith('/desktop/teach') && row.ehneedresit !== 1" type="danger" link @click="resitPage(row.ehid)">撤销</el-button>
					<el-button v-if="row.ehneedresit === 1" type="primary" link @click="showLog(row.ehid)">日志</el-button>
					<el-button v-else type="primary" link @click="showFace(row.ehid)">照片</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showLogsPage" title="操作日志" width="800px">
		<el-table :data="logSource" row-key="ehlid" class="w-full">
			<el-table-column prop="ehlid" label="ID" width="70" />
			<el-table-column prop="ehlusername" label="操作人" width="140" show-overflow-tooltip />
			<el-table-column label="操作类型" width="150">
				<template #default="{ row }">
					<span v-if="row.ehltype === 1" style="color:#f56c6c">撤销成绩</span>
					<span v-else-if="row.ehltype === 2" style="color:#f56c6c">撤销主观题评分</span>
					<span v-else>未知操作</span>
				</template>
			</el-table-column>
			<el-table-column prop="ehlinfo" label="操作原因" min-width="180" show-overflow-tooltip />
			<el-table-column prop="ehltime" label="操作时间" width="170" />
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next" :total="logPage.total"
				v-model:current-page="logPage.current" v-model:page-size="logPage.limit"
				:page-sizes="[20, 50, 100]" @current-change="getLogData" @size-change="getLogData" />
		</div>
	</el-dialog>

	<el-dialog v-model="showResitPage" title="撤销成绩" width="700px">
		<el-form ref="resitPageForm" :model="resit" :rules="resitRules" label-width="100px">
			<el-form-item label="撤销原因" prop="reason">
				<el-input v-model="resit.reason" type="textarea" :rows="4" placeholder="请输入撤销原因" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showResitPage = false">关闭</el-button>
			<el-button type="primary" @click="submitResit">提交</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showFacePage" title="查看详情" width="800px">
		<el-descriptions :column="2" border>
			<el-descriptions-item label="姓名">{{ face.pmname }}</el-descriptions-item>
			<el-descriptions-item label="学号">{{ face.pmpassport }}</el-descriptions-item>
			<el-descriptions-item label="抽卷IP">{{ face.ehstartip }}</el-descriptions-item>
			<el-descriptions-item label="交卷IP">{{ face.ehendip }}</el-descriptions-item>
			<el-descriptions-item label="抽卷设备">{{ face.ehstartclient }}</el-descriptions-item>
			<el-descriptions-item label="交卷设备">{{ face.ehendclient }}</el-descriptions-item>
			<el-descriptions-item label="证件照">
				<el-image v-if="face.pmphoto" :src="face.pmphoto" :preview-src-list="[face.pmphoto]"
					fit="contain" style="width:90px;height:110px" />
				<span v-else>无</span>
			</el-descriptions-item>
		</el-descriptions>
		<div class="faceGrid" v-if="face.ehfaces && face.ehfaces.length">
			<el-image v-for="(img, iid) in face.ehfaces" :key="iid" :src="img" :preview-src-list="face.ehfaces"
				:initial-index="iid" fit="cover" class="faceImg" />
		</div>
		<el-empty v-else description="本次考试未采集到抓拍照片" :image-size="80" />
	</el-dialog>
</template>
<style scoped>
.faceGrid {
	display: grid;
	grid-template-columns: repeat(4, 1fr);
	gap: 10px;
	margin-top: 16px;
	max-height: 40vh;
	overflow-y: auto;
}
.faceImg {
	width: 100%;
	height: 120px;
	border-radius: 3px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { ElMessage } from 'element-plus';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/ExamScore',
	tableColumnDefs: [
		{ key: 'ehid', label: 'ID' },
		{ key: 'mname', label: '姓名' },
		{ key: 'ehpassport', label: '通行证ID' },
		{ key: 'ehscore', label: '分数' },
		{ key: 'ehexam', label: '考试名称' },
		{ key: 'col6', label: '类型' },
		{ key: 'ehstarttime', label: '考试时间' },
		{ key: 'col8', label: '考试用时', defaultHidden: true }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			logSource: [],
			basic: {},
			face: {},
			page: {
				limit: 20,
				current: 1,
				total: 0
			},
			logPage: {
				limit: 20,
				current: 1,
				total: 0
			},
			search: {},
			basicId: 0,
			logEhId: 0,
			showFacePage: false,
			showResitPage: false,
			showLogsPage: false,
			resit: {
				reason: '',
				ehId: 0
			},
			resitRules: {
				reason: [{ required: true, message: '请输入撤销原因', trigger: 'blur' }]
			}
		}
	},
	async mounted() {
		this.basicId = this.$route.params.basicid;
		this.basic = await examApi.getBasic(this.basicId);
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamHistoryList({
					search: {
						...this.search,
						ehstatus: 1
					},
					basicId: this.basicId,
					limit: this.page.limit,
					page: this.page.current
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null);
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		getLogData: async function () {
			await this.execute(async () => {
				const data = await examApi.getExamHistoryLog(this.logEhId);
				this.logSource = data.data;
				this.logPage.current = data.page;
				this.logPage.limit = data.limit;
				this.logPage.total = data.total;
			}, null, null);
		},
		resitPage: function (ehId) {
			this.resit = { reason: '', ehId: ehId };
			this.showResitPage = true;
		},
		submitResit: function () {
			this.$refs.resitPageForm.validate(async (valid) => {
				if (!valid) return;
				this.showResitPage = false;
				await this.base(async () => {
					await examApi.delExamHistory(this.resit);
				});
				await this.getData();
			});
		},
		showLog: async function (ehId) {
			this.logEhId = ehId;
			await this.getLogData();
			this.showLogsPage = true;
		},
		showFace: async function (ehId) {
			try {
				this.face = await examApi.getExamHistoryFace(ehId);
				this.showFacePage = true;
			} catch (e) {
				ElMessage.warning('未获取到该场考试的抓拍信息');
			}
		},
		readPaper: function (ehId) {
			this.$router.push('/desktop/master/exam/view/' + ehId);
		},
		exportScore: async function () {
			await this.execute(async () => {
				const data = await examApi.exportExamHistory({
					search: this.search,
					basicId: this.basicId,
				});
				const a = document.createElement("a");
				a.download = "data.xlsx";
				const blob = new Blob([data]);
				const downloadURL = (window.URL || window.webkitURL).createObjectURL(blob);
				a.href = downloadURL;
				a.click();
				URL.revokeObjectURL(downloadURL);
			}, null, null);
		}
	}
}
</script>