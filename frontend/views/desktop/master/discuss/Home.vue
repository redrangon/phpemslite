<template>
	<el-card shadow="never" class="pagecontent">
		<div class="toolbar">
			<el-select v-model="search.status" placeholder="全部状态" class="w140" @change="reload">
				<el-option label="全部状态" value="" />
				<el-option label="审核中" value="0" />
				<el-option label="已通过" value="1" />
				<el-option label="未通过" value="2" />
				<el-option label="已删除" value="3" />
			</el-select>
			<el-input v-model="search.keyword" clearable placeholder="搜索留言内容" class="w200" @keyup.enter="reload" />
			<el-button type="primary" @click="reload">查询</el-button>
			<el-button @click="getData">刷新</el-button>
			<span class="gap"></span>
			<el-button type="success" plain :disabled="!selection.length" @click="batch(1)">批量通过</el-button>
			<el-button plain :disabled="!selection.length" @click="batch(3)">批量撤销</el-button>
		</div>
		<div class="tip">
			留言先审后发：学员提交后进入「审核中」，通过后才对其他人展示；拒绝时填写的原因会回显给本人。
			<span class="pendingTip">当前待审核 <b>{{ pending }}</b> 条</span>
		</div>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" v-loading="loading" border stripe @selection-change="onSelectionChange">
			<el-table-column type="selection" width="44" />
			<el-table-column prop="id" label="ID" width="72" />
			<el-table-column label="留言内容" min-width="300">
				<template #default="{ row }">
					<div class="contentText">{{ row.content }}</div>
					<div class="sub">
						<el-tag v-if="row.parentId > 0" size="small" type="info" effect="plain">回复</el-tag>
						<span>题目 #{{ row.questionId }}</span>
						<span v-if="row.question" class="questionBrief">· {{ row.question }}</span>
					</div>
					<div class="sub">
						<span>{{ row.basic || '未知考场' }} #{{ row.basicId }}</span>
						<span>知识点 #{{ row.pointId }}</span>
					</div>
				</template>
			</el-table-column>
			<el-table-column prop="username" label="学员" width="110" />
			<el-table-column label="状态" width="96">
				<template #default="{ row }">
					<el-tag :type="statusTagType(row.status)" size="small" effect="light">{{ row.statusText }}</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="提交 / 审核" width="168">
				<template #default="{ row }">
					<div class="sub">{{ row.time || '—' }}</div>
					<div class="sub" v-if="row.auditTime">审核 {{ row.auditTime }}</div>
					<div class="sub auditNote" v-if="row.auditNote">原因：{{ row.auditNote }}</div>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="180" fixed="right">
				<template #default="{ row }">
					<el-button v-if="row.status !== 1" size="small" link type="success" @click="doAudit(row, 1)">通过</el-button>
					<el-button v-if="row.status !== 2" size="small" link type="danger" @click="doAudit(row, 2)">拒绝</el-button>
					<el-button v-if="row.status === 1 || row.status === 2" size="small" link type="warning"
						@click="doAudit(row, 3)">撤销</el-button>
				</template>
			</el-table-column>
			<template #empty>
				<el-empty description="没有符合条件的留言" :image-size="80" />
			</template>
		</el-table>
		<div class="tablefooter">
			<span class="footerHint">共 {{ page.total }} 条留言</span>
			<el-pagination background layout="sizes, prev, pager, next" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>
</template>

<script>
import discussApi from '@/framework/api/discuss.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ElMessage, ElMessageBox } from 'element-plus';

export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			loading: false,
			pending: 0,
			selection: [],
			search: { status: '', keyword: '' },
			page: { current: 1, limit: 30, total: 0 }
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		getData: async function () {
			this.loading = true;
			try {
				const data = await discussApi.getDiscussAdminList({
					status: this.search.status,
					keyword: this.search.keyword,
					page: this.page.current,
					limit: this.page.limit
				});
				this.dataSource = data.items || [];
				this.pending = Number(data.pending) || 0;
				this.page.current = Number(data.page) || 1;
				this.page.limit = Number(data.limit) || 30;
				this.page.total = Number(data.total) || 0;
			} catch (e) {
				this.dataSource = [];
			} finally {
				this.loading = false;
			}
		},
		reload: function () {
			this.page.current = 1;
			this.getData();
		},
		onPageChange: function (current) {
			this.page.current = current;
			this.getData();
		},
		onSizeChange: function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		},
		onSelectionChange: function (rows) {
			this.selection = rows || [];
		},
		statusTagType: function (status) {
			return { 0: 'warning', 1: 'success', 2: 'danger', 3: 'info' }[status] || 'info';
		},
		doAudit: async function (row, action) {
			let note = '';
			if (action === 2) {
				try {
					const result = await ElMessageBox.prompt('请填写拒绝原因（会展示给留言学员）', '拒绝留言', {
						confirmButtonText: '确认拒绝',
						cancelButtonText: '取消',
						inputPlaceholder: '例如：与题目无关 / 含不友善内容',
						inputValidator: (value) => (value && value.trim() ? true : '请填写拒绝原因')
					});
					note = (result.value || '').trim();
				} catch (e) {
					return;
				}
			} else {
				const label = action === 1 ? '通过' : '撤销审核';
				try {
					await ElMessageBox.confirm(`确定${label}这条留言吗？`, label, { type: 'warning' });
				} catch (e) {
					return;
				}
			}
			try {
				const data = await discussApi.auditDiscuss({ postId: row.id, action, note });
				ElMessage.success(data.message || '已处理');
				this.getData();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '操作失败');
			}
		},
		batch: async function (action) {
			const ids = this.selection.map((row) => row.id);
			if (!ids.length) return;
			const label = action === 1 ? '批量通过' : '批量撤销';
			try {
				await ElMessageBox.confirm(`确定对选中的 ${ids.length} 条留言执行「${label}」吗？状态不符的会自动跳过。`, label, {
					type: 'warning'
				});
			} catch (e) {
				return;
			}
			try {
				const data = await discussApi.batchAuditDiscuss({ postIds: ids, action });
				ElMessage.success(data.message || '已处理');
				this.selection = [];
				this.getData();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '操作失败');
			}
		}
	}
};
</script>

<style scoped>
.toolbar {
	display: flex;
	align-items: center;
	gap: 10px;
	flex-wrap: wrap;
}

.gap {
	flex: 1;
}

.w140 {
	width: 140px;
}

.w200 {
	width: 200px;
}

.tip {
	margin-top: 10px;
	font-size: 12px;
	color: #909399;
	line-height: 1.8;
}

.pendingTip {
	margin-left: 10px;
	color: #e6a23c;
}

.contentText {
	font-size: 13px;
	line-height: 1.7;
	color: #303133;
	word-break: break-word;
}

.sub {
	font-size: 12px;
	color: #909399;
	line-height: 1.7;
}

.questionBrief {
	color: #606266;
}

.auditNote {
	color: #e6a23c;
}

.tablefooter {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding-top: 12px;
}

.footerHint {
	font-size: 12px;
	color: #909399;
}
</style>