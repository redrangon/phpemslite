<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="订单支付" name="1">
					<el-table :data="orderRows" border class="w-full">
						<el-table-column prop="ordersn" label="订单号" min-width="200" show-overflow-tooltip></el-table-column>
						<el-table-column prop="ordertitle" label="订单信息" min-width="220" show-overflow-tooltip></el-table-column>
						<el-table-column prop="orderprice" label="订单金额" width="110" align="center"></el-table-column>
						<el-table-column prop="ordercreatetime" label="下单时间" width="180"></el-table-column>
						<el-table-column label="支付状态" width="110" align="center">
							<template #default="{ row }">
								<el-tag v-if="row.orderstatus === 1" type="warning">待支付</el-tag>
								<el-tag v-else-if="row.orderstatus === 2" type="success">已支付</el-tag>
								<el-tag v-else-if="row.orderstatus === 99" type="info">已取消</el-tag>
								<span v-else>-</span>
							</template>
						</el-table-column>
					</el-table>

					<div class="payAction" v-if="order.orderstatus === 1">
						<el-button type="success" size="large" @click="wechatPay()" v-if="payInfo.wechatPay">
							<el-icon><ChatDotRound /></el-icon><span>微信支付</span>
						</el-button>
						<el-button type="primary" size="large" @click="aliPay()" v-if="payInfo.aliPay">
							<el-icon><Wallet /></el-icon><span>支付宝支付</span>
						</el-button>
					</div>
					<el-alert v-else-if="order.orderstatus === 2" type="success" :closable="false" show-icon title="该订单已支付完成" style="margin-top:16px"></el-alert>
					<el-alert v-else-if="order.orderstatus === 99" type="info" :closable="false" show-icon title="该订单已取消" style="margin-top:16px"></el-alert>
				</el-tab-pane>
			</el-tabs>
		</el-card>

		<el-dialog v-model="showCodePage" title="支付二维码" width="400px">
			<div class="codeBox">
				<img :src="paycode" v-if="paycode" class="codeImg" />
				<div v-else class="codeTip">{{ result && result.return_msg ? result.return_msg : '二维码获取中…' }}</div>
				<el-button type="primary" @click="wechatPay()" v-if="payInfo.wechatPay">更新支付二维码</el-button>
			</div>
		</el-dialog>
	</div>
</template>
<script>
import tradeApi from '@/framework/api/trade.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	data() {
		return {
			tabCurrent: '1',
			orderSn: '',
			order: {},
			payInfo: {},
			paycode: '',
			result: {},
			showCodePage: false
		};
	},
	computed: {
		orderRows() {
			return this.order && this.order.ordersn ? [this.order] : [];
		}
	},
	async mounted() {
		this.orderSn = this.$route.params.ordersn;
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await tradeApi.getOrder(this.orderSn);
				this.order = data.order ?? {};
				this.payInfo = data.info ?? {};
			}, null, null);
		},
		wechatPay: async function () {
			await this.execute(async () => {
				const data = await tradeApi.payOrder({
					orderSn: this.orderSn,
					type: 'wechatpay'
				});
				this.paycode = data.paycode;
				this.result = data.result;
				this.showCodePage = true;
			}, null, null);
		},
		aliPay: async function () {
			await this.execute(async () => {
				const data = await tradeApi.payOrder({
					orderSn: this.orderSn,
					type: 'alipay'
				});
				const formHtml = data.data;
				const parser = new DOMParser();
				const doc = parser.parseFromString(formHtml, 'text/html');
				const form = doc.querySelector('form');
				document.body.appendChild(form);
				form.submit();
			}, null, null);
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.payAction {
	display: flex;
	justify-content: center;
	gap: 20px;
	padding: 26px 0 10px;
}
.codeBox {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 14px;
	padding: 6px 0 10px;
}
.codeImg {
	width: 240px;
	height: 240px;
	object-fit: contain;
}
.codeTip {
	color: #999;
	padding: 30px 0;
	text-align: center;
}
</style>