<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="我的订单" name="1">
					<el-table :data="orders" border stripe class="w-full">
						<el-table-column prop="ordersn" label="订单号" width="210" show-overflow-tooltip></el-table-column>
						<el-table-column prop="ordertitle" label="订单信息" min-width="240" show-overflow-tooltip></el-table-column>
						<el-table-column prop="orderprice" label="订单金额" width="110" align="center"></el-table-column>
						<el-table-column prop="ordercreatetime" label="下单时间" width="180"></el-table-column>
						<el-table-column label="订单状态" width="110" align="center">
							<template #default="{ row }">
								<el-tag v-if="row.orderstatus === 1" type="warning">待支付</el-tag>
								<el-tag v-else-if="row.orderstatus === 2" type="success">已支付</el-tag>
								<el-tag v-else-if="row.orderstatus === 99" type="info">已取消</el-tag>
								<el-tag v-else type="danger">未知状态</el-tag>
							</template>
						</el-table-column>
						<el-table-column label="操作" width="170" fixed="right">
							<template #default="{ row }">
								<template v-if="row.orderstatus === 1">
									<el-button type="primary" size="small" @click="payOrder(row.ordersn)">支付</el-button>
									<el-button type="danger" size="small" @click="cancelOrder(row.ordersn)">取消</el-button>
								</template>
								<el-button v-else-if="row.orderstatus === 2" type="success" size="small" plain disabled>已支付</el-button>
							</template>
						</el-table-column>
						<template #empty>
							<el-empty description="暂无订单"></el-empty>
						</template>
					</el-table>
					<div class="pagerBox" v-if="page.total > page.limit">
						<el-pagination
							background
							layout="total, prev, pager, next, sizes, jumper"
							:total="page.total"
							:current-page="page.current"
							:page-size="page.limit"
							:page-sizes="[10, 20, 50, 100]"
							@current-change="pageChange"
							@size-change="sizeChange"
						></el-pagination>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>
	</div>
</template>
<script>
import tradeApi from '@/framework/api/trade.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	data() {
		return {
			orders: [],
			tabCurrent: '1',
			page: { current: 1, total: 0, limit: 10 }
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await tradeApi.getMyOrders({
					page: this.page.current,
					limit: this.page.limit
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.orders = data.data;
			}, null, null);
		},
		cancelOrder: function (orderSn) {
			this.confirmOperate('确定要取消该订单吗？', async () => {
				await tradeApi.cancelOrder(orderSn);
				await this.getData();
			});
		},
		payOrder: function (orderSn) {
			this.$router.push('/desktop/home/core/pay/' + orderSn);
		},
		pageChange: function (current) {
			this.page.current = current;
			this.getData();
		},
		sizeChange: function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.pagerBox {
	display: flex;
	justify-content: flex-end;
	padding: 16px 0 4px;
}
</style>