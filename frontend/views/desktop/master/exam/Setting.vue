<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>
			<span style="font-size:16px;font-weight:600">模块设置</span>
		</template>
		<el-form :model="setting" label-width="120px">
			<div class="groupTitle">水印设置</div>
			<el-form-item label="开启水印">
				<el-switch v-model="setting.watermark" :active-value="1" :inactive-value="0" />
			</el-form-item>
			<el-form-item label="字体大小">
				<el-input v-model="setting.fontsize" class="w160">
					<template #append>px</template>
				</el-input>
			</el-form-item>
			<el-form-item label="字体颜色">
				<el-color-picker v-model="setting.color" />
				<span style="margin-left:10px;color:var(--el-text-color-secondary)">{{ setting.color }}</span>
			</el-form-item>
			<el-form-item label="旋转角度">
				<el-input v-model="setting.rotate" class="w160" />
			</el-form-item>
			<el-form-item label="">
				<el-button type="primary" @click="saveSetting">保存</el-button>
			</el-form-item>
		</el-form>
	</el-card>
</template>
<style scoped>
.groupTitle {
	font-size: 14px;
	font-weight: 600;
	border-left: 3px solid var(--el-color-primary);
	padding-left: 8px;
	margin: 6px 0 16px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import { withLayer } from "@/framework/utils/decorators.js";

export default {
	data() {
		return {
			setting: { watermark: 0, fontsize: 16, color: '#333333', rotate: 0 }
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await withLayer(async () => {
				const data = await examApi.getConfig();
				if (data) {
					this.setting = {
						...data,
						watermark: Number(data.watermark) === 1 ? 1 : 0
					};
				}
			}, null);
		},
		saveSetting: async function () {
			await withLayer(async () => {
				await examApi.setConfig(this.setting);
			}, ['保存成功', '保存失败'], this.getData);
		}
	}
}
</script>