/**
 * 表格列显隐（列设置）
 *
 * 为什么要有这个：后台宽表（8 列以上）在 1200px 左右的窗口里，即使把列宽压到极限
 * 也放不下，横向滚动时操作列又会盖住相邻列。与其每换一个窗口宽度就重算一遍列宽，
 * 不如把"看哪几列"交给使用者自己勾。
 *
 * 约定：
 * - `defs` 里只列可切换的列；`type="selection"` 勾选框列和 `label="操作"` 列不参与，别写进来。
 * - `defaultHidden: true` 的列默认关闭，用来把首屏压到 6~7 列。
 * - 选择结果按 scope 存 localStorage；列定义变更后，存量的 key 会被过滤掉，
 *   不会出现"删了列但残留一个空列位"。
 *
 * 用法（页面里）：
 *   const { colDefs, visibleKeys, setVisible, resetColumns, colVisible } =
 *       useTableColumns('user/user', [{ key: 'userid', label: 'ID' }, ...]);
 *
 * 模板里：
 *   <ColumnSetting :columns="colDefs" :model-value="visibleKeys" @update:model-value="setVisible" @reset="resetColumns" />
 *   <el-table-column v-if="colVisible('userid')" prop="userid" label="ID" width="70" />
 */
import { computed, ref, watch } from 'vue';

const STORAGE_PREFIX = 'pe.columns.';

function readStorage(scope) {
	const raw = localStorage.getItem(STORAGE_PREFIX + scope);
	if (!raw) {
		return null;
	}
	try {
		const parsed = JSON.parse(raw);
		return Array.isArray(parsed) ? parsed : null;
	} catch (e) {
		return null;
	}
}

export function useTableColumns(scope, defs) {
	const columns = computed(() => defs.filter((d) => !d.locked));
	const defaultKeys = columns.value.filter((d) => !d.defaultHidden).map((d) => d.key);

	const saved = readStorage(scope);
	// 有存量就按存量走（哪怕是空数组，那也是"全部关掉"的有效选择），否则用默认
	const initial = saved === null
		? defaultKeys
		: saved.filter((key) => columns.value.some((d) => d.key === key));

	const visibleKeys = ref(initial);

	watch(visibleKeys, (keys) => {
		localStorage.setItem(STORAGE_PREFIX + scope, JSON.stringify(keys));
	}, { deep: true });

	function colVisible(key) {
		return visibleKeys.value.includes(key);
	}

	function setVisible(keys) {
		visibleKeys.value = Array.isArray(keys) ? keys : [];
	}

	function resetColumns() {
		visibleKeys.value = defaultKeys.slice();
	}

	return {
		colDefs: columns,
		visibleKeys,
		setVisible,
		resetColumns,
		colVisible
	};
}