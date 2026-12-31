<template>
	<el-aside width="220px" class="mySide">
		<div class="logo">PHPEMS Lite</div>
		<el-menu :default-active="activePath" :default-openeds="openKeys" class="myMenu" @select="onSelect">
			<template v-if="module === 'plan'">
				<el-menu-item index="/desktop/master/plan">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/plan/plan">
					<el-icon><Grid /></el-icon>
					<span>培训计划</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/plan/cert">
					<el-icon><Picture /></el-icon>
					<span>凭证管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'user'">
				<el-menu-item index="/desktop/master/user">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/user/user">
					<el-icon><User /></el-icon>
					<span>用户管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/user/verify">
					<el-icon><Key /></el-icon>
					<span>实名认证</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/user/group">
					<el-icon><User /></el-icon>
					<span>用户组管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/user/setting">
					<el-icon><Setting /></el-icon>
					<span>模块设置</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'exam'">
				<el-menu-item index="/desktop/master/exam">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-sub-menu index="exam-design">
					<template #title>
						<el-icon><Reading /></el-icon>
						<span>考试设计</span>
					</template>
					<el-menu-item index="/desktop/master/exam/category">分类管理</el-menu-item>
					<el-menu-item index="/desktop/master/exam/basic">考场管理</el-menu-item>
					<el-menu-item index="/desktop/master/exam/questype">题型管理</el-menu-item>
				</el-sub-menu>
				<el-sub-menu index="exam-question">
					<template #title>
						<el-icon><QuestionFilled /></el-icon>
						<span>试题管理</span>
					</template>
					<el-menu-item index="/desktop/master/exam/subject">科目管理</el-menu-item>
					<el-menu-item index="/desktop/master/exam/questions">普通试题</el-menu-item>
					<el-menu-item index="/desktop/master/exam/rowsquestions">题冒试题</el-menu-item>
					<el-menu-item index="/desktop/master/exam/feedback">错题反馈</el-menu-item>
				</el-sub-menu>
				<el-menu-item index="/desktop/master/exam/paper">
					<el-icon><List /></el-icon>
					<span>试卷管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/exam/stats">
					<el-icon><DataAnalysis /></el-icon>
					<span>考试统计</span>
				</el-menu-item>
				<el-sub-menu index="exam-module">
					<template #title>
						<el-icon><Setting /></el-icon>
						<span>模块管理</span>
					</template>
					<el-menu-item index="/desktop/master/exam/setting">模块设置</el-menu-item>
				</el-sub-menu>
			</template>
			<template v-else-if="module === 'task'">
				<el-menu-item index="/desktop/master/task">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/task/schedule">
					<el-icon><Tools /></el-icon>
					<span>任务调度</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/task/queue">
					<el-icon><DataLine /></el-icon>
					<span>任务队列</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'cert'">
				<el-menu-item index="/desktop/master/cert">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/cert/cert">
					<el-icon><Picture /></el-icon>
					<span>证书管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'attach'">
				<el-menu-item index="/desktop/master/attach">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/attach/type">
					<el-icon><Sort /></el-icon>
					<span>附件类型</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/attach/attach">
					<el-icon><Document /></el-icon>
					<span>附件管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'member'">
				<el-menu-item index="/desktop/master/member">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/member/member">
					<el-icon><List /></el-icon>
					<span>档案管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'trade'">
				<el-menu-item index="/desktop/master/trade">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/trade/order">
					<el-icon><List /></el-icon>
					<span>订单管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/trade/setting">
					<el-icon><Setting /></el-icon>
					<span>支付设置</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'course'">
				<el-menu-item index="/desktop/master/course">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/course/category">
					<el-icon><List /></el-icon>
					<span>分类管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/course/subject">
					<el-icon><VideoCamera /></el-icon>
					<span>课程管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'content'">
				<el-menu-item index="/desktop/master/content">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/content/category">
					<el-icon><List /></el-icon>
					<span>分类管理</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/content/content">
					<el-icon><Document /></el-icon>
					<span>内容管理</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'plugin'">
				<el-menu-item index="/desktop/master/plugin">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/plugin/module">
					<el-icon><Grid /></el-icon>
					<span>插件列表</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/plugin/hook">
					<el-icon><Link /></el-icon>
					<span>钩滤清单</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'scriptcourse'">
				<el-menu-item index="/desktop/master/scriptcourse/library">
					<el-icon><Reading /></el-icon>
					<span>脚本课程库</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/scriptcourse/tts">
					<el-icon><Microphone /></el-icon>
					<span>语音 TTS 设置</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'audit'">
				<el-menu-item index="/desktop/master/audit">
					<el-icon><InfoFilled /></el-icon>
					<span>模块简介</span>
				</el-menu-item>
				<el-menu-item index="/desktop/master/audit/log">
					<el-icon><Lock /></el-icon>
					<span>审计日志</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'discuss'">
				<el-menu-item index="/desktop/master/discuss/index">
					<el-icon><ChatDotRound /></el-icon>
					<span>讨论审核</span>
				</el-menu-item>
			</template>
			<template v-else-if="module === 'coach'">
				<el-menu-item index="/desktop/master/coach/project">
					<el-icon><Reading /></el-icon>
					<span>辅导项目</span>
				</el-menu-item>
			</template>
			<template v-else>
				<el-menu-item index="/desktop/master/dashboard">
					<el-icon><InfoFilled /></el-icon>
					<span>系统简介</span>
				</el-menu-item>
				<el-menu-item index="help">
					<el-icon><Monitor /></el-icon>
					<span>帮助信息</span>
				</el-menu-item>
			</template>
		</el-menu>
	</el-aside>
</template>

<script setup>
import { computed, inject, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()
const module = inject('module')
const selectedKey = inject('menu')

// 当前路由作为菜单高亮项
const activePath = computed(() => (route.path.startsWith('/desktop/master/coach/project') ? '/desktop/master/coach/project' : route.path))

// 菜单选中：常规项走路由跳转，"帮助信息" 打开官网
const onSelect = (index) => {
	if (index === 'help') {
		window.open('http://www.phpems.net', '_blank')
		return
	}
	router.push(index)
}

// 子菜单默认展开：命中路径后自动展开所属分组
const groups = [
	{ index: 'exam-design', paths: ['/desktop/master/exam/category', '/desktop/master/exam/basic', '/desktop/master/exam/questype'] },
	{ index: 'exam-question', paths: ['/desktop/master/exam/subject', '/desktop/master/exam/questions', '/desktop/master/exam/rowsquestions', '/desktop/master/exam/feedback'] },
	{ index: 'exam-module', paths: ['/desktop/master/exam/setting', '/desktop/master/exam/tools'] }
]
const openKeys = computed(() => groups.filter(g => g.paths.includes(route.path)).map(g => g.index))

// 保持原有 provide/inject 约定：路由 meta 变化时同步当前模块与菜单标识
watch(
	() => route.meta,
	(meta) => {
		selectedKey.value = meta?.menu !== undefined ? meta.menu : 'core'
	},
	{ immediate: true }
)

onMounted(() => {
	if (route.meta?.menu) selectedKey.value = route.meta.menu
})
</script>

<style scoped>
/*
 * 侧栏配色与间距对齐 compe12 后台（resources/components/base/pe-menu.js）：
 * 底色 #2f363c、文字 #bfcbd9、悬停与选中主色 #1e9fff 白字、子菜单 #304156、
 * 菜单项上下各 20px + 左右 30px、无圆角无外边距（整行通栏）。
 * 差异只在 logo：compe12 用白色 logo 图，这里用白色文字。
 */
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
.myMenu :deep(.el-sub-menu__title:hover) {
	background-color: var(--el-color-primary);
	color: #ffffff;
}
.myMenu :deep(.el-menu-item.is-active) {
	background-color: var(--el-color-primary);
	color: #ffffff;
}
/* 二级菜单比侧栏浅一档，跟 compe12 的 --pe-menu-bg 子级取值一致 */
.myMenu :deep(.el-sub-menu .el-menu) {
	background-color: #304156;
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
</style>