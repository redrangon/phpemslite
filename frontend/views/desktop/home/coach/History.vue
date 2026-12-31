<template>
	<main class="frontLayBody">
		<frontBread tail="我的成绩" />
		<el-card shadow="never" class="pagecontent pagecard-white" v-loading="loading">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">我的成绩</span>
					<div class="headerTools">
						<el-select
							v-model="projectId"
							clearable
							placeholder="全部项目"
							size="small"
							class="projSelect"
							@change="load"
						>
							<el-option v-for="item in projects" :key="item.id" :label="item.name" :value="item.id" />
						</el-select>
					</div>
				</div>
			</template>

			<el-table :data="items" stripe empty-text="还没有考试记录" style="width: 100%">
				<el-table-column prop="exam" label="考试" min-width="180" show-overflow-tooltip />
				<el-table-column prop="stageName" label="所属阶段" min-width="220" show-overflow-tooltip>
					<template #default="{ row }">{{ row.stageName || '—' }}</template>
				</el-table-column>
				<el-table-column prop="score" label="得分" width="90" align="center">
					<template #default="{ row }">
						<span :class="['scoreText', row.isPass ? 'pass' : '']">{{ row.score }}</span>
					</template>
				</el-table-column>
				<el-table-column prop="statusText" label="状态" width="100" align="center">
					<template #default="{ row }">
						<el-tag :type="statusType(row.statusText)" size="small" effect="plain">{{ row.statusText }}</el-tag>
					</template>
				</el-table-column>
				<el-table-column prop="startText" label="交卷时间" width="160" />
				<el-table-column prop="timeText" label="用时" width="90" align="center" />
				<el-table-column label="操作" width="110" align="center">
					<template #default="{ row }">
						<el-button link type="primary" size="small" @click="openResult(row)">成绩单</el-button>
						<el-button link type="primary" size="small" @click="openStage(row)">去阶段</el-button>
					</template>
				</el-table-column>
			</el-table>
		</el-card>
	</main>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

const router = useRouter();
const loading = ref(false);
const items = ref([]);
const projects = ref([]);
const projectId = ref('');

const statusType = function (text) {
	return (
		{
			已通过: 'success',
			未通过: 'danger',
			待阅卷: 'warning',
			作废: 'info'
		}[text] || 'primary'
	);
};

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getMyHistory(projectId.value || 0);
		items.value = data.items || [];
	} finally {
		loading.value = false;
	}
};

const loadProjects = async function () {
	try {
		const data = await coachApi.getMyProjects();
		projects.value = data.projects || [];
	} catch (e) {
		projects.value = [];
	}
};

const openResult = function (row) {
	router.push('/desktop/home/coach/result/' + row.id);
};

const openStage = function (row) {
	if (!row.stageId) return;
	router.push('/desktop/home/coach/stage/' + row.stageId);
};

onMounted(async () => {
	await loadProjects();
	await load();
});
</script>
<style scoped>
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}
.cardTitle {
	font-size: 16px;
	font-weight: 600;
	color: #303133;
}
.projSelect {
	width: 220px;
}
.scoreText {
	font-weight: 600;
	color: #f56c6c;
}
.scoreText.pass {
	color: #67c23a;
}
</style>
