<template>
	<div class="coachAdmin">
		<el-card shadow="never">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">辅导项目</span>
					<div class="headerTools">
						<el-input
							v-model="keyword"
							placeholder="项目名称"
							clearable
							style="width: 200px"
							@keyup.enter="reload"
							@clear="reload"
						/>
						<el-select v-model="status" style="width: 120px" @change="reload">
							<el-option label="全部状态" :value="-1" />
							<el-option label="已上架" :value="1" />
							<el-option label="已下架" :value="0" />
						</el-select>
						<el-button @click="reload">查询</el-button>
						<el-button v-if="!isTeach" type="primary" @click="openProjectDialog()">新建项目</el-button>
					</div>
				</div>
			</template>

			<el-table :data="items" v-loading="loading" size="small" border>
				<el-table-column prop="id" label="ID" width="45" />
				<el-table-column prop="name" label="项目名称" min-width="110" show-overflow-tooltip />
				<el-table-column label="阶段" width="70">
					<template #default="{ row }">{{ row.stageCount }}</template>
				</el-table-column>
				<el-table-column label="报名人数" width="90">
					<template #default="{ row }">{{ row.enrollCount }}</template>
				</el-table-column>

				<el-table-column label="状态" width="85">
					<template #default="{ row }">
						<el-tag :type="row.status === 1 ? 'success' : 'info'" size="small">
							{{ row.status === 1 ? '已上架' : '已下架' }}
						</el-tag>
					</template>
				</el-table-column>
				<el-table-column v-if="!isTeach" label="负责教师" width="85">
					<template #default="{ row }">{{ row.teacherCount || 0 }} 人</template>
				</el-table-column>
				<el-table-column label="操作" :width="isTeach ? 100 : 250">
					<template #default="{ row }">
						<el-button link type="primary" size="small" @click="enterProject(row)">进入管理</el-button>
						<el-button v-if="!isTeach" link type="primary" size="small" @click="openTeachers(row)">教师授权</el-button>
						<el-button v-if="!isTeach" link type="primary" size="small" @click="openProjectDialog(row)">编辑</el-button>
						<el-button v-if="!isTeach" link type="danger" size="small" @click="removeProject(row)">删除</el-button>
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

		<!-- 项目编辑 -->
		<el-dialog v-model="projectDialog" :title="form.id ? '编辑项目' : '新建项目'" width="620px" destroy-on-close>
			<el-form :model="form" label-width="90px">
				<el-form-item label="项目名称" required>
					<el-input v-model="form.name" placeholder="例如：植物学基础 30 天冲刺" />
				</el-form-item>
				<el-form-item label="考试科目">
					<el-select v-model="form.subjectid" placeholder="选择科目" clearable style="width: 100%">
						<el-option v-for="opt in options.examSubject" :key="opt.id" :label="opt.name" :value="opt.id" />
					</el-select>
				</el-form-item>
				<el-form-item label="封面地址">
					<el-input v-model="form.cover" placeholder="选填，图片 URL" />
				</el-form-item>
				<el-form-item label="项目简介">
					<el-input v-model="form.intro" type="textarea" :rows="2" />
				</el-form-item>
				<el-form-item label="学习目标">
					<el-input v-model="form.goal" type="textarea" :rows="2" />
				</el-form-item>
				<el-form-item label="适合人群">
					<el-input v-model="form.audience" type="textarea" :rows="2" />
				</el-form-item>
				<el-form-item label="计划周期">
					<el-input-number v-model="form.days" :min="0" :max="3650" />
					<span class="unit">天</span>
				</el-form-item>
				<el-form-item label="上架状态">
					<div class="switchRow">
						<el-switch v-model="form.status" :active-value="1" :inactive-value="0" active-text="上架" inactive-text="下架" />
					</div>
				</el-form-item>
			</el-form>
			<template #footer>
				<el-button @click="projectDialog = false">取消</el-button>
				<el-button type="primary" :loading="saving" @click="saveProject">保存</el-button>
			</template>
		</el-dialog>
		<TeacherScopeDialog v-model="teacherDialog" :target-id="teacherTarget" :coach="true" title="负责教师授权" @saved="load" />
	</div>
</template>
<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { ElMessage, ElMessageBox } from 'element-plus';
import coachApi from '@/framework/api/coach.js';
import TeacherScopeDialog from '@/views/components/master/TeacherScopeDialog.vue';

const router = useRouter();
const route = useRoute();
const isTeach = computed(() => route.path.startsWith('/desktop/teach'));
const loading = ref(false);
const saving = ref(false);
const items = ref([]);
const keyword = ref('');
const status = ref(-1);
const page = ref(1);
const limit = ref(20);
const total = ref(0);

const options = reactive({ examSubject: [] });

const projectDialog = ref(false);
const form = reactive({ id: 0, name: '', subjectid: '', cover: '', intro: '', goal: '', audience: '', days: 0, status: 1 });

const load = async function () {
	loading.value = true;
	try {
		const data = await coachApi.getProjectList({
			keyword: keyword.value,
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

const loadOptions = async function (type, subjectId, keywordText) {
	const data = await coachApi.getOptions({ type, subjectId, keyword: keywordText || '' });
	options[type] = data.items || [];
};

const openProjectDialog = async function (row) {
	if (!options.examSubject.length) await loadOptions('examSubject');
	Object.assign(form, {
		id: row?.id || 0,
		name: row?.name || '',
		subjectid: row?.subjectid ? Number(row.subjectid) : '',
		cover: row?.cover || '',
		intro: row?.intro || '',
		goal: row?.goal || '',
		audience: row?.audience || '',
		days: row?.days || 0,
		status: row?.status ?? 1
	});
	projectDialog.value = true;
};

const saveProject = async function () {
	if (!form.name.trim()) {
		ElMessage.warning('请填写项目名称');
		return;
	}
	saving.value = true;
	try {
		await coachApi.saveProject({ ...form, subjectid: form.subjectid || 0 });
		ElMessage.success('保存成功');
		projectDialog.value = false;
		await load();
	} finally {
		saving.value = false;
	}
};

const removeProject = async function (row) {
	try {
		await ElMessageBox.confirm(`确认删除项目「${row.name}」？已有报名学员的项目不能删除。`, '删除确认', { type: 'warning' });
	} catch (e) {
		return;
	}
	await coachApi.deleteProject(row.id);
	ElMessage.success('已删除');
	await load();
};

const teacherDialog = ref(false);
const teacherTarget = ref(0);

const openTeachers = function (row) {
	teacherTarget.value = Number(row.id);
	teacherDialog.value = true;
};

const enterProject = function (row) {
	router.push(`${isTeach.value ? '/desktop/teach/coach' : '/desktop/master/coach'}/project/${row.id}/stage`);
};

onMounted(load);
</script>
<style scoped>
.pager {
	margin-top: 14px;
	display: flex;
	justify-content: flex-end;
}
.unit {
	margin-left: 8px;
	font-size: 12px;
	color: #909399;
}
.switchRow {
	height: var(--pe-control-h, 42px);
	display: flex;
	align-items: center;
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