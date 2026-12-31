<template>
	<el-container class="masterLayOut teachLayOut">
		<el-aside width="220px" class="mySide">
			<div class="logo">PHPEMS Lite</div>
			<el-menu :default-active="activeSide" router class="myMenu">
				<el-menu-item v-for="item in sideItems" :key="item.index" :index="item.index">
					<el-icon><component :is="item.icon" /></el-icon><span>{{ item.label }}</span>
				</el-menu-item>
			</el-menu>
		</el-aside>
		<el-container>
			<el-header class="masterHeader" height="60px">
				<div class="topBar">
					<el-menu mode="horizontal" router :default-active="activeModule" class="myTopMenu">
						<el-menu-item v-for="item in topItems" :key="item.index" :index="item.index">
							<el-icon><component :is="item.icon" /></el-icon>
							<span>{{ item.label }}</span>
						</el-menu-item>
					</el-menu>
					<el-dropdown trigger="click" class="userDrop" @command="onUserCommand">
						<span class="userTrigger">
							<el-icon class="userIcon"><User /></el-icon>
							<span class="userName">{{ me?.username || '教师' }}</span>
							<el-icon class="arrow"><ArrowDown /></el-icon>
						</span>
						<template #dropdown>
							<el-dropdown-menu>
								<el-dropdown-item command="platform">教师平台</el-dropdown-item>
								<el-dropdown-item command="home">前台首页</el-dropdown-item>
								<el-dropdown-item command="center">用户中心</el-dropdown-item>
								<el-dropdown-item command="logout" divided>退出登录</el-dropdown-item>
							</el-dropdown-menu>
						</template>
					</el-dropdown>
				</div>
			</el-header>
			<el-main>
				<bread-crumb />
				<router-view v-slot="{ Component, route }">
					<component :is="Component" :key="route.fullPath" />
				</router-view>
			</el-main>
		</el-container>
	</el-container>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessageBox } from 'element-plus'
import api from '@/framework/api/index.js'
import teachApi from '@/framework/api/teach.js'
import { useAuthStore } from '@/stores/auth.js'
import breadCrumb from '@/views/components/master/menu/Bread.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const me = ref(null)

const topItems = [
	{ index: '/desktop/teach/dashboard', label: '教师平台', icon: 'HomeFilled' },
	{ index: '/desktop/teach/course', label: '课程', icon: 'VideoCamera' },
	{ index: '/desktop/teach/exam', label: '考试', icon: 'Tickets' },
	{ index: '/desktop/teach/coach', label: '辅导', icon: 'Reading' }
]

const activeModule = computed(() => {
	const p = route.path
	if (p.startsWith('/desktop/teach/course')) return '/desktop/teach/course'
	if (p.startsWith('/desktop/teach/exam')) return '/desktop/teach/exam'
	if (p.startsWith('/desktop/teach/coach')) return '/desktop/teach/coach'
	return '/desktop/teach/dashboard'
})

const sideItems = computed(() => {
	if (activeModule.value === '/desktop/teach/course') {
		return [
			{ index: '/desktop/teach/course', label: '课程列表', icon: 'Folder' },
			{ index: '/desktop/home/core/home', label: '返回首页', icon: 'ArrowLeft' }
		]
	}
	if (activeModule.value === '/desktop/teach/exam') {
		return [
			{ index: '/desktop/teach/exam', label: '科目列表', icon: 'Collection' },
			{ index: '/desktop/teach/exam/basic', label: '考场列表', icon: 'List' },
			{ index: '/desktop/teach/exam/question', label: '试题列表', icon: 'Edit' },
			{ index: '/desktop/teach/exam/paper', label: '试卷管理', icon: 'Document' }
		]
	}
	if (activeModule.value === '/desktop/teach/coach') {
		return [
			{ index: '/desktop/teach/coach', label: '学习项目', icon: 'Reading' },
			{ index: '/desktop/home/core/home', label: '返回首页', icon: 'ArrowLeft' }
		]
	}
	return [
		{ index: '/desktop/teach/dashboard', label: '首页', icon: 'HomeFilled' },
		{ index: '/desktop/home/core/home', label: '返回首页', icon: 'ArrowLeft' }
	]
})

const activeSide = computed(() => {
	const p = route.path
	if (activeModule.value === '/desktop/teach/exam') {
		if (p.startsWith('/desktop/teach/exam/question')) return '/desktop/teach/exam/question'
		if (p.startsWith('/desktop/teach/exam/paper')) return '/desktop/teach/exam/paper'
		if (p.startsWith('/desktop/teach/exam/basic') || p.startsWith('/desktop/teach/exam/decide') || p.startsWith('/desktop/teach/exam/member') || p.startsWith('/desktop/teach/exam/history')) {
			return '/desktop/teach/exam/basic'
		}
		return '/desktop/teach/exam'
	}
	if (activeModule.value === '/desktop/teach/course') return '/desktop/teach/course'
	if (activeModule.value === '/desktop/teach/coach') return '/desktop/teach/coach'
	return '/desktop/teach/dashboard'
})

onMounted(async () => {
	try {
		me.value = await teachApi.getMe()
	} catch (e) {
		const status = e?.status || e?.code || e?.response?.status
		if (status === 401) {
			router.replace('/desktop/home/auth/login')
			return
		}
		if (status === 403) {
			router.replace('/error/403')
			return
		}
		console.warn(e)
	}
})

const onUserCommand = async (command) => {
	if (command === 'platform') {
		router.push('/desktop/teach/dashboard')
		return
	}
	if (command === 'home') {
		router.push('/desktop/home/core/home')
		return
	}
	if (command === 'center') {
		router.push('/desktop/home/core/home')
		return
	}
	if (command === 'logout') await logout()
}

const logout = async () => {
	try {
		await ElMessageBox.confirm('您确定要退出吗？', '退出确认', {
			confirmButtonText: '确定',
			cancelButtonText: '取消',
			type: 'warning'
		})
	} catch (e) {
		return
	}
	await api.authApi.logout()
	authStore.clearUser()
	authStore.clearToken()
	router.push('/desktop/home/auth/login')
}
</script>
<style>
@import "@/assets/css/desktop/master.css";
.teachLayOut .mySide { min-height: 100vh; }
</style>
<style scoped>
/* 与后台 components/master/menu/Left.vue 同一套侧栏配色与间距 */
.mySide {
	background: #2f363c;
	border-right: 1px solid rgba(255, 255, 255, 0.06);
	overflow-x: hidden;
}
.myMenu {
	--el-menu-bg-color: #2f363c;
	--el-menu-text-color: #bfcbd9;
	--el-menu-active-color: #ffffff;
	--el-menu-hover-bg-color: var(--el-color-primary);
	--el-menu-hover-text-color: #ffffff;
	border-right: none;
	padding: 0;
}
.myMenu :deep(.el-menu-item),
.myMenu :deep(.el-sub-menu__title) {
	border-radius: 0;
	height: auto;
	line-height: 20px;
	padding: 20px 30px;
	margin-bottom: 0;
	font-size: 14px;
	color: #bfcbd9;
}
.myMenu :deep(.el-menu-item .el-icon),
.myMenu :deep(.el-sub-menu__title .el-icon) {
	margin-right: 10px;
	font-size: 16px;
}
.myMenu :deep(.el-menu-item:hover),
.myMenu :deep(.el-sub-menu__title:hover),
.myMenu :deep(.el-menu-item.is-active) {
	background-color: var(--el-color-primary);
	color: #ffffff;
}
.logo {
	height: 60px;
	line-height: 60px;
	font-size: 32px;
	font-weight: 300;
	color: #ffffff;
	text-align: center;
	font-family: fantasy;
	letter-spacing: 1px;
}
/* 与后台 components/master/menu/Top.vue 同一套顶栏样式 */
.topBar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	height: 100%;
	background-color: var(--pe-nav-bg);
	padding-right: 16px;
	overflow: hidden;
	font-size: 14px;
}
.myTopMenu {
	border-bottom: none;
	background-color: transparent;
	flex: 1;
	min-width: 0;
	--el-menu-active-color: #ffffff;
}
.myTopMenu :deep(.el-menu-item),
.myTopMenu :deep(.el-sub-menu__title) {
	height: 60px;
	line-height: 60px;
	padding: 0 25px;
	font-size: 14px;
	color: #ffffff;
	border-bottom: none;
}
.myTopMenu :deep(.el-sub-menu__title:hover),
.myTopMenu :deep(.el-menu-item:hover) {
	background-color: rgba(255, 255, 255, .08);
	color: #ffffff;
}
.myTopMenu :deep(.el-menu-item.is-active) {
	background-color: rgba(255, 255, 255, .16);
	color: #ffffff;
}
.myTopMenu :deep(.el-menu-item .el-icon) {
	font-size: 18px;
	width: 18px;
	margin-right: 6px;
}
.userDrop { height: 100%; outline: none; }
.userTrigger {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	height: 60px;
	color: #ffffff;
	font-size: 14px;
	cursor: pointer;
}
.userIcon { font-size: 18px; }
.arrow { font-size: 14px; }
</style>