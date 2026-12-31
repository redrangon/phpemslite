<template>
	<el-dialog :model-value="modelValue" :title="title" width="520px" destroy-on-close @update:model-value="close">
		<el-form label-width="90px">
			<el-form-item label="已选教师">
				<el-select
					v-model="selected"
					multiple
					filterable
					placeholder="选择教师（可多选）"
					style="width: 100%"
					:loading="loading"
				>
					<el-option
						v-for="item in teachers"
						:key="item.id"
						:label="teacherLabel(item)"
						:value="item.id"
					/>
				</el-select>
			</el-form-item>
		</el-form>
		<div class="dialogTip">仅显示「教师」用户组成员；不选任何人保存即清空授权。</div>
		<template #footer>
			<el-button @click="close(false)">取消</el-button>
			<el-button type="primary" :loading="saving" @click="submit">保存</el-button>
		</template>
	</el-dialog>
</template>
<script setup>
import { ref, watch } from 'vue';
import { ElMessage } from 'element-plus';
import teacherApi from '@/framework/api/admin/teacher.js';
import coachApi from '@/framework/api/coach.js';

const props = defineProps({
	modelValue: { type: Boolean, default: false },
	title: { type: String, default: '教师授权' },
	scope: { type: String, default: '' },
	targetId: { type: Number, default: 0 },
	coach: { type: Boolean, default: false }
});
const emit = defineEmits(['update:modelValue', 'saved']);

const loading = ref(false);
const saving = ref(false);
const teachers = ref([]);
const selected = ref([]);

const teacherLabel = (item) => {
	const extra = [item.truename, item.email].filter(Boolean).join(' / ');
	return extra ? `${item.username}（${extra}）` : item.username;
};

const load = async function () {
	if (!props.targetId) return;
	loading.value = true;
	try {
		const teacherRes = await teacherApi.getTeachers('');
		teachers.value = teacherRes.items || teacherRes || [];
		const detail = props.coach
			? await coachApi.getProjectTeachers(props.targetId)
			: await teacherApi.getSubjectTeachers(props.scope, props.targetId);
		selected.value = (detail.userIds || []).map((id) => Number(id));
	} finally {
		loading.value = false;
	}
};

watch(
	() => props.modelValue,
	(val) => {
		if (val) {
			selected.value = [];
			load();
		}
	}
);

const close = function (val) {
	emit('update:modelValue', val === true);
};

const submit = async function () {
	if (!props.targetId) {
		ElMessage.warning('缺少授权对象');
		return;
	}
	saving.value = true;
	try {
		if (props.coach) {
			await coachApi.saveProjectTeachers({ projectId: props.targetId, userIds: selected.value });
		} else {
			await teacherApi.saveSubjectTeachers(props.scope, props.targetId, selected.value);
		}
		ElMessage.success('授权已保存');
		emit('update:modelValue', false);
		emit('saved');
	} finally {
		saving.value = false;
	}
};
</script>
<style scoped>
.dialogTip {
	margin: -6px 0 0 90px;
	font-size: 12px;
	color: #909399;
}
</style>