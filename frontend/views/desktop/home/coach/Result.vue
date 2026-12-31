<template>
	<main class="frontLayBody">
		<frontBread :tail="'辅导成绩'" back />
		<el-card shadow="never" class="pagecontent pagecard-white" v-loading="loading">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">辅导成绩单</span>
					<div class="headerTools">
						<el-tag :type="result.isPass ? 'success' : 'danger'" size="small">{{ result.statusText || '—' }}</el-tag>
					</div>
				</div>
			</template>

			<div class="scorePanel">
				<div class="scoreMain">
					<div class="scoreValue">{{ result.score }}</div>
					<div class="scoreLabel">总分 / 及格 {{ result.passMark || '—' }}</div>
				</div>
				<div class="scoreMeta">
					<div><b>考试：</b>{{ result.exam || '阶段考试' }}</div>
					<div><b>交卷时间：</b>{{ result.startText || '—' }}</div>
					<div><b>用时：</b>{{ result.timeText || '—' }}</div>
					<div><b>状态：</b>{{ result.statusText || '—' }}</div>
					<div v-if="result.teacher"><b>阅卷老师：</b>{{ result.teacher }}</div>
					<div v-if="result.needResit"><b>提示：</b>本次成绩作废，需重新考试</div>
				</div>
			</div>

			<el-alert
				v-if="!result.withAnswer"
				title="本卷答案暂不可见：待阅卷完成，或需通过本阶段后才开放解析"
				type="warning"
				:closable="false"
				show-icon
				class="reviewAlert"
			></el-alert>

			<template v-if="typeRows.length > 0">
				<div class="sectionTitle">试卷分析</div>
				<el-table :data="typeRows" border size="small" class="typeTable">
					<el-table-column prop="typeName" label="题型" min-width="140">
						<template #default="{ row }">{{ row.typeName || '未分类' }}</template>
					</el-table-column>
					<el-table-column prop="count" label="题数" width="80" align="center" />
					<el-table-column label="答对" width="80" align="center">
						<template #default="{ row }">{{ row.rightCount === null ? '—' : row.rightCount }}</template>
					</el-table-column>
					<el-table-column label="正确率" width="100" align="center">
						<template #default="{ row }">{{ row.accuracy === null ? '—' : row.accuracy + '%' }}</template>
					</el-table-column>
					<el-table-column prop="gotScore" label="得分" width="90" align="center" />
				</el-table>
			</template>

			<template v-if="result.withAnswer && questions.length > 0">
				<div class="sectionTitle">答题解析</div>
				<div class="qList">
					<div v-for="(item, index) in questions" :key="item.questionid" class="qRow">
						<div class="qHead">
							<span class="qIndex">{{ index + 1 }}</span>
							<span class="qType">{{ item.typeName }}</span>
							<span :class="['qState', item.isRight ? 'right' : 'wrong']">
								{{ item.isRight ? '正确' : '错误' }}
							</span>
							<span class="qScore">{{ item.score }} 分</span>
						</div>
						<div class="qTitle" v-html="item.question"></div>
						<div class="qAnswer">
							<div><span class="label">我的答案：</span>{{ item.userAnswer || '未作答' }}</div>
							<div><span class="label">正确答案：</span>{{ item.questionanswer || '—' }}</div>
						</div>
					</div>
				</div>
			</template>
			<el-empty v-else description="暂无答题明细"></el-empty>

			<div class="footActions">
				<el-button @click="back">返回阶段</el-button>
				<el-button type="primary" @click="backToMine">我的辅导</el-button>
			</div>
		</el-card>
	</main>
</template>
<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import coachApi from '@/framework/api/coach.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';

const route = useRoute();
const router = useRouter();
const cehId = Number(route.params.cehId || 0);
const loading = ref(false);
const result = ref({});
const questions = ref([]);
const typeRows = ref([]);

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getHistoryResult(cehId);
		result.value = data || {};
		questions.value = data.questions || [];
		typeRows.value = (data.typeRows || []).filter((row) => Number(row.count) > 0);
	} finally {
		loading.value = false;
	}
};

const back = function () {
	const stageId = Number(result.value.stageId || 0);
	if (stageId) router.push('/desktop/home/coach/stage/' + stageId);
	else router.push('/desktop/home/coach/mine');
};

const backToMine = function () {
	router.push('/desktop/home/coach/mine');
};

onMounted(load);
</script>
<style scoped>
.scorePanel {
	display: flex;
	gap: 30px;
	padding: 10px 0 18px;
	border-bottom: 1px solid #f0f2f5;
}
.scoreMain {
	width: 180px;
	flex: 0 0 180px;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	background: #f7fafa;
	border-radius: 10px;
	padding: 18px 0;
}
.scoreValue {
	font-size: 44px;
	font-weight: 700;
	color: #1e9fff;
	line-height: 1.1;
}
.scoreLabel {
	margin-top: 6px;
	font-size: 12px;
	color: #909399;
}
.scoreMeta {
	flex: 1;
	display: grid;
	grid-template-columns: repeat(2, 1fr);
	gap: 10px 20px;
	font-size: 13px;
	color: #606266;
	align-content: center;
}
.reviewAlert {
	margin-top: 14px;
}
.sectionTitle {
	margin: 20px 0 12px;
	font-size: 15px;
	font-weight: 600;
	color: #303133;
}
.typeTable {
	margin-bottom: 6px;
}
.qList {
	display: flex;
	flex-direction: column;
	gap: 12px;
}
.qRow {
	border: 1px solid #ebeef5;
	border-radius: 10px;
	padding: 14px 16px;
}
.qHead {
	display: flex;
	align-items: center;
	gap: 10px;
	font-size: 13px;
	color: #909399;
	margin-bottom: 8px;
}
.qIndex {
	width: 24px;
	height: 24px;
	border-radius: 50%;
	background: #1e9fff;
	color: #fff;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 12px;
}
.qState.right {
	color: #67c23a;
	font-weight: 600;
}
.qState.wrong {
	color: #f56c6c;
	font-weight: 600;
}
.qScore {
	margin-left: auto;
	color: #303133;
	font-weight: 600;
}
.qTitle {
	font-size: 14px;
	line-height: 1.7;
	color: #303133;
}
.qAnswer {
	margin-top: 10px;
	font-size: 13px;
	color: #606266;
	display: flex;
	flex-direction: column;
	gap: 4px;
}
.label {
	color: #909399;
}
.footActions {
	display: flex;
	justify-content: center;
	gap: 12px;
	margin-top: 22px;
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
}</style>