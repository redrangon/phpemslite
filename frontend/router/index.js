// router/index.js
import {createRouter,createWebHashHistory} from 'vue-router';
import { getDeviceType } from '@/framework/utils/device.js'
import homeRoutes from './home.js'
import masterRoutes from './master.js'
import teachRoutes from './teach.js'
import mobileRoutes from "@/router/mobile.js";

const routes = [
	{
		path: '/',
		component: () => import('../views/Index.vue'),
		meta: {requiresAuth: false}
	},
	{
		path: '/desktop',
		component: () => import('../views/desktop/home/Index.vue'),
		meta: {requiresAuth: false},
		children: [
			{
				path: 'home',
				meta: {layout: 'desktop'},
				children: homeRoutes
			},
			{
				path: 'master',
				component: () => import('../views/desktop/master/Index.vue'),
				// 后台整棵树都要求登录：子路由不逐个声明，靠 matched 继承父级 meta
				meta: {layout: 'master', requiresAuth: true},
				children: masterRoutes
			},
			{
				path: 'teach',
				component: () => import('../views/desktop/teach/Index.vue'),
				meta: {layout: 'teach', requiresAuth: true},
				children: teachRoutes
			},
		]
	},
	{
		path: '/mobile',
		component: () => import('../views/mobile/Index.vue'),
		meta: {layout: 'mobile'},
		children: mobileRoutes
	},
	{
		path: '/error/:code(\\d+)',
		name: 'Error',
		component: () => import('../views/Error.vue'),
		meta: {requiresAuth: false}
	},
	{
		path: '/:catchAll(.*)',
		name: 'NotFound',
		// 未匹配的地址统一收敛到错误页，把原始路径带过去做回显。
		// 不再单独维护 NotFound.vue —— 两套错误页各写一份文案和样式，只会越来越不像。
		redirect: (to) => ({
			name: 'Error',
			params: {code: 404},
			query: {from: to.fullPath}
		})
	}
];

const router = createRouter({
	history: createWebHashHistory(),
	routes
});

router.beforeEach((to, from, next) => {
	// 1. 如果访问的是根路径 `/`，根据设备类型重定向
	const currentDevice = getDeviceType()
	if (to.path === '/') {
		if (currentDevice === 'mobile') {
			next('/mobile')
		} else {
			next('/desktop/home/core')
		}
		return
	}

	// 2. 登录校验
	//    只对显式声明 meta.requiresAuth 的路由生效（目前是后台整棵树）。
	//    前台浏览、课程/内容详情这类游客可见的页面不加声明，避免把游客挡在门外。
	//    判据用 localStorage 的 token：守卫可能早于 pinia 初始化，
	//    且 token 才是后端真正校验的凭据；过期 token 由 http 层 401 兜底再跳一次。
	//    route.matched 会带上父级 meta，所以后台各子页面无需逐个声明。
	const needAuth = to.matched.some((r) => r.meta?.requiresAuth === true)
	if (needAuth && !localStorage.getItem('token')) {
		const loginPath = currentDevice === 'mobile' ? '/mobile/auth/login' : '/desktop/home/auth/login'
		next({path: loginPath, query: {redirect: to.fullPath}})
		return
	}

	// 3. 正常放行
	next()
})

export default router;