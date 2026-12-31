<template>
	<div class="topBar">
		<el-menu mode="horizontal" router :default-active="activePath" class="myTopMenu">
			<el-menu-item index="/desktop/master/dashboard">
				<el-icon><HomeFilled /></el-icon>
				<span>首页</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/course">
				<el-icon><VideoCamera /></el-icon>
				<span>课程</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/exam">
				<el-icon><Tickets /></el-icon>
				<span>考试</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/content">
				<el-icon><List /></el-icon>
				<span>内容</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/member">
				<el-icon><Document /></el-icon>
				<span>档案</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/cert">
				<el-icon><Calendar /></el-icon>
				<span>证书</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/trade">
				<el-icon><Money /></el-icon>
				<span>交易</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/task">
				<el-icon><Tools /></el-icon>
				<span>任务</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/plugin">
				<el-icon><Grid /></el-icon>
				<span>插件</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/audit">
				<el-icon><Lock /></el-icon>
				<span>审计</span>
			</el-menu-item>
			<el-menu-item index="/desktop/master/user">
				<el-icon><User /></el-icon>
				<span>用户</span>
			</el-menu-item>
		</el-menu>
		<el-space :size="24" class="userArea">
			<span class="userItem">
				<el-icon><User /></el-icon>
				<span>{{ user?.username }}</span>
			</span>
			<span class="userItem" @click="toHome">
				<el-icon><HomeFilled /></el-icon>
				<span>首页</span>
			</span>
			<span class="userItem" v-if="user?.username" @click="logout">
				<el-icon><SwitchButton /></el-icon>
				<span>退出</span>
			</span>
		</el-space>
	</div>
</template>

<script setup>
import { computed, inject, onMounted, watch } from 'vue'
import { ElMessageBox } from 'element-plus'
import api from '@/framework/api/index.js'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth.js'

const authStore = useAuthStore()
const user = computed(() => authStore.user)
const selectedKey = inject('module')
const router = useRouter()
const route = useRoute()

// 顶部导航高亮：取路径前三段（/desktop/master/<module>），首页单独归到 dashboard
const activePath = computed(() => {
	const seg = route.path.split('/').filter(Boolean)
	if (!seg[2] || seg[2] === 'dashboard') return '/desktop/master/dashboard'
	return '/' + seg.slice(0, 3).join('/')
})

const toHome = () => {
	router.push('/desktop/home/')
}

const logout = async () => {
	try {
		await ElMessageBox.confirm('您确定要退出吗？', '退出确认', {
			confirmButtonText: '确定',
			cancelButtonText: '取消',
			type: 'warning'
		})
	} catch {
		return
	}
	await api.authApi.logout()
	authStore.clearUser()
	await router.push('/desktop/home/auth/login')
}

watch(
	() => route.meta,
	(meta) => {
		selectedKey.value = meta?.module !== undefined ? meta.module : 'core'
	},
	{ immediate: true }
)

onMounted(() => {
	if (route.meta?.module) selectedKey.value = route.meta.module
})
</script>

<style scoped>
/**
 * 头部导航
 *
 * 字号口径：整条头部统一 14px（与 EP 基线 --el-font-size-base 一致），
 * 菜单项、右上角用户名/首页/退出、折叠出来的下拉都按这一档。
 *
 * 选中态：文字保持白色。EP 的 .el-menu--horizontal > .el-menu-item.is-active
 * 会强制 color: var(--el-menu-active-color)，而该变量默认取主题主色，
 * 直接写 color 覆盖会被它的优先级压回去——所以改变量，让 EP 自己输出白色。
 * 分层靠背景：选中 16% 白、悬停 8% 白，避免两者长得一样。
 *
 * 注意 --el-menu-active-color 只声明在 .myTopMenu 上，菜单折叠后弹出的下拉挂在 body，
 * 不会继承这个变量，仍保持浅底深字，避免白字白底。
 */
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
.myTopMenu :deep(.el-menu-item .el-icon),
.myTopMenu :deep(.el-sub-menu__title .el-icon) {
	font-size: 18px;
	width: 18px;
	margin-right: 6px;
}
.userArea {
	color: #ffffff;
	flex-shrink: 0;
	font-size: 14px;
}
.userItem {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	cursor: pointer;
	color: #ffffff;
	font-size: 14px;
}
.userItem .el-icon {
	font-size: 18px;
}
</style>