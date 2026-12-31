<template>
	<div class="coachAdmin">
		<el-card shadow="never">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">学员进度</span>
					<div class="headerTools">
						<el-input
							v-model="passport"
							placeholder="学员账号"
							clearable
							style="width: 200px"
							@keyup.enter="reload"
							@clear="reload"
						/>
						<el-select v-model="status" style="width: 120px" @change="reload">
							<el-option label="全部状态" :value="-1" />
							<el-option label="学习中" :value="1" />
							<el-option label="已完成" :value="2" />
						</el-select>
						<el-button @click="reload">查询</el-button>
					</div>
				</div>
			</template>

			<el-table :data="items" v-loading="loading" size="small" border>
				<el-table-column prop="passport" label="学员账号" min-width="130" show-overflow-tooltip />
				<el-table-column prop="projectName" label="辅导项目" min-width="160" show-overflow-tooltip />
				<el-table-column label="状态" width="90">
					<template #default="{ row }">
						<el-tag :type="row.status === 2 ? 'success' : 'primary'" size="small">{{ row.statusText }}</el-tag>
					</template>
				</el-table-column>
				<el-table-column prop="stageName" label="当前阶段" min-width="140" show-overflow-tooltip />
				<el-table-column prop="stageStatusText" label="阶段状态" width="100" />
				<el-table-column label="课时" width="90">
					<template #default="{ row }">{{ row.lessonCompleted }}/{{ row.lessonTotal }}</template>
				</el-table-column>
				<el-table-column label="通过" width="70">
					<template #default="{ row }">{{ row.passCount }}</template>
				</el-table-column>
				<el-table-column prop="deadlineText" label="阶段截止" width="150" />
				<el-table-column prop="startText" label="报名日期" width="110" />
				<el-table-column label="操作" width="120" fixed="right">
					<template #default="{ row }">
						<el-button link type="primary" size="small" @click="openStages(row)">阶段明细</el-button>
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

		<el-drawer v-model="drawer" :title="`阶段明细 · ${current.passport || ''}`" size="640px" destroy-on-close>
			<el-table :data="stageRows" size="small" border v-loading="stageLoading">
				<el-table-column prop="stageName" label="阶段" min-width="140" show-overflow-tooltip />
				<el-table-column prop="statusText" label="状态" width="90" />
				<el-table-column label="课时" width="80">
					<template #default="{ row }">{{ row.lessonCompleted }}/{{ row.lessonTotal }}</template>
				</el-table-column>
				<el-table-column label="通过/次数" width="100">
					<template #default="{ row }">{{ row.passCount }}/{{ row.attemptCount }}</template>
				</el-table-column>
				<el-table-column prop="deadlineText" label="截止" width="140" />
				<el-table-column label="操作" width="110">
					<template #default="{ row }">
						<el-button v-if="!$route.path.startsWith('/desktop/teach')" link type="primary" size="small" @click="openExtend(row)">延期</el-button>
					</template>
				</el-table-column>
			</el-table>
			<div class="drawerTip">延期只会延长该阶段的截止时间，并把逾期的阶段恢复为学习中。</div>
		</el-drawer>

		<el-dialog v-model="extendDialog" title="阶段延期" width="420px" destroy-on-close>
			<el-form label-width="90px">
				<el-form-item label="阶段">
					<span>{{ extendTarget.stageName }}</span>
				</el-form-item>
				<el-form-item label="当前截止">
					<span>{{ extendTarget.deadlineText || '未设置' }}</span>
				</el-form-item>
				<el-form-item label="延长天数">
					<el-input-number v-model="extendDays" :min="1" :max="365" />
				</el-form-item>
			</el-form>
			<template #footer>
				<el-button @click="extendDialog = false">取消</el-button>
				<el-button type="primary" :loading="saving" @click="submitExtend">确认延期</el-button>
			</template>
		</el-dialog>
	</div>
</template>
<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { ElMessage } from 'element-plus';
import coachApi from '@/framework/api/coach.js';

const route = useRoute();

const loading = ref(false);
const saving = ref(false);
const items = ref([]);
const total = ref(0);
const page = ref(1);
const limit = ref(20);
const projectId = ref(Number(route.params.projectId || 0));
const passport = ref('');
const status = ref(-1);

const drawer = ref(false);
const stageLoading = ref(false);
const stageRows = ref([]);
const current = ref({});

const extendDialog = ref(false);
const extendTarget = ref({});
const extendDays = ref(7);

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getMemberList({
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


const openStages = async function (row) {
	current.value = row;
	drawer.value = true;
	stageLoading.value = true;
	try {
		const data = await coachApi.getMemberStages(row.id);
		stageRows.value = data.items || [];
	} finally {
		stageLoading.value = false;
	}
};

const openExtend = function (row) {
	extendTarget.value = row;
	extendDays.value = 7;
	extendDialog.value = true;
};

const submitExtend = async function () {
	saving.value = true;
	try {
		await coachApi.extendMemberStage({ id: extendTarget.value.id, days: extendDays.value });
		ElMessage.success('已延期');
		extendDialog.value = false;
		await openStages(current.value);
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
.drawerTip {
	margin-top: 12px;
	font-size: 12px;
	color: #909399;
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