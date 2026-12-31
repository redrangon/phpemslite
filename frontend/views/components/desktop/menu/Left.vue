<template>
	<aside class="mySide">
		<div class="mylogo">
			<el-avatar :src="user ? user.userphoto : ''" :size="120" shape="square" class="userAvatar">
				<el-icon :size="48"><User /></el-icon>
			</el-avatar>
			<h1 class="title">{{ user ? user.username : '' }}</h1>
		</div>
		<el-menu class="myMenu" :default-active="activePath" @select="go">
			<el-menu-item index="/desktop/home/core/home">
				<el-icon><HomeFilled /></el-icon><span>个人中心</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/course">
				<el-icon><Reading /></el-icon><span>我的课程</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/exam">
				<el-icon><Document /></el-icon><span>我的考试</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/cert">
				<el-icon><IconDiamond /></el-icon><span>我的证书</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/expense">
				<el-icon><Money /></el-icon><span>消费记录</span>
			</el-menu-item>
			<el-menu-item index="/desktop/home/core/profile">
				<el-icon><User /></el-icon><span>个人信息</span>
			</el-menu-item>
			<el-menu-item v-if="isTeacher" index="/desktop/teach/dashboard">
				<el-icon><EditPen /></el-icon><span>教师工作台</span>
			</el-menu-item>
			<el-menu-item v-if="isMaster" index="/desktop/master">
				<el-icon><IconAuthBadge /></el-icon><span>后台管理</span>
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
const isMaster = computed(() => authStore.isMaster);
const isTeacher = computed(() => Number(authStore.userInfo?.isteacher) === 1);
const activePath = computed(() => route.path);
const go = function (index) {
	if (index !== route.path) router.push(index);
};
</script>
<style src="@/assets/css/desktop/left.css"></style>