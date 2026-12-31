<template>
	<div class="teachDash">
		<el-card shadow="never" class="pagecontent">
			<div class="dashHead">
				<div>
					<h2>你好，{{ me?.username || '老师' }}</h2>
					<p class="muted">这里汇总了当前账号被授权的课程、考试与辅导项目。</p>
				</div>
				<el-button @click="load">刷新</el-button>
			</div>
			<div class="statGrid">
				<el-card shadow="hover" class="statCard" @click="$router.push('/desktop/teach/coach')">
					<div class="num">{{ counts.coach }}</div><div>负责的辅导项目</div>
				</el-card>
				<el-card shadow="hover" class="statCard" @click="$router.push('/desktop/teach/course')">
					<div class="num">{{ counts.course }}</div><div>授课的课程科目</div>
				</el-card>
				<el-card shadow="hover" class="statCard" @click="$router.push('/desktop/teach/exam')">
					<div class="num">{{ counts.exam }}</div><div>授课的考试科目</div>
				</el-card>
			</div>
		<div class="moduleGrid">
				<div class="moduleCard" @click="$router.push('/desktop/teach/course')">
					<div class="moduleTitle">课程教学</div>
					<div class="moduleDesc">维护授权课程科目下的课件，查看选课学生进度。</div>
					<div class="moduleLink">课程列表 →</div>
				</div>
				<div class="moduleCard" @click="$router.push('/desktop/teach/exam')">
					<div class="moduleTitle">考试与阅卷</div>
					<div class="moduleDesc">维护授权考试科目下的试题、试卷、考场与成绩。</div>
					<div class="moduleLink">考试列表 →</div>
				</div>
				<div class="moduleCard" @click="$router.push('/desktop/teach/coach')">
					<div class="moduleTitle">辅导项目</div>
					<div class="moduleDesc">查看负责的辅导项目、阶段、学员与历史。</div>
					<div class="moduleLink">学习项目 →</div>
				</div>
			</div>
		</el-card>
		<el-card shadow="never" class="pagecontent" v-for="group in groups" :key="group.key">
			<template #header>{{ group.label }}</template>
			<div v-if="!group.items.length" class="muted">暂无授权，请联系管理员在后台的「教师授权」中分配。</div>
			<el-space wrap v-else>
				<el-tag v-for="item in group.items" :key="item.id" size="large">{{ item.title }}</el-tag>
			</el-space>
		</el-card>
	</div>
</template>
<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import teachApi from '@/framework/api/teach.js'

const me = ref(null)
const data = ref({ counts: {}, courses: [], exams: [], coaches: [] })
const counts = computed(() => ({ course: 0, exam: 0, coach: 0, ...(data.value.counts || {}) }))
const groups = computed(() => [
	{ key: 'coach', label: '我的辅导项目', items: data.value.coaches || [] },
	{ key: 'course', label: '我的课程科目', items: data.value.courses || [] },
	{ key: 'exam', label: '我的考试科目', items: data.value.exams || [] },
])
const load = async () => {
	try {
		me.value = await teachApi.getMe()
		data.value = await teachApi.getDashboard()
	} catch (e) { console.warn(e) }
}
onMounted(load)
</script>
<style scoped>
.teachDash { display: flex; flex-direction: column; gap: 16px; }
.dashHead { display: flex; justify-content: space-between; align-items: center; }
.dashHead h2 { margin: 0 0 6px; }
.muted { color: #909399; font-size: 13px; }
.statGrid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 18px; }
.statCard { cursor: pointer; text-align: center; }
.statCard .num { font-size: 32px; font-weight: 700; color: var(--el-color-primary); margin-bottom: 6px; }
.statCard { cursor: pointer; text-align: center; }
.moduleGrid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 18px; }
.moduleCard { border: 1px solid var(--el-border-color-lighter); border-radius: 6px; padding: 16px; cursor: pointer; transition: border-color .2s; }
.moduleCard:hover { border-color: var(--el-color-primary); }
.moduleTitle { font-size: 15px; font-weight: 600; margin-bottom: 8px; }
.moduleDesc { font-size: 13px; color: #7a8699; line-height: 1.7; }
.moduleLink { margin-top: 10px; font-size: 13px; color: var(--el-color-primary); }
</style>
