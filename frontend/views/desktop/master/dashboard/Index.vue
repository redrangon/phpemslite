<template>
	<el-container class="masterLayOut">
		<leftMenu></leftMenu>
		<el-container>
			<el-header class="masterHeader" height="60px">
				<topMenu></topMenu>
			</el-header>
			<el-main>
				<bread-crumb></bread-crumb>
				<el-card shadow="never" class="pagecontent">
					<div class="quoteBlock">
						<p>官方网站： <a href="http://www.phpems.net">http://www.phpems.net</a> &nbsp;&nbsp;&nbsp;&nbsp;公众号：PHPEMS</p>
					</div>
					<div v-if="buildText" class="buildLine" :class="{ 'buildLine--warn': buildWarn }">
						{{ buildText }}
					</div>
				</el-card>
			</el-main>
		</el-container>
	</el-container>
</template>
<script setup>
import {ref, provide, onMounted} from "vue";
import leftMenu from '@/views/components/master/menu/Left.vue';
import topMenu from '@/views/components/master/menu/Top.vue';
import breadCrumb from "@/views/components/master/menu/Bread.vue";
import api from '@/framework/api';

const module = ref("module")
const menu = ref("1")
provide("module",module);
provide("menu",menu);

const buildText = ref('');
const buildWarn = ref(false);

const formatBuild = (build) => {
	if (!build || build.edition !== 'commercial') return '社区版';
	const sites = Number(build.sites) || 0;
	const seen = Number(build.sitesSeen) || 0;
	const siteText = sites > 0 ? ` · 授权站点 ${seen}/${sites}${build.overQuota ? '（超限）' : ''}` : '';
	if (build.reason === 'ok') {
		const days = Number(build.daysLeft);
		const tail = Number.isFinite(days) && days >= 0 && days < 36500 ? `（剩余 ${days} 天）` : '';
		const expire = build.expiresAt ? ` · 有效期至 ${build.expiresAt}${tail}` : ' · 长期有效';
		return `商业版 · 已授权给 ${build.customer || '—'}${expire}${siteText}`;
	}
	const reasons = {
		missing: '未取得授权文件',
		malformed: '授权文件格式异常',
		signature: '授权签名校验未通过',
		domain: '当前域名不在授权范围',
		expired: '授权已过期',
		clock: '检测到系统时间异常'
	};
	return `商业版 · ${reasons[build.reason] || '未授权'}（本环境状态已记录，可继续使用）${siteText}`;
};

onMounted(async () => {
	try {
		const data = await api.systemApi.getBuildInfo();
		const build = data?.build || {};
		buildText.value = formatBuild(build);
		buildWarn.value = build.edition === 'commercial' && (build.valid === false || build.overQuota === true);
	} catch (e) {
		buildText.value = '';
	}
});
</script>
<style scoped>
.quoteBlock {
	border-left: 4px solid var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
	padding: 10px 14px;
	border-radius: 3px;
	color: var(--el-text-color-regular);
}
.buildLine {
	margin-top: 14px;
	font-size: 12px;
	line-height: 20px;
	color: var(--el-text-color-secondary);
}
.buildLine--warn {
	color: var(--el-color-warning);
}
</style>

