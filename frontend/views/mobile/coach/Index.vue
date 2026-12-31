<template>
	<div class="page">
		<div class="page-container">
			<div class="bg-decoration">
				<div class="bg-circle bg-circle-1"></div>
				<div class="bg-circle bg-circle-2"></div>
			</div>
			<page-view :cache="cachedPages" />
		</div>
	</div>
</template>
<script setup>
import { useAuthStore } from '@/stores/auth.js';
import { useRouter } from 'vue-router';
import PageView from '@/views/components/mobile/PageView.vue';

defineOptions({
	name: 'MobileCoachFrame'
});
// 允许缓存的页面（与各页面 name 一致）；答题/结果/答题纸张不缓存。
const cachedPages = ['MobileCoachHome', 'MobileCoachProject', 'MobileCoachStage'];
const user = useAuthStore();
const router = useRouter();
if (!user.isLoggedIn) router.push('/mobile/auth/login');
</script>