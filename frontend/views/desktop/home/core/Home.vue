<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="我的积分" name="points">
					<div style="margin-top: 10px;">
						<div class="points-card">
							<el-row :gutter="20" align="middle">
								<el-col :sm="16" :xs="24">
									<div class="points-info">
										<div class="points-content">
											<div class="points-value">{{ userPoints || 0 }}</div>
											<div class="points-label">当前积分</div>
										</div>
									</div>
								</el-col>
								<el-col :sm="8" :xs="24" class="pointsAction">
									<el-button type="primary" size="large" class="recharge-btn" @click="showRechargeDialog">
										<el-icon><ShoppingCart /></el-icon>
										<span>积分充值</span>
									</el-button>
								</el-col>
							</el-row>
						</div>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>

		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabLearn">
				<el-tab-pane label="上次学习" name="learn">
					<div style="margin-top: 10px;">
						<template v-if="lastStudy && (lastStudy.course || lastStudy.exam)">
							<el-row :gutter="15">
								<el-col class="planindexbox" :sm="6" :xs="6" v-if="lastStudy.course">
									<div class="plan-card pointer" @click="setCourseSession(lastStudy.course.csid)">
										<div class="plan-thumb">
											<img :src="lastStudy.course.csthumb" />
										</div>
										<div class="plan-content">
											<h4 class="plan-title">{{ lastStudy.course.cstitle }}</h4>
											<div class="plan-status not-passed">
												<el-icon><CircleCheck /></el-icon>
												<span>去学习</span>
											</div>
										</div>
									</div>
								</el-col>
								<el-col class="planindexbox" :sm="6" :xs="6" v-if="lastStudy.exam">
									<div class="plan-card pointer" @click="setExamSession(lastStudy.exam.basicid)">
										<div class="plan-thumb">
											<img :src="lastStudy.exam.basicthumb" />
										</div>
										<div class="plan-content">
											<h4 class="plan-title">{{ lastStudy.exam.basic }}</h4>
											<div class="plan-status not-passed">
												<el-icon><CircleCheck /></el-icon>
												<span>去练习</span>
											</div>
										</div>
									</div>
								</el-col>
							</el-row>
						</template>
						<el-empty v-else description="还没有学习记录"></el-empty>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>

		<el-dialog v-model="rechargeDialog" title="积分充值" width="800px">
			<div style="padding: 4px 4px 0;">
				<div style="text-align: center; margin-bottom: 24px;">
					<h3 style="margin:0;font-weight:600;">选择充值金额：1元 = 10积分</h3>
				</div>
				<div class="coinGrid">
					<button v-for="item in coins" :key="item" :class="['recharge-option', rechargeValue === item ? 'active' : '']" @click="rechargeValue = item">
						<div style="font-size: 24px; font-weight: bold;">{{ item }}</div>
						<div style="font-size: 12px; color: #999;">积分</div>
					</button>
				</div>
			</div>
			<template #footer>
				<div style="text-align: right;">
					<el-button @click="rechargeDialog = false">取消</el-button>
					<el-button type="primary" @click="handleRecharge">充值</el-button>
				</div>
			</template>
		</el-dialog>
	</div>
</template>
<script>
import userApi from '@/framework/api/user.js';
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import courseApi from '@/framework/api/course.js';
import { useAuthStore } from '@/stores/auth.js';

export default {
	mixins: [baseMixin],
	setup() {
		const authStore = useAuthStore();
		return { authStore };
	},
	data() {
		return {
			tabCurrent: 'points',
			tabLearn: 'learn',
			lastStudy: {},
			contents: [],
			userPoints: 0,
			rechargeDialog: false,
			rechargeValue: 10,
			coins: [10, 50, 100, 200, 500, 1000]
		};
	},
	async mounted() {
		await this.getLastStudy();
		await this.getUserPoints();
	},
	methods: {
		getUserPoints: async function () {
			await this.execute(async () => {
				const user = await userApi.getCurrentUser();
				this.userPoints = user?.usercoin || 0;
			}, null, null);
		},
		showRechargeDialog: function () {
			this.rechargeDialog = true;
		},
		handleRecharge: async function () {
			await this.execute(async () => {
				const data = await userApi.recharge(this.rechargeValue);
				this.rechargeDialog = false;
				this.$router.push('/desktop/home/core/pay/' + data.ordersn);
			}, null, null);
		},
		getLastStudy: async function () {
			await this.execute(async () => {
				this.lastStudy = await userApi.getLastStudy();
				this.contents = [];
			}, null, null);
		},
		setExamSession: async function (examId) {
			await this.execute(async () => {
				await examApi.setExamSession(examId);
				await this.authStore.setBasic();
				this.$router.push('/desktop/home/exam/basic');
			}, null, null);
		},
		setCourseSession: async function (csId) {
			await this.execute(async () => {
				await courseApi.setCourseSession(csId);
				this.$router.push('/desktop/home/course/course');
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
.points-card {
	background: linear-gradient(135deg, #f7fbff 0%, #eef6ff 100%);
	border: 1px solid #e3eefb;
	border-radius: 10px;
	padding: 10px 20px;
}
.points-info {
	display: flex;
	align-items: center;
	padding: 10px;
}
.points-content {
	margin-left: 10px;
}
.points-value {
	font-size: 42px;
	color: #ffb800;
	font-weight: 700;
	line-height: 1.2;
}
.points-label {
	font-size: 13px;
	color: #999;
}
.pointsAction {
	display: flex;
	align-items: center;
	justify-content: center;
}
.recharge-btn {
	height: 50px;
	font-size: 16px;
}
.coinGrid {
	display: grid;
	grid-template-columns: repeat(3, 1fr);
	gap: 15px;
	margin-bottom: 6px;
}
.recharge-option {
	padding: 20px;
	border: 2px solid #e8e8e8;
	border-radius: 8px;
	background: #fff;
	cursor: pointer;
	transition: all 0.3s;
}
.recharge-option:hover,
.recharge-option.active {
	border-color: var(--el-color-primary);
	background: #eef7f6;
}
</style>