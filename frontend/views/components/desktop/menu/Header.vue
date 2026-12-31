<template>
	<header class="frontHeader">
		<div class="topheader">
			<div class="logo">PHPEMS Lite</div>
			<nav class="navList">
				<router-link to="/desktop/home/core" class="navItem">
					<el-icon><User /></el-icon><span>我的</span>
				</router-link>
				<router-link to="/desktop/home/content" class="navItem">
					<el-icon><Connection /></el-icon><span>新闻</span>
				</router-link>
				<router-link to="/desktop/home/course" class="navItem">
					<el-icon><Reading /></el-icon><span>课程</span>
				</router-link>
				<router-link to="/desktop/home/exam" class="navItem">
					<el-icon><Document /></el-icon><span>考试</span>
				</router-link>
				<router-link to="/desktop/home/coach/home" class="navItem">
					<el-icon><Flag /></el-icon><span>辅导</span>
				</router-link>
			</nav>
			<div class="userBox">
				<el-dropdown trigger="click" @command="onCommand">
					<span class="userTrigger">
						<el-icon class="userIcon"><User /></el-icon>
						<span class="userName">{{ userName }}</span>
						<el-icon class="arrow"><ArrowDown /></el-icon>
					</span>
					<template #dropdown>
						<el-dropdown-menu>
							<el-dropdown-item v-if="isTeacher" command="teach">教师门户</el-dropdown-item>
							<el-dropdown-item command="home">返回首页</el-dropdown-item>
							<el-dropdown-item command="logout" divided>退出登录</el-dropdown-item>
						</el-dropdown-menu>
					</template>
				</el-dropdown>
			</div>
		</div>
	</header>
</template>
<script setup>
import { computed } from 'vue';
import { ElMessageBox } from 'element-plus';
import api from '@/framework/api/index.js';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';

const authStore = useAuthStore();
const router = useRouter();

const userName = computed(() => authStore.user?.username || '未登录');
const isTeacher = computed(() => Number(authStore.user?.isteacher) === 1);

const onCommand = async function (command) {
	if (command === 'teach') {
		router.push('/desktop/teach/dashboard');
		return;
	}
	if (command === 'home') {
		router.push('/desktop/home/core/home');
		return;
	}
	if (command === 'logout') await logout();
};

const logout = async function () {
	try {
		await ElMessageBox.confirm('您确定要退出吗？', '退出确认', {
			confirmButtonText: '确定',
			cancelButtonText: '取消',
			type: 'warning'
		});
	} catch (e) {
		return;
	}
	await api.authApi.logout();
	authStore.clearUser();
	await router.push('/desktop/home/auth/login');
};
</script>
<style scoped>
/*
 * 度量对齐后台 components/master/menu/Top.vue：
 * 顶栏 --pe-header-h（60px）、菜单项通高 100%、左右 25px、图标 18px、14px 字，
 * hover 8% 白、选中 16% 白且不加粗、无圆角。
 * 容器宽度与 .frontLayOut 保持同一个 1320px，否则宽屏下顶栏会比卡片内缩。
 */
.frontHeader {
	background: var(--pe-nav-bg);
	height: var(--pe-header-h);
}
.topheader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	width: 100%;
	max-width: 1320px;
	margin: 0 auto;
	height: var(--pe-header-h);
	padding: 0 10px;
	box-sizing: border-box;
	gap: 16px;
}
.logo {
	font-size: 24px;
	color: #d9efe9;
	padding-left: 10px;
	letter-spacing: 1px;
	white-space: nowrap;
	flex: 0 0 auto;
}
.navList {
	display: flex;
	align-items: center;
    justify-content:end;
	gap: 0;
	flex: 1;
	min-width: 0;
	flex-wrap: nowrap;
	overflow: hidden;
}
.navItem {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	height: var(--pe-header-h);
	padding: 0 25px;
	color: #e6f3ff;
	font-size: var(--pe-fs-base);
	text-decoration: none;
	cursor: pointer;
	white-space: nowrap;
	transition: background-color .2s, color .2s;
}
.navItem :deep(.el-icon) {
	font-size: 18px;
}
.navItem:hover {
	background: rgba(255, 255, 255, .08);
	color: #ffffff;
}
.navItem.router-link-active {
	background: rgba(255, 255, 255, .16);
	color: #ffffff;
}
.userBox {
	flex: 0 0 auto;
	display: flex;
	align-items: center;
	height: var(--pe-header-h);
}
.userBox :deep(.el-dropdown) {
	height: 100%;
	outline: none;
}
.userTrigger {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	height: 100%;
	padding: 0 16px;
	color: #ffffff;
	font-size: 14px;
	cursor: pointer;
	outline: none;
	transition: background-color .2s;
}
.userTrigger:hover {
	background: rgba(255, 255, 255, .08);
}
.userIcon {
	font-size: 18px;
}
.userName {
	max-width: 140px;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}
.arrow {
	font-size: 12px;
	opacity: .85;
}
</style>