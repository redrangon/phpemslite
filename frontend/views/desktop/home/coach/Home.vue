<template>
	<main class="frontLayBody">
		<frontBread :tail="mode === 'mine' ? '我的辅导' : '辅导项目'" />
		<el-card shadow="never" class="pagecontent pagecard-white">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">
						{{ mode === 'mine' ? '我的辅导' : '辅导项目' }}
						<span class="cardSub" v-if="mode === 'mine'">
							进行中 {{ stats.activeCount || 0 }} · 已完成 {{ stats.completedCount || 0 }}
						</span>
					</span>
					<div class="headerTools">
						<el-radio-group v-model="mode" @change="reload">
							<el-radio-button label="catalog">项目目录</el-radio-button>
							<el-radio-button label="mine">我的辅导</el-radio-button>
						</el-radio-group>
					</div>
				</div>
			</template>

			<div class="coachGrid" v-if="projects.length > 0">
				<div v-for="item in projects" :key="item.id" class="coachCard" @click="openProject(item)">
					<div class="coverBox">
						<img v-if="item.cover" :src="item.cover" :alt="item.name" />
						<span v-else class="coverInitial">{{ item.initial }}</span>
					</div>
					<div class="cardBody">
						<div class="cardTitleRow">
							<span class="projectName">{{ item.name }}</span>
							<el-tag v-if="item.enrolled" :type="item.completed ? 'success' : 'primary'" size="small">
								{{ item.completed ? '已完成' : item.stageStatusText }}
							</el-tag>
							<el-tag v-else size="small" type="info">未报名</el-tag>
						</div>
						<div class="projectIntro">{{ item.intro || '暂无简介' }}</div>
						<div class="metaRow">
							<span>阶段 {{ item.stagePassed }}/{{ item.stageTotal }}</span>
							<span v-if="item.deadlineText">截止 {{ item.deadlineText }}</span>
							<span v-if="item.days">{{ item.days }} 天</span>
						</div>
						<el-progress :percentage="item.stageProgress" :stroke-width="8" :show-text="false"></el-progress>
						<div class="stageLine" v-if="item.enrolled && item.stageName">
							当前阶段：{{ item.stageName }}
						</div>
					</div>
				</div>
			</div>
			<el-empty v-else :description="mode === 'mine' ? '还没有报名任何辅导项目' : '暂无上架的辅导项目'"></el-empty>
		</el-card>
	</main>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

const router = useRouter();
const route = useRoute();
const mode = ref(route.path.endsWith('/mine') ? 'mine' : 'catalog');
const projects = ref([]);
const stats = ref({});

const reload = async function () {
	const data = mode.value === 'mine' ? await coachApi.getMyProjects() : await coachApi.getCatalog();
	projects.value = data.projects || [];
	stats.value = data;
};

const openProject = function (item) {
	router.push('/desktop/home/coach/project/' + item.id);
};

onMounted(async () => {
	if (route.path.endsWith('/mine')) mode.value = 'mine';
	await reload();
});
</script>
<style scoped>
.cardSub {
	margin-left: 10px;
	font-size: 13px;
	font-weight: normal;
	color: var(--pe-text-secondary, #909399);
}
.coachGrid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
	gap: 16px;
}
.coachCard {
	display: flex;
	gap: 14px;
	padding: 14px;
	border: 1px solid #ebeef5;
	border-radius: 10px;
	cursor: pointer;
	transition: box-shadow 0.2s, border-color 0.2s;
}
.coachCard:hover {
	border-color: #c8d6d5;
	box-shadow: 0 6px 18px rgba(2, 117, 110, 0.08);
}
.coverBox {
	width: 84px;
	height: 84px;
	flex: 0 0 84px;
	border-radius: 8px;
	overflow: hidden;
	background: linear-gradient(135deg, #1e9fff, #117bcb);
	display: flex;
	align-items: center;
	justify-content: center;
}
.coverBox img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}
.coverInitial {
	color: #fff;
	font-size: 30px;
	font-weight: 600;
}
.cardBody {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
}
.cardTitleRow {
	display: flex;
	align-items: center;
	gap: 8px;
}
.projectName {
	font-size: 16px;
	font-weight: 600;
	color: #303133;
	white-space: nowrap;
	overflow: hidden;
	text-overflow: ellipsis;
}
.projectIntro {
	font-size: 13px;
	color: #909399;
	line-height: 1.5;
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
	overflow: hidden;
}
.metaRow {
	display: flex;
	gap: 12px;
	font-size: 12px;
	color: #909399;
}
.stageLine {
	font-size: 12px;
	color: #1e9fff;
}
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}
.headerTools {
	display: flex;
	align-items: center;
	gap: 8px;
}
.headerTools :deep(.el-radio-button__inner) {
	height: var(--pe-btn-h);
	padding: 0 18px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: var(--pe-fs-base);
}
</style>