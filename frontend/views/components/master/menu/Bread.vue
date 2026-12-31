<template>
	<div class="breadBar">
		<el-page-header @back="$router.go(-1)">
			<template #content>
				<el-breadcrumb separator="/">
					<el-breadcrumb-item v-for="(menu, mid) in menus" :key="mid">
						<span class="crumbText" @click="go(menu)">{{ menu.title }}</span>
					</el-breadcrumb-item>
				</el-breadcrumb>
			</template>
		</el-page-header>
	</div>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'

const router = useRouter()
const route = useRoute()

const menus = computed(() => {
	// 从匹配的路由中，找到第一个有 breadcrumb 的（通常是最深的那个）
	const matched = route.matched
	let breadcrumbConfig = null

	// 从后往前找（优先使用子路由的 breadcrumb）
	for (let i = matched.length - 1; i >= 0; i--) {
		if (matched[i].meta && typeof matched[i].meta.breadcrumb !== 'undefined') {
			breadcrumbConfig = matched[i].meta.breadcrumb
			break
		}
	}

	if (!breadcrumbConfig) {
		return []
	}

	// 如果是函数，调用它并传入 route
	if (typeof breadcrumbConfig === 'function') {
		return breadcrumbConfig(route)
	}

	// 如果是静态数组（可选支持）
	return Array.isArray(breadcrumbConfig) ? breadcrumbConfig : []
})

const go = (menu) => {
	if (menu?.path) {
		router.push({ path: menu.path })
	}
}
</script>

<style scoped>
/* 面包屑只占一行，不再套一层 el-card（原来与 el-main 的 padding 叠加，白占 60px） */
.breadBar {
	display: flex;
	align-items: center;
	min-height: var(--pe-header-h);
	padding: 0 30px;
	margin-bottom: var(--pe-space-gutter);
	background: #ffffff;
	border-radius: 5px;
	box-shadow: 0 2px 8px rgba(0, 0, 0, .06);
}
.breadBar :deep(.el-page-header__content) {
	font-size: 14px;
}
.breadBar :deep(.el-page-header__left) {
	margin-right: var(--pe-space-3);
}
.crumbText {
	cursor: pointer;
	font-weight: 400;
	color: var(--el-text-color-regular);
}
.crumbText:hover {
	color: var(--el-color-primary);
}
</style>