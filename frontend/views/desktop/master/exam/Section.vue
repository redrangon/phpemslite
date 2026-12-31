<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="章节关键字">
					<el-input v-model="search.section" clearable class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock">
			可以使用 AI 生成 JSON 格式保存为 .json 文件导入【<el-link type="primary" :underline="false" @click="openPrompt">查看 AI 提示词</el-link>】。
		</div>
		<div class="tableToolbar">
			<el-space>
				<el-button type="primary" @click="openAdd">添加章节</el-button>
				<el-button type="primary" @click="importSection">JSON导入</el-button>
				<el-button @click="exportSection">JSON导出</el-button>
			</el-space>
		</div>
		<el-table :data="dataSource" row-key="sectionid" stripe
			@selection-change="selectedKeys = $event.map(i => i.sectionid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.sectionsequence" placeholder="排序"
						@change="liteSection(row.sectionid, row.sectionsequence)" />
				</template>
			</el-table-column>
			<el-table-column prop="sectionid" label="ID" width="70" />
			<el-table-column prop="section" label="章节名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="245" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showPoint(row.sectionid)">知识点</el-button>
					<el-button link type="primary" size="small" @click="refreshSection(row.sectionid)">更新缓存</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delSection(row.sectionid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" :disabled="selectedKeys.length < 1" @click="refreshSection()">刷新缓存</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加章节" width="500px">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="章节名称" prop="section">
				<el-input v-model="model.section" placeholder="请输入章节名称" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="addSection">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改章节" width="500px">
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="rules" label-width="100px">
			<el-form-item label="章节名称" prop="section">
				<el-input v-model="modelModify.section" placeholder="请输入章节名称" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="modifySection">确认</el-button>
		</template>
	</el-dialog>

	<el-drawer v-model="showAIPromptDailog" title="AI 提示词" size="760px" destroy-on-close>
		<div class="promptNote">
			<p>把下面的提示词发给 AI，让它输出 JSON；保存成 <code>.json</code> 后用「JSON导入」导入到当前科目「{{ subjectName }}」。</p>
			<p>章节名与知识点名不要带序号前缀（不要「第一章」「1.」），导入时按名称建立层级。</p>
			<p>导入成功后，新章节不会自动进入科目缓存，请点「刷新缓存」后才会参与组卷。</p>
		</div>
		<el-input v-if="promptText" v-model="promptText" type="textarea" :rows="16" readonly resize="vertical" />
		<div v-if="promptText" class="promptResultActions">
			<el-button @click="copyPrompt">复制提示词</el-button>
			<el-button type="primary" @click="goImportSection">去导入 JSON</el-button>
		</div>
		<template #footer>
			<el-button @click="showAIPromptDailog = false">关闭</el-button>
		</template>
	</el-drawer>
</template>
<style scoped>
.promptNote p {
	margin: 0 0 8px;
	font-size: 12px;
	line-height: 1.8;
	color: var(--el-text-color-regular);
}
.promptNote code {
	padding: 0 4px;
	border-radius: 2px;
	background: var(--el-fill-color);
	font-size: 12px;
}
.promptResultActions {
	display: flex;
	gap: 8px;
	margin-top: 10px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import { ElMessage, ElMessageBox } from 'element-plus';
import { describeError } from '@/framework/http';
import baseMixin from "@/framework/mixins/baseMixin.js";

export default {
	mixins: [baseMixin],
	data() {
		return {
			subjectid: 0,
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			showAddPage: false,
			showModifyPage: false,
			showAIPromptDailog: false,
			subjectName: '',
			promptText: '',
			model: {},
			modelModify: {},
			rules: {
				section: [{ required: true, message: '请输入章节名称', trigger: 'blur' }]
			}
		};
	},
	async mounted() {
		this.subjectid = this.$route.params.subjectid;
		this.model.sectionsubjectid = this.subjectid;
		await this.getData();
		try {
			const subject = await examApi.getSubject(this.subjectid);
			this.subjectName = String(subject?.subject ?? '');
		} catch (e) {
			this.subjectName = '';
		}
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getSectionList({
					subjectid: this.subjectid,
					page: this.page.current,
					limit: this.page.limit,
					search: this.search
				});
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		openAdd: function () {
			this.model = { sectionsubjectid: this.subjectid };
			this.showAddPage = true;
		},
		showModify: function (row) {
			this.modelModify = JSON.parse(JSON.stringify(row));
			this.showModifyPage = true;
		},
		delSection: function (id) {
			this.confirmDelete(async () => {
				await examApi.delSections(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		addSection: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.addSection(this.model);
					this.showAddPage = false;
				}, '添加成功', null, this.getData);
			});
		},
		modifySection: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.modifySection(this.modelModify);
					this.showModifyPage = false;
				}, '保存成功', null, this.getData);
			});
		},
		refreshSection: function (id) {
			this.confirmOperate('刷新数据可能短暂卡顿，确定要刷新吗？', async () => {
				await examApi.refreshSectionCache(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		liteSection: async function (id, lite) {
			await this.execute(async () => {
				await examApi.modifySection({ sectionid: id, sectionsequence: lite });
			}, null, null);
		},
		showPoint: function (id) {
			this.$router.push('/desktop/master/exam/point/' + this.subjectid + '/' + id);
		},
		openPrompt: function () {
			this.promptText = this.buildPromptText(this.subjectName || '当前科目');
			this.showAIPromptDailog = true;
		},
		buildPromptText: function (subjectName) {
			return `# 任务
请以「${subjectName}」科目为基础，生成一份章节与知识点 JSON 数组，用于导入到当前科目的章节管理。

# 输出格式
[
  {
    "section": "章节名称",
    "children": ["知识点一", "知识点二"]
  }
]

# 内容要求
- 章节 8-12 个，按知识递进顺序排列；
- 每章 5-10 个知识点，覆盖该章核心考点；
- 名称简洁、同类去重，不要加「第一章」「1.」这类序号前缀；
- children 里只写知识点名称；导出的 JSON 里额外带的 pointid 是给后续 AI 生成试题标注知识点用的，导入时只认知识点名称；
- 只输出 JSON，不要解释文字，不要 Markdown 代码块；
- 所有字符串使用双引号，确保能被 JSON.parse 直接解析。`;
		},
		copyPrompt: async function () {
			const text = this.promptText || '';
			if (!text) return;
			let copied = false;
			try {
				if (navigator.clipboard && window.isSecureContext) {
					await navigator.clipboard.writeText(text);
					copied = true;
				}
			} catch (e) {
				copied = false;
			}
			if (!copied) {
				const area = document.createElement('textarea');
				area.value = text;
				area.style.position = 'fixed';
				area.style.top = '-1000px';
				document.body.appendChild(area);
				area.select();
				try {
					copied = document.execCommand('copy');
				} catch (e) {
					copied = false;
				}
				area.remove();
			}
			copied ? ElMessage.success('提示词已复制') : ElMessage.warning('复制失败，请手动选中复制');
		},
		goImportSection: function () {
			this.showAIPromptDailog = false;
			this.importSection();
		},
		importSection: function () {
			const input = document.createElement('input');
			input.setAttribute('type', 'file');
			input.setAttribute('accept', 'json');
			input.click();
			input.onchange = async () => {
				const formData = new FormData();
				try {
					formData.append('subjectid', this.subjectid);
					formData.append('file', input.files[0], input.files[0].name);
					await examApi.importSection(formData);
					ElMessage.success('导入成功');
				} catch (e) {
					if (!e?.silent) ElMessageBox.alert(describeError(e, '操作失败'), '导入失败', { type: 'warning' });
				} finally {
					await this.getData();
				}
			};
		},
		exportSection: async function () {
			try {
				const data = await examApi.exportSection(this.subjectid);
				const a = document.createElement("a");
				a.download = "data.json";
				const blob = new Blob([data]);
				const downloadURL = (window.URL || window.webkitURL).createObjectURL(blob);
				a.href = downloadURL;
				a.click();
				URL.revokeObjectURL(downloadURL);
			} catch (e) {
				if (!e?.silent) ElMessage.error(describeError(e, '下载失败'));
			}
		}
	}
}
</script>