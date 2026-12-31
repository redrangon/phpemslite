<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="订单号">
					<el-input v-model="search.ordersn" clearable class="w180" placeholder="请输入订单号" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="通行证ID">
					<el-input v-model="search.orderpassport" clearable class="w180" placeholder="请输入通行证ID" @keyup.enter="getData" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">
			<p>已支付状态的订单不能被取消和删除。手动支付的订单，程序不做逻辑操作，请管理员自行为用户开通培训。</p>
		</div>
		<div class="tableToolbar">
			<span class="tableTitle">订单管理</span>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="ordersn" @selection-change="selectedKeys = $event.map(i => i.ordersn)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column v-if="colVisible('ordersn')" prop="ordersn" label="订单号" width="200" />
			<el-table-column v-if="colVisible('ordertitle')" prop="ordertitle" label="订单信息" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('orderpassport')" prop="orderpassport" label="通行证ID/用户名" width="200" show-overflow-tooltip />
			<el-table-column v-if="colVisible('orderprice')" prop="orderprice" label="订单金额" width="120" />
			<el-table-column v-if="colVisible('ordercreatetime')" prop="ordercreatetime" label="下单时间" width="160" />
			<el-table-column v-if="colVisible('orderpaytime')" prop="orderpaytime" label="支付时间" width="160" />
			<el-table-column v-if="colVisible('col7')" label="支付方式" width="100">
				<template #default="{ row }">
					<template v-if="row.orderstatus === 2">
						<el-tag v-if="row.orderpaytype === 'alipay'" type="success">支付宝</el-tag>
						<el-tag v-else-if="row.orderpaytype === 'wechat'" type="warning">微信</el-tag>
						<el-tag v-else type="info">线下</el-tag>
					</template>
					<span v-else class="muted">未支付</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col8')" label="订单状态" width="100">
				<template #default="{ row }">
					<el-tag v-if="row.orderstatus === 2" type="success">已支付</el-tag>
					<el-tag v-else-if="row.orderstatus === 1" type="warning">待支付</el-tag>
					<el-tag v-else-if="row.orderstatus === 99" type="info">已取消</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="120" fixed="right">
				<template #default="{ row }">
					<div v-if="row.orderstatus === 1">
						<el-button link type="primary" size="small" @click="payMent(row.ordersn)">确认</el-button>
						<el-button link type="danger" size="small" @click="cancelOrder(row.ordersn)">取消</el-button>
					</div>
					<div v-else-if="row.orderstatus === 2">
						<el-button link type="info" size="small" disabled>已付款</el-button>
					</div>
					<div v-else-if="row.orderstatus === 99">
						<el-button link type="danger" size="small" @click="delOrder(row.ordersn)">删除</el-button>
					</div>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button :disabled="selectedKeys.length < 1" type="primary" @click="payMent()">已付款</el-button>
				<el-button :disabled="selectedKeys.length < 1" type="primary" @click="cancelOrder()">取消订单</el-button>
				<el-button :disabled="selectedKeys.length < 1" type="danger" @click="delOrder()">删除订单</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>
</template>
<script>
import tradeApi from '@/framework/api/admin/trade.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'trade/Order',
	tableColumnDefs: [
		{ key: 'ordersn', label: '订单号' },
		{ key: 'ordertitle', label: '订单信息' },
		{ key: 'orderpassport', label: '通行证ID/用户名' },
		{ key: 'orderprice', label: '订单金额' },
		{ key: 'ordercreatetime', label: '下单时间' },
		{ key: 'orderpaytime', label: '支付时间', defaultHidden: true },
		{ key: 'col7', label: '支付方式' },
		{ key: 'col8', label: '订单状态' }
	],
	components: { ColumnSetting },
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			selectedKeys: [],
			page: {
				limit: 20,
				current: 1,
				total: 0
			},
			search: {},
		}
	},
	async mounted() {
		await this.getData()
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await tradeApi.getOrderList({
					search: this.search,
					limit: this.page.limit,
					page: this.page.current
				})
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null);
		},
		changeSize: function () {
			this.page.current = 1
			this.getData()
		},
		delOrder: function (orderSn) {
			this.confirmOperate('确定要删除订单吗？', async () => {
				let ids = this.selectedKeys;
				if (orderSn) {
					ids = [orderSn]
				}
				await tradeApi.deleteOrder(ids);
			}, this.getData)
		},
		cancelOrder: function (orderSn) {
			this.confirmOperate('确定要取消订单吗？', async () => {
				let ids = this.selectedKeys;
				if (orderSn) {
					ids = [orderSn]
				}
				await tradeApi.cancelOrder(ids);
			}, this.getData)
		},
		payMent: function (orderSn) {
			this.confirmOperate('确定要设置为已支付吗？', async () => {
				let ids = this.selectedKeys;
				if (orderSn) {
					ids = [orderSn]
				}
				await tradeApi.payOrder(ids);
			}, this.getData)
		},
	}
}
</script>
<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-warning-light-5);
	background: var(--el-color-warning-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	margin-bottom: 14px;
	color: var(--el-text-color-regular);
}
.quoteBlock p {
	margin: 0;
}
.tableTitle {
	font-weight: 600;
	color: var(--el-text-color-primary);
}
.muted {
	color: var(--el-text-color-placeholder);
}
</style>