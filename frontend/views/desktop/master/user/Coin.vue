<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="起止时间">
					<el-date-picker v-model="search.range" type="daterange" range-separator="至"
						start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">
			请注意，充值记录将以负值积分展示。
		</div>
		<div class="tableToolbar">
			<el-button type="primary" @click="rechargeDialog = true">积分充值</el-button>
		</div>
		<el-table :data="expenses" row-key="ueid" stripe @selection-change="selectedKeys = $event.map(i => i.ueid)">
			<el-table-column type="selection" width="55" />
			<el-table-column prop="ueid" label="流水号" width="80" />
			<el-table-column prop="uedescribe" label="消费记录" min-width="220" show-overflow-tooltip />
			<el-table-column prop="ueamount" label="消费积分" width="100" />
			<el-table-column prop="uetime" label="消费时间" width="170" />
		</el-table>
		<div class="tablefooter">
			<span></span>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="rechargeDialog" title="积分充值" width="800px" top="10vh">
		<div class="rechargeTitle">选择充值额度</div>
		<div class="rechargeGrid">
			<button v-for="item in coins" :key="item"
				:class="['recharge-option', rechargeValue === item ? 'active' : '']"
				@click="rechargeValue = item">
				<div class="rechargeNum">{{ item }}</div>
				<div class="rechargeUnit">积分</div>
			</button>
		</div>
		<template #footer>
			<el-button @click="rechargeDialog = false">取消</el-button>
			<el-button type="primary" @click="handleRecharge">充值</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-warning-light-5);
	background: var(--el-color-warning-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	margin-bottom: 14px;
	color: var(--el-text-color-regular);
}
.rechargeTitle {
	text-align: center;
	font-size: 16px;
	font-weight: 600;
	margin-bottom: 24px;
	color: var(--el-text-color-primary);
}
.rechargeGrid {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 15px;
}
.recharge-option {
	padding: 20px;
	border: 2px solid var(--el-border-color-lighter);
	border-radius: 8px;
	background: var(--el-bg-color);
	cursor: pointer;
	transition: all 0.3s;
}
.recharge-option:hover,
.recharge-option.active {
	border-color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
}
.rechargeNum {
	font-size: 24px;
	font-weight: bold;
	color: var(--el-text-color-primary);
}
.rechargeUnit {
	font-size: 12px;
	color: var(--el-text-color-placeholder);
}
</style>
<script>
import userApi from '@/framework/api/admin/user.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			selectedKeys: [],
			expenses: [],
			page: { current: 1, total: 1, limit: 10 },
			search: {},
			rechargeDialog: false,
			coins: [10, 50, 100, 200, 500, 1000],
			rechargeValue: 10,
			passport: '',
		}
	},
	async mounted() {
		this.passport = this.$route.params.passport;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await userApi.getUserExpenseList({
					limit: this.page.limit,
					page: this.page.current,
					passport: this.passport,
					search: this.search
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.expenses = data.data;
			}, null, null)
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		handleRecharge: async function () {
			await this.execute(async () => {
				this.rechargeDialog = false;
				await userApi.recharge(this.passport, this.rechargeValue);
				await this.getData();
			}, ['充值成功', '充值失败']);
		},
	}
}
</script>