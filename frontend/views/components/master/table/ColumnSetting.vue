<template>
	<el-popover trigger="click" placement="bottom-end" :width="220" popper-class="columnSettingPopper">
		<template #reference>
			<el-button class="columnSettingBtn">
				<el-icon><Setting /></el-icon>
				<span>列设置</span>
			</el-button>
		</template>
		<div class="colSetHead">
			<span>显示列</span>
			<el-button link type="primary" @click="$emit('reset')">恢复默认</el-button>
		</div>
		<el-checkbox-group :model-value="modelValue" class="colSetList" @update:model-value="onChange">
			<el-checkbox v-for="col in columns" :key="col.key" :value="col.key">
				{{ col.label }}
			</el-checkbox>
		</el-checkbox-group>
	</el-popover>
</template>

<script setup>
import { Setting } from '@element-plus/icons-vue';

defineProps({
	// [{ key, label, defaultHidden }]，只放可切换的列
	columns: {
		type: Array,
		default: () => []
	},
	modelValue: {
		type: Array,
		default: () => []
	}
});

const emit = defineEmits(['update:modelValue', 'reset']);

function onChange(keys) {
	emit('update:modelValue', keys);
}
</script>

<style scoped>
.columnSettingBtn {
	display: inline-flex;
	align-items: center;
	gap: 6px;
}

.colSetHead {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding-bottom: 8px;
	margin-bottom: 4px;
	border-bottom: 1px solid var(--el-border-color-lighter);
	color: var(--el-text-color-regular);
	font-size: 13px;
}

.colSetList {
	display: flex;
	flex-direction: column;
	gap: 6px;
}

.colSetList :deep(.el-checkbox) {
	height: 26px;
	margin-right: 0;
}
</style>