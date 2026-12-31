/**
 * 表格列显隐（Options API 页面用）
 *
 * 后台列表页基本都是 `<script>` + baseMixin 的写法，setup 版 composable 用不上，
 * 这里给一份等价的 mixin。逻辑与 framework/composables/useTableColumns.js 一致：
 * 默认显示没打 defaultHidden 的列，选择按 scope 存 localStorage，列定义变了自动过滤存量 key。
 *
 * 页面侧只需要：
 *   mixins: [baseMixin, tableColumnsMixin],
 *   components: { ColumnSetting },
 *   tableColumnDefs: [{ key: 'userid', label: 'ID' }, ...],
 *   tableColumnScope: 'user/user',     // 省略时退回 $route.path
 *
 * 模板侧：
 *   <ColumnSetting :columns="columnDefs" :model-value="visibleCols"
 *       @update:model-value="setVisible" @reset="resetColumns" />
 *   <el-table-column v-if="colVisible('userid')" prop="userid" label="ID" />
 */
const STORAGE_PREFIX = 'pe.columns.';

export default {
	data() {
		return {
			columnDefs: [],
			visibleCols: [],
			columnScope: ''
		};
	},
	created() {
		const defs = (this.$options.tableColumnDefs || []).filter((d) => !d.locked);
		this.columnDefs = defs;
		this.columnScope = this.$options.tableColumnScope || this.$route?.path || 'default';

		let saved = null;
		const raw = localStorage.getItem(STORAGE_PREFIX + this.columnScope);
		if (raw) {
			try {
				const parsed = JSON.parse(raw);
				saved = Array.isArray(parsed) ? parsed : null;
			} catch (e) {
				saved = null;
			}
		}

		const defaults = defs.filter((d) => !d.defaultHidden).map((d) => d.key);
		this.visibleCols = saved === null
			? defaults
			: saved.filter((key) => defs.some((d) => d.key === key));
	},
	methods: {
		colVisible(key) {
			return this.visibleCols.includes(key);
		},
		setVisible(keys) {
			this.visibleCols = Array.isArray(keys) ? keys : [];
			localStorage.setItem(STORAGE_PREFIX + this.columnScope, JSON.stringify(this.visibleCols));
		},
		resetColumns() {
			this.visibleCols = this.columnDefs.filter((d) => !d.defaultHidden).map((d) => d.key);
			localStorage.setItem(STORAGE_PREFIX + this.columnScope, JSON.stringify(this.visibleCols));
		}
	}
};