<template>
	<aside class="mySide">
		<div class="mylogo">
			<el-avatar :src="user ? user.userphoto : ''" :size="120" shape="square" class="userAvatar">
				<el-icon :size="48"><User /></el-icon>
			</el-avatar>
			<h1 class="title">{{ user ? user.username : '' }}</h1>
		</div>
		<el-menu class="myMenu" :default-active="activePath" @select="go">
			<template v-if="basic.basicexam && basic.basicexam.model === 2">
				<el-menu-item index="/desktop/home/exam/exam">
					<el-icon><EditPen /></el-icon><span>正式考试</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/exam/examhistory">
					<el-icon><Document /></el-icon><span>考试记录</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/core/exam">
					<el-icon><ArrowLeft /></el-icon><span>返回列表</span>
				</el-menu-item>
			</template>
			<template v-else>
				<el-menu-item index="/desktop/home/exam/exercise">
					<el-icon><EditPen /></el-icon><span>章节练习</span>
				</el-menu-item>
                <el-menu-item index="/desktop/home/exam/drill">
                    <el-icon><Clock /></el-icon><span>强化训练</span>
                </el-menu-item>
                <el-menu-item index="/desktop/home/exam/mock">
                    <el-icon><DataLine /></el-icon><span>模拟考试</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/exam/history">
					<el-icon><Document /></el-icon><span>考试记录</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/exam/favor">
					<el-icon><StarFilled /></el-icon><span>习题收藏</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/exam/wrong">
					<el-icon><Warning /></el-icon><span>错题本</span>
				</el-menu-item>
				<el-menu-item v-if="basic.basicexam && basic.basicexam.model === 0" index="/desktop/home/exam/question">
					<el-icon><Tickets /></el-icon><span>全部试题</span>
				</el-menu-item>
				<el-menu-item index="/desktop/home/core/exam">
					<el-icon><ArrowLeft /></el-icon><span>返回列表</span>
				</el-menu-item>
			</template>
		</el-menu>
	</aside>
</template>
<script setup>
import { ref, computed } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import { useRouter, useRoute } from 'vue-router';

const router = useRouter();
const route = useRoute();
const authStore = useAuthStore();
const basic = ref(authStore.basic || {});
const user = computed(() => authStore.userInfo);
const activePath = computed(() => route.path);
const go = function (index) {
	if (index !== route.path) router.push(index);
};
</script>
<style src="@/assets/css/desktop/left.css"></style>