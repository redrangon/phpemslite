<template>
	<div class="coachDetail">
		<el-card shadow="never">
			<div class="detailHead">
				<div class="detailTitle">
					<span class="projectName">{{ project.name || '—' }}</span>
					<span class="detailHint">
						阶段 {{ project.stageCount ?? 0 }} · 已报名 {{ project.enrollCount ?? 0 }} 人
						<template v-if="project.days"> · 计划 {{ project.days }} 天</template>
					</span>
				</div>
				<nav class="projectNav">
					<router-link
						v-for="tab in tabs"
						:key="tab.key"
						:to="`${basePath}/project/${projectId}/${tab.key}`"
						class="navItem"
						:class="{ active: activeTab === tab.key }"
					>{{ tab.label }}</router-link>
				</nav>
				<el-button @click="router.push(basePath)">返回项目列表</el-button>
			</div>
		</el-card>

		<router-view />
	</div>
</template>
<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import coachApi from '@/framework/api/coach.js';

const route = useRoute();
const router = useRouter();
const tabs = [
	{ key: 'stage', label: '阶段编排' },
	{ key: 'member', label: '学员进度' },
	{ key: 'history', label: '成绩管理' }
];
const projectId = computed(() => Number(route.params.projectId || 0));
const basePath = computed(() => route.path.startsWith('/desktop/teach') ? '/desktop/teach/coach' : '/desktop/master/coach');
const activeTab = computed(() => String(route.path.split('/').pop() || 'stage'));
const project = ref({});

const loadProject = async function () {
	if (!projectId.value) {
		project.value = {};
		return;
	}
	project.value = await coachApi.getAdminProjectDetail(projectId.value);
};

watch(projectId, loadProject);
onMounted(loadProject);
</script>
<style scoped>
.coachDetail :deep(.el-card) {
	margin-bottom: 20px;
}
.detailHead {
	display: flex;
	align-items: center;
	gap: 16px;
	flex-wrap: wrap;
}
.detailTitle {
	display: flex;
	align-items: baseline;
	gap: 10px;
	min-width: 0;
	flex: 1;
}
.projectName {
	font-size: var(--pe-fs-lg);
	font-weight: 600;
	color: var(--el-text-color-primary);
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.detailHint {
	font-size: 13px;
	color: var(--el-text-color-secondary);
	white-space: nowrap;
}
.projectNav {
	display: flex;
	align-items: center;
	gap: 4px;
}
.navItem {
	padding: 0 12px;
	height: 32px;
	line-height: 32px;
	border-radius: 6px;
	font-size: 14px;
	color: var(--el-text-color-regular);
	text-decoration: none;
	transition: color 0.2s, background-color 0.2s;
}
.navItem:hover {
	color: var(--el-color-primary);
}
.navItem.active {
	color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
	font-weight: 500;
}
</style>