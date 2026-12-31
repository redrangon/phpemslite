<template>
	<div class="breadBar" v-if="displayMenus.length">
		<span v-if="back" class="backBtn" role="button" aria-label="返回" title="返回" @click="goBack">
			<el-icon><ArrowLeft /></el-icon>
		</span>
		<el-breadcrumb separator="/">
			<el-breadcrumb-item v-for="(menu, mid) in displayMenus" :key="mid">
				<span
					v-if="mid === displayMenus.length - 1"
					class="crumbText isCurrent"
				>{{ menu.title }}</span>
				<span v-else-if="!menu.path" class="crumbText">{{ menu.title }}</span>
				<span v-else class="crumbText" @click="go(menu)">{{ menu.title }}</span>
			</el-breadcrumb-item>
		</el-breadcrumb>
	</div>
</template>

<script setup>
import { computed } from 'vue'
import { useRouter, useRoute } from 'vue-router'

const props = defineProps({
	// 动态末级：
	// 字符串   -> 追加一级（列表页 / 分类页，末级来自接口）
	// 数组     -> 追加若干级 [{ title, path }]，最后一项为当前页（详情页用）
	tail: {
		type: [String, Array],
		default: ''
	},
	// 是否显示返回箭头（答题页 / 详情页）
	back: {
		type: Boolean,
		default: false
	}
})

const router = useRouter()
const route = useRoute()

// 与后台 Bread.vue 同源：从 route.matched 里由深到浅取第一个 meta.breadcrumb
// 支持函数（route => []）与静态数组两种写法；取不到则不渲染（v-if 兜底）
const menus = computed(() => {
	const matched = route.matched
	let breadcrumbConfig = null

	for (let i = matched.length - 1; i >= 0; i--) {
		if (matched[i].meta && typeof matched[i].meta.breadcrumb !== 'undefined') {
			breadcrumbConfig = matched[i].meta.breadcrumb
			break
		}
	}

	if (!breadcrumbConfig) {
		return []
	}

	if (typeof breadcrumbConfig === 'function') {
		return breadcrumbConfig(route) || []
	}

	return Array.isArray(breadcrumbConfig) ? breadcrumbConfig : []
})

const displayMenus = computed(() => {
	const list = menus.value.slice()
	const tail = props.tail

	if (!tail) {
		return list
	}

	if (Array.isArray(tail)) {
		return [...list, ...tail.filter(item => item && item.title)]
	}

	// 字符串：作为末级追加（meta.breadcrumb 里只配到前缀）
	return [...list, { title: String(tail) }]
})

const go = (menu) => {
	if (menu?.path) {
		router.push({ path: menu.path })
	}
}

const goBack = () => {
	router.go(-1)
}
</script>

<style scoped>
/* 前台内容列的面包屑：与后台同一套视觉语言，但去掉返回箭头、按前台节奏收窄（48 / 8 / 16） */
.breadBar {
	display: flex;
	align-items: center;
	min-height: 48px;
	padding: 5px 25px;
	margin-bottom: 12px;
	background: #ffffff;
	border-radius: var(--pe-radius-lg);
	box-shadow: var(--pe-shadow-2);
}
.backBtn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 24px;
	height: 24px;
	margin-right: 10px;
	border-radius: var(--pe-radius-md);
	color: var(--el-text-color-regular);
	cursor: pointer;
	transition: background-color .15s, color .15s;
}
.backBtn:hover {
	background: var(--el-fill-color-light);
	color: var(--el-color-primary);
}
.breadBar :deep(.el-breadcrumb__separator) {
	margin: 0 8px;
	color: var(--el-text-color-placeholder);
}
.crumbText {
	cursor: pointer;
	font-size: 14px;
	font-weight: 400;
	color: var(--el-text-color-regular);
	transition: color .15s;
}
.crumbText:hover {
	color: var(--el-color-primary);
}
.crumbText.isCurrent {
	cursor: default;
	font-weight: 500;
	color: var(--el-text-color-primary);
}
.crumbText.isCurrent:hover {
	color: var(--el-text-color-primary);
}
</style>