<template>
	<div class="coachAdmin">
		<el-card shadow="never">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">成绩管理</span>
					<div class="headerTools">
						<el-input
							v-model="passport"
							placeholder="学员账号"
							clearable
							style="width: 200px"
							@keyup.enter="reload"
							@clear="reload"
						/>
						<el-select v-model="status" style="width: 130px" @change="reload">
							<el-option label="全部状态" :value="-1" />
							<el-option label="待阅卷" :value="0" />
							<el-option label="已出分" :value="1" />
						</el-select>
						<el-button @click="reload">查询</el-button>
					</div>
				</div>
			</template>

			<el-table :data="items" v-loading="loading" size="small" border>
				<el-table-column prop="passport" label="学员账号" min-width="120" show-overflow-tooltip />
				<el-table-column prop="exam" label="考试" min-width="110" show-overflow-tooltip />
				<el-table-column label="得分" width="70">
					<template #default="{ row }">{{ row.score }}</template>
				</el-table-column>
				<el-table-column label="结果" width="80">
					<template #default="{ row }">
						<el-tag :type="row.status === 0 ? 'warning' : row.isPass ? 'success' : 'danger'" size="small">
							{{ row.statusText }}
						</el-tag>
					</template>
				</el-table-column>
				<el-table-column prop="teacher" label="阅卷人" width="95" show-overflow-tooltip />
				<el-table-column prop="startText" label="交卷时间" width="135" />
				<el-table-column label="操作" width="90">
					<template #default="{ row }">
						<el-button link type="primary" size="small" @click="openResult(row)">
							{{ row.status === 0 ? '阅卷' : '成绩单' }}
						</el-button>
					</template>
				</el-table-column>
			</el-table>

			<div class="pager">
				<el-pagination
					v-model:current-page="page"
					v-model:page-size="limit"
					:total="total"
					:page-sizes="[10, 20, 50]"
					layout="total, sizes, prev, pager, next"
					background
					@current-change="load"
					@size-change="reload"
				/>
			</div>
		</el-card>

		<el-drawer v-model="drawer" :title="`成绩单 · ${current.passport || ''}`" size="720px" destroy-on-close>
			<div class="scoreBar">
				<div class="scoreBox">
					<div class="scoreValue">{{ result.score }}</div>
					<div class="scoreLabel">总分 / 及格 {{ result.passMark || '—' }}</div>
				</div>
				<div class="scoreInfo">
					<div><b>考试：</b>{{ result.exam }}</div>
					<div><b>交卷：</b>{{ result.startText }}</div>
					<div><b>用时：</b>{{ result.timeText }}</div>
					<div><b>状态：</b>{{ result.statusText }}</div>
				</div>
			</div>

			<el-table :data="questions" size="small" border>
				<el-table-column label="#" width="50">
					<template #default="{ $index }">{{ $index + 1 }}</template>
				</el-table-column>
				<el-table-column prop="typeName" label="题型" width="90" />
				<el-table-column label="题目" min-width="200">
					<template #default="{ row }">
						<div class="qBody" v-html="row.question"></div>
					</template>
				</el-table-column>
				<el-table-column prop="userAnswer" label="学员答案" width="110" show-overflow-tooltip />
				<el-table-column label="答案" width="110" show-overflow-tooltip>
					<template #default="{ row }">{{ row.questionanswer || '—' }}</template>
				</el-table-column>
				<el-table-column label="满分" width="70">
					<template #default="{ row }">{{ row.score }}</template>
				</el-table-column>
				<el-table-column label="得分" width="110">
					<template #default="{ row, $index }">
						<el-input-number v-model="scoreInput[$index]" :min="0" :max="row.score" :step="0.5" size="small" controls-position="right" style="width: 90px" />
					</template>
				</el-table-column>
			</el-table>

			<div class="drawerActions">
				<el-button @click="fillFull">客观题给满分</el-button>
				<el-button type="primary" :loading="saving" @click="submitReview">提交阅卷</el-button>
			</div>
		</el-drawer>
	</div>
</template>
<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { ElMessage } from 'element-plus';
import coachApi from '@/framework/api/coach.js';

const route = useRoute();
const projectId = ref(Number(route.params.projectId || 0));

const loading = ref(false);
const saving = ref(false);
const items = ref([]);
const total = ref(0);
const page = ref(1);
const limit = ref(20);
const passport = ref('');
const status = ref(-1);

const drawer = ref(false);
const current = ref({});
const result = ref({});
const questions = ref([]);
const scoreInput = ref([]);

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getCoachHistoryList({
			projectId: projectId.value || 0,
			passport: passport.value,
			status: status.value === -1 ? '' : status.value,
			page: page.value,
			limit: limit.value
		});
		items.value = data.items || [];
		total.value = data.total || 0;
	} finally {
		loading.value = false;
	}
};

const reload = function () {
	page.value = 1;
	load();
};

const openResult = async function (row) {
	current.value = row;
	drawer.value = true;
	const data = await coachApi.getCoachHistoryResult(row.id);
	result.value = data || {};
	questions.value = data.questions || [];
	scoreInput.value = questions.value.map((item) => (item.isRight ? Number(item.score) : 0));
};

const fillFull = function () {
	scoreInput.value = questions.value.map((item) => Number(item.score));
};

const submitReview = async function () {
	saving.value = true;
	try {
		const scores = {};
		questions.value.forEach((item, index) => {
			scores[item.questionid] = Number(scoreInput.value[index] || 0);
		});
		const data = await coachApi.reviewCoachHistory({ cehId: current.value.id, scores });
		ElMessage.success(`阅卷完成，总分 ${data.score}，${data.isPass ? '已通过' : '未通过'}`);
		drawer.value = false;
		await load();
	} finally {
		saving.value = false;
	}
};

watch(
	() => route.params.projectId,
	(val) => {
		projectId.value = Number(val || 0);
		reload();
	}
);

onMounted(load);
</script>
<style scoped>
.pager {
	margin-top: 14px;
	display: flex;
	justify-content: flex-end;
}
.scoreBar {
	display: flex;
	gap: 20px;
	margin-bottom: 14px;
}
.scoreBox {
	width: 140px;
	flex: 0 0 140px;
	background: #f7fafa;
	border-radius: 10px;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	padding: 12px 0;
}
.scoreValue {
	font-size: 30px;
	font-weight: 700;
	color: #1e9fff;
}
.scoreLabel {
	font-size: 11px;
	color: #909399;
}
.scoreInfo {
	flex: 1;
	display: grid;
	grid-template-columns: repeat(2, 1fr);
	gap: 6px 16px;
	font-size: 13px;
	color: #606266;
	align-content: center;
}
.qBody {
	font-size: 13px;
	line-height: 1.6;
	color: #303133;
}
.drawerActions {
	margin-top: 14px;
	display: flex;
	justify-content: flex-end;
	gap: 10px;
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