<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="试题ID">
					<el-input v-model="search.fbquestionid" placeholder="请输入试题ID" clearable class="w160" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar isRight">
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="fbid" class="w-full" @selection-change="onSelect">
			<el-table-column type="selection" width="48" fixed="left" />
			<el-table-column v-if="colVisible('fbid')" prop="fbid" label="ID" width="70" />
			<el-table-column v-if="colVisible('fbquestionid')" prop="fbquestionid" label="试题ID" width="65" />
			<el-table-column v-if="colVisible('fbtype')" prop="fbtype" label="反馈类型" width="85" />
			<el-table-column v-if="colVisible('fbcontent')" prop="fbcontent" label="反馈内容" min-width="140" show-overflow-tooltip />
			<el-table-column v-if="colVisible('fbtime')" prop="fbtime" label="反馈时间" width="140" />
			<el-table-column v-if="colVisible('fbdoneuserid')" prop="fbdoneuserid" label="处理人ID" width="70" />
			<el-table-column v-if="colVisible('fbdonetime')" prop="fbdonetime" label="处理时间" width="140" />
			<el-table-column label="操作" width="180" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showQuestion(row.fbquestionid)">试题</el-button>
					<el-button type="primary" link v-if="row.fbstatus === 0" @click="signFeedback(row.fbid)">办结</el-button>
					<el-button type="danger" link @click="delFeedback(row.fbid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" @click="signFeedback()" :disabled="selectedKeys.length < 1">标记办结</el-button>
			<el-button type="danger" @click="delFeedback()" :disabled="selectedKeys.length < 1">删除选中数据</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>
</template>
<style scoped></style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import { ElMessage } from 'element-plus';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/FeedBack',
	tableColumnDefs: [
		{ key: 'fbid', label: 'ID' },
		{ key: 'fbquestionid', label: '试题ID' },
		{ key: 'fbtype', label: '反馈类型' },
		{ key: 'fbcontent', label: '反馈内容' },
		{ key: 'fbtime', label: '反馈时间' },
		{ key: 'fbdoneuserid', label: '处理人ID' },
		{ key: 'fbdonetime', label: '处理时间' }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			questionTypes: {}
		}
	},
	async mounted() {
		await this.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		onSelect: function (rows) {
			this.selectedKeys = rows.map(r => r.fbid);
		},
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getFeedBackList({
					search: this.search,
					page: this.page.current,
					limit: this.page.limit
				});
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null, null)
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		showQuestion: async function (id) {
			try {
				const data = await examApi.getQuestion(id);
				if (data.questionparent > 0) this.$router.push('/desktop/master/exam/rowsquestions/' + data.questionparent);
				else this.$router.push({ path: '/desktop/master/exam/questions', query: { questionid: id } });
			} catch (e) {
				ElMessage.warning('未找到该试题');
			}
		},
		delFeedback: function (id) {
			this.confirmDelete(async () => {
				let ids = this.selectedKeys;
				if (id) {
					ids = [id];
				}
				await examApi.delFeedback(ids);
				await this.getData();
			});
		},
		signFeedback: function (id) {
			this.confirmOperate('确定已经处理完成了吗？', async () => {
				let ids = this.selectedKeys;
				if (id) {
					ids = [id];
				}
				await examApi.signFeedback(ids);
				await this.getData();
			});
		}
	}
}
</script>