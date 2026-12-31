<template>
	<aside class="mySide">
		<div class="mylogo">
			<el-avatar :src="user ? user.userphoto : ''" :size="120" shape="square" class="userAvatar">
				<el-icon :size="48"><User /></el-icon>
			</el-avatar>
			<h1 class="title">{{ user ? user.username : '' }}</h1>
		</div>
		<el-menu class="myMenu" :default-active="activePath" @select="go">
			<el-menu-item index="/desktop/home/coach/home">
				<el-icon><Notebook /></el-icon><span>辅导项目</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/coach/mine">
				<el-icon><Reading /></el-icon><span>我的辅导</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/coach/history">
				<el-icon><Tickets /></el-icon><span>我的成绩</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/home">
				<el-icon><ArrowLeft /></el-icon><span>个人中心</span>
			</el-menu-item>
		</el-menu>
	</aside>
</template>
<script setup>
import { computed } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const user = computed(() => authStore.userInfo);
// 详情/阶段/课时页没有独立菜单项，统一高亮「我的辅导」
const activePath = computed(() => {
	const path = route.path;
	if (path.startsWith('/desktop/home/coach/home')) return '/desktop/home/coach/home';
	if (path.startsWith('/desktop/home/coach/history')) return '/desktop/home/coach/history';
	return '/desktop/home/coach/mine';
});
const go = function (index) {
	if (index !== route.path) router.push(index);
};
</script>
<style src="@/assets/css/desktop/left.css"></style>