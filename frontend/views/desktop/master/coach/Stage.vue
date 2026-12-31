<template>
	<div class="coachAdmin">
		<el-card shadow="never">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">阶段编排</span>
					<div class="headerTools">
						<el-button type="primary" @click="openStageDialog()">新增阶段</el-button>
						<el-button @click="validateAll">发布前校验</el-button>
					</div>
				</div>
			</template>

			<el-table :data="stages" size="small" border v-loading="stageLoading">
				<el-table-column prop="sequence" label="序号" width="65" />
				<el-table-column prop="name" label="阶段名称" min-width="150" show-overflow-tooltip />
				<el-table-column label="周期" width="80">
					<template #default="{ row }">{{ row.days }} 天</template>
				</el-table-column>
				<el-table-column label="课时" width="90">
					<template #default="{ row }">{{ row.requiredCount }}/{{ row.lessonCount }} 必修</template>
				</el-table-column>
				<el-table-column label="考试" width="90">
					<template #default="{ row }">
						<el-tag :type="row.examReady ? 'success' : 'warning'" size="small">
							{{ row.examReady ? '已配置' : '未配置' }}
						</el-tag>
					</template>
				</el-table-column>
				<el-table-column label="校验" width="75">
					<template #default="{ row }">
						<el-tag :type="row.errors && row.errors.length ? 'danger' : 'success'" size="small">
							{{ row.errors && row.errors.length ? row.errors.length + ' 项' : '通过' }}
						</el-tag>
					</template>
				</el-table-column>
				<el-table-column label="操作" width="205">
					<template #default="{ row }">
						<el-button link type="primary" size="small" @click="openLessons(row)">课时</el-button>
						<el-button link type="primary" size="small" @click="openExam(row)">考试</el-button>
						<el-button link type="primary" size="small" @click="openStageDialog(row)">编辑</el-button>
						<el-button link type="danger" size="small" @click="removeStage(row)">删除</el-button>
					</template>
				</el-table-column>
			</el-table>

			<el-alert
				v-if="validateErrors.length"
				type="error"
				:closable="false"
				class="validateBox"
				:title="`校验未通过 ${validateErrors.length} 项`"
			>
				<div v-for="(err, index) in validateErrors" :key="index">· {{ err }}</div>
			</el-alert>
		</el-card>

		<!-- 阶段编辑 -->
		<el-dialog v-model="stageDialog" :title="stageForm.id ? '编辑阶段' : '新增阶段'" width="520px" destroy-on-close>
			<el-form :model="stageForm" label-width="90px">
				<el-form-item label="阶段名称" required>
					<el-input v-model="stageForm.name" placeholder="例如：细胞结构入门" />
				</el-form-item>
				<el-form-item label="阶段目标">
					<el-input v-model="stageForm.goal" type="textarea" :rows="2" />
				</el-form-item>
				<el-form-item label="排序">
					<el-input-number v-model="stageForm.sequence" :min="1" :max="99" />
				</el-form-item>
				<el-form-item label="阶段天数">
					<el-input-number v-model="stageForm.days" :min="1" :max="365" />
					<span class="unit">天</span>
				</el-form-item>
				<el-form-item label="允许逾期">
					<el-switch v-model="stageForm.allowoverdue" :active-value="1" :inactive-value="0" />
				</el-form-item>
				<el-form-item label="启用">
					<el-switch v-model="stageForm.status" :active-value="1" :inactive-value="0" />
				</el-form-item>
			</el-form>
			<template #footer>
				<el-button @click="stageDialog = false">取消</el-button>
				<el-button type="primary" :loading="saving" @click="saveStage">保存</el-button>
			</template>
		</el-dialog>

		<!-- 课时编排 -->
		<el-dialog v-model="lessonDialog" :title="`课时编排 · ${currentStage.name || ''}`" width="860px" destroy-on-close>
			<div class="barRow">
				<el-select
					v-model="coursePick"
					filterable
					remote
					clearable
					placeholder="搜索课程并添加"
					:remote-method="searchCourse"
					:loading="courseLoading"
					style="width: 320px"
				>
					<el-option v-for="opt in options.course" :key="opt.id" :label="opt.name" :value="opt.id" />
				</el-select>
				<el-button :disabled="!coursePick" @click="addLesson">添加到末尾</el-button>
			</div>
			<el-table :data="lessonRows" size="small" border>
				<el-table-column label="排序" width="80">
					<template #default="{ row }">
						<el-input-number v-model="row.sequence" :min="1" :max="999" size="small" controls-position="right" style="width: 70px" />
					</template>
				</el-table-column>
				<el-table-column prop="title" label="课时" min-width="200" show-overflow-tooltip />
				<el-table-column prop="module" label="类型" width="90" />
				<el-table-column label="必修" width="80">
					<template #default="{ row }">
						<el-switch v-model="row.required" :active-value="1" :inactive-value="0" />
					</template>
				</el-table-column>
				<el-table-column label="建议时长" width="120">
					<template #default="{ row }">
						<el-input-number v-model="row.time" :min="0" :max="600" size="small" controls-position="right" style="width: 90px" />
					</template>
				</el-table-column>
				<el-table-column label="操作" width="80">
					<template #default="{ $index }">
						<el-button link type="danger" size="small" @click="lessonRows.splice($index, 1)">移除</el-button>
					</template>
				</el-table-column>
			</el-table>
			<template #footer>
				<el-button @click="lessonDialog = false">取消</el-button>
				<el-button type="primary" :loading="saving" @click="saveLessons">保存课时</el-button>
			</template>
		</el-dialog>

		<!-- 阶段考试配置 -->
		<el-dialog v-model="examDialog" :title="`阶段考试 · ${currentStage.name || ''}`" width="680px" destroy-on-close>
			<el-form :model="examForm" label-width="100px">
				<el-form-item label="考试科目">
					<el-select v-model="examForm.subjectId" placeholder="选择科目" @change="onExamSubjectChange">
						<el-option v-for="opt in options.examSubject" :key="opt.id" :label="opt.name" :value="opt.id" />
					</el-select>
				</el-form-item>
				<el-form-item label="试卷">
					<el-select v-model="examForm.paperId" placeholder="选择该科目下的试卷" clearable>
						<el-option v-for="opt in options.paper" :key="opt.id" :label="opt.name" :value="opt.id" />
					</el-select>
				</el-form-item>
				<el-form-item label="知识点范围">
					<el-select v-model="examForm.pointset" multiple filterable collapse-tags placeholder="选择抽题知识点">
						<el-option v-for="opt in options.point" :key="opt.id" :label="opt.name" :value="opt.id" />
					</el-select>
				</el-form-item>
				<el-form-item label="通过次数">
					<el-input-number v-model="examForm.requiredPass" :min="1" :max="10" />
					<span class="unit">次通过后才算阶段通过</span>
				</el-form-item>
				<el-form-item label="最大考试次数">
					<el-input-number v-model="examForm.maxAttempts" :min="0" :max="99" />
					<span class="unit">0 表示不限</span>
				</el-form-item>
				<el-form-item label="冷却分钟">
					<el-input-number v-model="examForm.cooldown" :min="0" :max="1440" />
				</el-form-item>
				<el-form-item label="启用">
					<el-switch v-model="examForm.status" :active-value="1" :inactive-value="0" />
				</el-form-item>
			</el-form>
			<template #footer>
				<el-button @click="examDialog = false">取消</el-button>
				<el-button type="primary" :loading="saving" @click="saveExam">保存考试配置</el-button>
			</template>
		</el-dialog>
	</div>
</template>
<script setup>
import { ref, reactive, watch, onMounted } from 'vue';
import { useRoute } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import coachApi from '@/framework/api/coach.js';

const route = useRoute();
const projectId = ref(Number(route.params.projectId || 0));

const saving = ref(false);
const options = reactive({ examSubject: [], course: [], paper: [], point: [] });
const courseLoading = ref(false);

const stageLoading = ref(false);
const stages = ref([]);
const validateErrors = ref([]);

const stageDialog = ref(false);
const stageForm = reactive({ id: 0, name: '', goal: '', sequence: 1, days: 7, allowoverdue: 0, status: 1 });

const lessonDialog = ref(false);
const currentStage = ref({});
const lessonRows = ref([]);
const coursePick = ref(null);

const examDialog = ref(false);
const examForm = reactive({
	stageId: 0,
	subjectId: 0,
	paperId: 0,
	pointset: [],
	pointVersion: 1,
	requiredPass: 2,
	maxAttempts: 0,
	cooldown: 0,
	status: 1
});

const loadOptions = async function (type, subjectId, keywordText) {
	const data = await coachApi.getOptions({ type, subjectId, keyword: keywordText || '' });
	options[type] = data.items || [];
};

const loadStages = async function () {
	if (!projectId.value) return;
	stageLoading.value = true;
	try {
		const data = await coachApi.getStageList(projectId.value);
		stages.value = data.items || [];
	} finally {
		stageLoading.value = false;
	}
};

const openStageDialog = function (row) {
	Object.assign(stageForm, {
		id: row?.id || 0,
		name: row?.name || '',
		goal: row?.goal || '',
		sequence: row?.sequence || stages.value.length + 1,
		days: row?.days || 7,
		allowoverdue: row?.allowOverdue ? 1 : 0,
		status: row?.status ?? 1
	});
	stageDialog.value = true;
};

const saveStage = async function () {
	if (!stageForm.name.trim()) {
		ElMessage.warning('请填写阶段名称');
		return;
	}
	saving.value = true;
	try {
		await coachApi.saveStage({ ...stageForm, projectId: projectId.value });
		ElMessage.success('保存成功');
		stageDialog.value = false;
		await loadStages();
	} finally {
		saving.value = false;
	}
};

const removeStage = async function (row) {
	try {
		await ElMessageBox.confirm(`确认删除阶段「${row.name}」？已有学员进度的阶段不能删除。`, '删除确认', { type: 'warning' });
	} catch (e) {
		return;
	}
	await coachApi.deleteStage({ id: row.id, projectId: projectId.value });
	ElMessage.success('已删除');
	await loadStages();
};

const validateAll = async function () {
	const errors = [];
	for (const stage of stages.value) {
		const data = await coachApi.validateStage(stage.id);
		(data.errors || []).forEach((err) => errors.push(`[${stage.name}] ${err}`));
	}
	validateErrors.value = errors;
	await loadStages();
	if (!errors.length) ElMessage.success('所有阶段校验通过');
};

const openLessons = async function (row) {
	currentStage.value = row;
	lessonDialog.value = true;
	if (!options.course.length) await searchCourse('');
	const data = await coachApi.getStageLessons(row.id);
	lessonRows.value = (data.items || []).map((item) => ({
		courseid: item.courseid,
		title: item.title,
		module: item.module,
		sequence: item.sequence || 1,
		required: item.required ? 1 : 0,
		time: item.duration || 0
	}));
};

const searchCourse = async function (query) {
	courseLoading.value = true;
	try {
		await loadOptions('course', undefined, query);
	} finally {
		courseLoading.value = false;
	}
};

const addLesson = function () {
	const picked = options.course.find((opt) => opt.id === coursePick.value);
	if (!picked) return;
	if (lessonRows.value.some((row) => row.courseid === picked.id)) {
		ElMessage.warning('该课程已在课时列表中');
		return;
	}
	lessonRows.value.push({
		courseid: picked.id,
		title: picked.name,
		module: picked.module,
		sequence: lessonRows.value.length + 1,
		required: 1,
		time: 0
	});
	coursePick.value = null;
};

const saveLessons = async function () {
	saving.value = true;
	try {
		await coachApi.saveStageLessons({
			stageId: currentStage.value.id,
			lessons: lessonRows.value.map((row) => ({
				courseid: row.courseid,
				sequence: row.sequence,
				required: row.required,
				time: row.time
			}))
		});
		ElMessage.success('课时已保存');
		lessonDialog.value = false;
		await loadStages();
	} finally {
		saving.value = false;
	}
};

const openExam = async function (row) {
	currentStage.value = row;
	examDialog.value = true;
	if (!options.examSubject.length) await loadOptions('examSubject');
	const data = await coachApi.getStageExam(row.id);
	Object.assign(examForm, {
		stageId: row.id,
		subjectId: data.subjectId || 0,
		paperId: data.paperId || 0,
		pointset: (data.pointset || []).map((id) => Number(id)),
		pointVersion: data.pointVersion || 1,
		requiredPass: data.requiredPass || 2,
		maxAttempts: data.maxAttempts || 0,
		cooldown: data.cooldown || 0,
		status: data.status ?? 1
	});
	if (examForm.subjectId) {
		await Promise.all([loadOptions('paper', examForm.subjectId), loadOptions('point', examForm.subjectId)]);
	}
};

const onExamSubjectChange = async function () {
	examForm.paperId = 0;
	examForm.pointset = [];
	await Promise.all([loadOptions('paper', examForm.subjectId), loadOptions('point', examForm.subjectId)]);
};

const saveExam = async function () {
	if (!examForm.paperId) {
		ElMessage.warning('请选择试卷');
		return;
	}
	saving.value = true;
	try {
		await coachApi.saveStageExam({ ...examForm });
		ElMessage.success('考试配置已保存');
		examDialog.value = false;
		await loadStages();
	} finally {
		saving.value = false;
	}
};

watch(
	() => route.params.projectId,
	(val) => {
		projectId.value = Number(val || 0);
		validateErrors.value = [];
		loadStages();
	}
);

onMounted(loadStages);
</script>
<style scoped>
.unit {
	margin-left: 8px;
	font-size: 12px;
	color: #909399;
}
.barRow {
	display: flex;
	align-items: center;
	gap: 10px;
	margin-bottom: 12px;
}
.validateBox {
	margin-top: 12px;
}
.cardTitle {
	font-size: var(--pe-fs-lg);
	font-weight: 500;
	color: var(--el-text-color-primary);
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
</style>