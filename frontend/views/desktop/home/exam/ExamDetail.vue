<template>
	<main class="frontLayBody">
		<frontBread :tail="basic?.basic" back />
		<div class="pagecontent basic-detail-page">
			<div class="detailRow" v-if="basic.basicid">
			<!-- 左侧 -->
			<div class="detailMain">
				<el-card shadow="never" class="basic-info-card">
					<h1 class="basic-title">{{ basic.basic }}</h1>
					<div class="basic-describe" v-if="basic.basicdescribe">
						<div v-html="basic.basicdescribe" class="describe-content"></div>
					</div>
				</el-card>

				<el-card shadow="never" class="basic-content-card" v-if="basic?.basictext">
					<div class="detail-content">
						<div v-html="basic.basictext"></div>
					</div>
				</el-card>
			</div>

			<!-- 右侧 -->
			<aside class="detailSide">
				<el-card shadow="never" class="basic-action-card">
					<div class="basic-status">
						<el-result
							v-if="!isPurchased"
							icon="warning"
							title="未开通课程"
							sub-title="购买后即可开始学习"
						></el-result>
						<el-result v-else icon="success" title="已开通课程" sub-title="开始您的学习之旅吧"></el-result>
					</div>

					<div class="action-buttons">
						<template v-if="!isPurchased">
							<div class="priceList" v-if="prices && prices.length > 0">
								<div
									v-for="price in prices"
									:key="price.epid"
									:class="['priceCard', { active: Number(multiple) === Number(price.epid) }]"
									@click="multiple = price.epid"
								>
									<div class="priceDays">{{ price.epdays }}天</div>
									<div class="priceAmount">仅需{{ price.epamount }}积分</div>
								</div>
							</div>
							<el-button type="primary" size="large" class="w-full" @click="handlePurchase">
								<el-icon style="margin-right:5px;"><ShoppingCart /></el-icon>
								立即购买
							</el-button>
						</template>
						<el-button v-else type="primary" size="large" class="w-full" @click="setExam()">
							<el-icon style="margin-right:5px;"><EditPen /></el-icon>
							开始学习
						</el-button>
					</div>
				</el-card>
			</aside>
		</div>

		<el-empty v-else description="未找到该考场"></el-empty>

		<el-backtop></el-backtop>
		</div>
	</main>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ElMessage } from 'element-plus';
import { useAuthStore } from '@/stores/auth.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

export default {
	mixins: [baseMixin],
	components: { frontBread },
	setup() {
		const store = useAuthStore();
		return { store };
	},
	data() {
		return {
			basic: {},
			isPurchased: false,
			basicId: 0,
			multiple: 0,
			prices: []
		};
	},
	async mounted() {
		this.basicId = this.$route.params.basicId || this.$route.query.basicId || 0;
		if (this.basicId) {
			await this.getData();
		}
	},
	methods: {
		async getData() {
			await this.execute(
				async () => {
					this.basic = await examApi.getBasic(this.basicId);
					this.isPurchased = this.basic.isPurchased ?? false;
					this.prices = await examApi.getBasicPrice(this.basicId);
					// 默认选中第一档，与移动端保持一致
					this.multiple = this.prices.length > 0 ? this.prices[0].epid : 0;
				},
				null,
				'获取考场详情失败'
			);
		},
		handlePurchase() {
			if (!this.multiple) {
				ElMessage.warning('请先选择开通时长');
				return;
			}
			this.confirmOperate(
				'确定要开通本考场吗？',
				async () => {
					await examApi.buyBasic(this.multiple);
					await this.getData();
				},
				null
			);
		},
		setExam() {
			this.execute(async () => {
				await examApi.setExamSession(this.basicId);
				await this.store.setBasic();
				this.$router.push('/desktop/home/exam/basic');
			}, null, null);
		}
	}
};
</script>

<style scoped>
.detailRow {
	display: flex;
	align-items: flex-start;
	gap: 20px;
}

.detailMain {
	flex: 1;
	min-width: 0;
}

.detailSide {
	flex: 0 0 300px;
	width: 300px;
	position: sticky;
	top: 20px;
}

.basic-info-card,
.basic-content-card {
	margin-bottom: 20px;
	background: #fff;
	border-radius: 6px;
}

.basic-title {
	font-size: 20px;
	font-weight: 600;
	color: #333;
	margin: 0 0 15px;
	line-height: 2;
}

.describe-content {
	line-height: 1.9;
	color: #606266;
}

.detail-content {
	font-size: var(--pe-fs-base);
	line-height: 1.9;
	color: #333;
	padding: 4px;
}

.detail-content :deep(img) {
	max-width: 100%;
	height: auto;
}

.detail-content :deep(p) {
	margin-bottom: 10px;
}

.basic-status {
	margin-bottom: 14px;
}

.basic-status :deep(.el-result) {
	padding: 12px 0;
}

.priceList {
	display: flex;
	flex-direction: column;
	gap: 10px;
	margin-bottom: 16px;
}

.priceCard {
	border: 1px solid #e4e7ed;
	border-radius: 6px;
	padding: 12px 14px;
	cursor: pointer;
	transition: all 0.2s;
}

.priceCard:hover {
	border-color: var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
}

.priceCard.active {
	border-color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
}

.priceDays {
	font-size: 18px;
	font-weight: 600;
}

.priceAmount {
	font-size: 14px;
	color: #909399;
}

@media (max-width: 1000px) {
	.detailRow {
		flex-direction: column;
	}
	.detailSide {
		width: 100%;
		flex: none;
		position: static;
	}
}
</style>