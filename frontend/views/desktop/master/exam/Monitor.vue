<template>
	<el-card shadow="never" class="pagecontent">
		<el-alert type="info" :closable="false" show-icon title="本界面仅显示正在考试的正式考试会话" style="margin-bottom:12px" />
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="学号">
					<el-input v-model="search.passport" placeholder="请输入学号" clearable class="w180" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" row-key="esid" class="w-full">
			<el-table-column prop="esid" label="ID" width="70" />
			<el-table-column prop="examsession" label="试卷名称" min-width="160" show-overflow-tooltip />
			<el-table-column prop="examsessionpassport" label="考生考号" width="150" show-overflow-tooltip />
			<el-table-column prop="examsessionstarttime" label="开考时间" width="150" />
			<el-table-column prop="examsessionip" label="IP" width="110" />
			<el-table-column prop="examsessionclient" label="客户端环境" width="160" show-overflow-tooltip />
			<el-table-column label="操作" width="180" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="forceSubmitPaper(row.examsessionid)">强制交卷</el-button>
					<el-button type="danger" link @click="delExamSession">删除试卷</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>
</template>
<style scoped></style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import { ElMessage } from 'element-plus';
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			basicId: 0,
			page: {
				limit: 20,
				current: 1,
				total: 0
			},
			search: {}
		}
	},
	async mounted() {
		this.basicId = this.$route.params.basicid;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getBasicMonitorList({
					basicId: this.basicId,
					limit: this.page.limit,
					page: this.page.current,
					search: this.search,
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null)
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		forceSubmitPaper: function (examSessionId) {
			this.confirmOperate('强制收卷可能导致分数偏低，确定要收卷吗？', async () => {
				await examApi.forceSavePaper(examSessionId);
			}, this.getData)
		},
		delExamSession: function () {
			ElMessage.warning('稳定起见暂不开放');
		}
	}
}
</script>