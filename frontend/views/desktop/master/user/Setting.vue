<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>模块设置</template>
		<el-form ref="settingForm" :model="model" label-width="120px">
			<el-form-item label="关闭注册">
				<el-switch v-model="model.closeregist" :active-value="1" :inactive-value="0" />
				<span class="tipText">开启后前台关闭新用户注册</span>
			</el-form-item>
			<el-form-item label=" ">
				<el-button type="primary" @click="submitSetting">提交</el-button>
			</el-form-item>
		</el-form>
	</el-card>
</template>
<script>
import userApi from '@/framework/api/admin/user.js';
import baseMixin from "@/framework/mixins/baseMixin.js";

export default {
	mixins: [baseMixin],
	data() {
		return {
			model: {
				closeregist: 0
			}
		}
	},
	created() {
		this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const config = await userApi.getConfig() || {};
				this.model = {
					...config,
					closeregist: Number(config.closeregist || 0),
					loginmodel: Number(config.loginmodel || 0),
					userverify: Number(config.userverify || 0),
					emailverify: Number(config.emailverify || 0)
				};
			}, null, null)
		},
		submitSetting: async function () {
			await this.base(async () => {
				await userApi.setConfig(this.model);
			});
		}
	}
}
</script>
<style scoped>
.tipText {
	margin-left: 12px;
	font-size: 13px;
	color: var(--el-text-color-secondary);
}
</style>