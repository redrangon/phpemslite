<template>
	<el-card shadow="never" class="pagecontent">
		<div class="toolbar">
			<el-select v-model="search.status" placeholder="全部状态" class="w120" @change="reload">
				<el-option label="全部状态" value="" />
				<el-option label="草稿" value="0" />
				<el-option label="已发布" value="1" />
			</el-select>
			<el-input v-model="search.keyword" clearable placeholder="搜索脚本标题" class="w200" @keyup.enter="reload" />
			<el-button type="primary" @click="reload">查询</el-button>
			<el-button @click="getData">刷新</el-button>
			<el-button @click="openPrompt">AI 提示词</el-button>
			<span class="gap"></span>
			<el-button @click="openHelp">DSL 说明</el-button>
			<el-button type="primary" @click="openCreate">新建脚本</el-button>
		</div>
		<div class="tip">
			脚本支持 JSON / YAML，保存时校验并编译；发布后生成版本快照，课程模块只引用已发布版本。
		</div>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" v-loading="loading" border stripe>
			<el-table-column prop="id" label="ID" width="64" />
			<el-table-column label="脚本" min-width="280">
				<template #default="{ row }">
					<div class="titleCell">
						<strong>{{ row.title || '未命名' }}</strong>
						<div class="sub">{{ row.summary || '暂无简介' }}</div>
						<div class="sub">
							{{ row.sceneCount }} 场景 / {{ row.stepCount }} 步 / {{ row.blockCount }} 块 ·
							{{ row.updatedAt || '—' }}
						</div>
					</div>
				</template>
			</el-table-column>
			<el-table-column label="状态" width="96">
				<template #default="{ row }">
					<el-tag :type="row.status === 1 ? 'success' : 'warning'" size="small" effect="light">
						{{ row.statusText }}
					</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="版本" width="80">
				<template #default="{ row }">
					<span v-if="row.version > 0" class="mono">v{{ row.version }}</span>
					<span v-else class="muted">未发布</span>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="248" fixed="right">
				<template #default="{ row }">
					<el-button size="small" link type="primary" @click="openPreview(row.id)">预览</el-button>
					<el-button size="small" link type="primary" @click="openEdit(row.id)">编辑</el-button>
					<el-button size="small" link type="primary" @click="doPublish(row)">
						{{ row.status === 1 ? '重新发布' : '发布' }}
					</el-button>
					<el-button size="small" link type="danger" @click="doDelete(row)">删除</el-button>
				</template>
			</el-table-column>
			<template #empty>
				<el-empty description="暂无脚本课程，点「新建脚本」开始" :image-size="80" />
			</template>
		</el-table>
		<div class="tablefooter">
			<span class="footerHint">共 {{ page.total }} 个脚本</span>
			<el-pagination background layout="sizes, prev, pager, next" :total="page.total"
				:current-page="page.current" :page-size="page.limit" :page-sizes="[20, 50, 100]"
				@current-change="onPageChange" @size-change="onSizeChange" />
		</div>
	</el-card>

	<!-- 编辑器 -->
	<el-drawer v-model="editVisible" :title="editId ? '编辑脚本' : '新建脚本'" size="920px" destroy-on-close>
		<el-form label-width="88px" label-position="left" class="editForm">
			<el-row :gutter="16">
				<el-col :span="12">
					<el-form-item label="脚本标题" required>
						<el-input v-model="form.title" placeholder="例如：Python 入门第一课" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="科目 ID">
						<el-input-number v-model="form.subjectid" :min="0" controls-position="right" class="wfull" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="源格式">
						<el-select v-model="form.sourceformat" class="wfull">
							<el-option label="自动识别" value="auto" />
							<el-option label="JSON" value="json" />
							<el-option label="YAML" value="yaml" />
						</el-select>
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="简介">
						<el-input v-model="form.summary" placeholder="一句话说明脚本内容" />
					</el-form-item>
				</el-col>
			</el-row>

			<div class="importRow">
				<el-button size="small" @click="triggerFile">从文件读取</el-button>
				<input ref="fileInput" type="file" accept=".json,.yaml,.yml,application/json,text/yaml" hidden
					@change="onFileChange" />
				<span class="hint">支持 .json / .yaml / .yml，最大 2MB；也可以直接粘贴到下方。</span>
			</div>

			<el-input v-model="form.source" type="textarea" :rows="20" resize="vertical"
				placeholder="在这里粘贴 JSON 或 YAML 脚本" class="sourceInput" />

			<div v-if="formErrors.length" class="errors">
				<div class="errorsTitle">校验未通过，共 {{ formErrors.length }} 处</div>
				<div v-for="(item, i) in formErrors" :key="i" class="errorLine">
					<code>{{ item.path || 'source' }}</code>
					<span>{{ item.message }}</span>
				</div>
			</div>
			<div v-else-if="formWarnings.length" class="errors isWarning">
				<div class="errorsTitle">已保存，但有 {{ formWarnings.length }} 条提醒</div>
				<div v-for="(item, i) in formWarnings" :key="i" class="errorLine">
					<code>{{ item.path || 'source' }}</code>
					<span>{{ item.message }}</span>
				</div>
			</div>
		</el-form>

		<template #footer>
			<el-button @click="editVisible = false">取消</el-button>
			<el-button type="primary" :loading="saving" @click="save(false)">校验并保存</el-button>
			<el-button type="success" :loading="savingPublish" @click="save(true)">保存并发布</el-button>
		</template>
	</el-drawer>

	<!-- AI 提示词 -->
	<el-drawer v-model="promptVisible" title="AI 提示词" size="760px" destroy-on-close>
		<div class="promptNote">
			填写课程需求后生成提示词。复制给任意 AI，生成 YAML/JSON 后粘贴到「新建脚本」；
			保存时仍会走现有 DSL 校验，不会跳过检查。场景、步骤和题目数量填写「最少 ~ 最多」，相等即固定数量。
		</div>
		<el-form label-width="88px" label-position="left">
			<el-row :gutter="16">
				<el-col :span="12">
					<el-form-item label="课程主题" required>
						<el-input v-model="prompt.topic" placeholder="例如：二元一次方程组" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="目标学员">
						<el-input v-model="prompt.audience" placeholder="例如：七年级学生" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="难度等级">
						<el-select v-model="prompt.level" class="wfull">
							<el-option label="入门" value="beginner" />
							<el-option label="进阶" value="intermediate" />
							<el-option label="高级" value="advanced" />
						</el-select>
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="预计时长">
						<el-input-number v-model="prompt.duration" :min="1" controls-position="right" class="wfull" />
					</el-form-item>
				</el-col>
			</el-row>

			<el-form-item label="数量区间">
				<div class="ranges">
					<div class="rangeItem">
						<span class="rangeLabel">场景</span>
						<el-input-number v-model="prompt.sceneMin" :min="1" controls-position="right" class="w110" />
						<span class="sep">~</span>
						<el-input-number v-model="prompt.sceneMax" :min="1" controls-position="right" class="w110" />
					</div>
					<div class="rangeItem">
						<span class="rangeLabel">步骤</span>
						<el-input-number v-model="prompt.stepMin" :min="1" controls-position="right" class="w110" />
						<span class="sep">~</span>
						<el-input-number v-model="prompt.stepMax" :min="1" controls-position="right" class="w110" />
					</div>
					<div class="rangeItem">
						<span class="rangeLabel">题目</span>
						<el-input-number v-model="prompt.quizMin" :min="0" controls-position="right" class="w110" />
						<span class="sep">~</span>
						<el-input-number v-model="prompt.quizMax" :min="0" controls-position="right" class="w110" />
					</div>
				</div>
			</el-form-item>

			<el-form-item label="输出格式">
				<el-radio-group v-model="prompt.format">
					<el-radio value="yaml">YAML</el-radio>
					<el-radio value="json">JSON</el-radio>
				</el-radio-group>
			</el-form-item>

			<el-form-item label="额外要求">
				<el-input v-model="prompt.extra" type="textarea" :rows="2"
					placeholder="例如：每个场景至少一道题；多举生活化例子" />
			</el-form-item>
		</el-form>

		<div class="promptActions">
			<el-button type="primary" :loading="promptLoading" @click="generatePrompt">生成提示词</el-button>
			<span class="hint">提示词由后端按当前 DSL 规范生成，生成后请复制使用。</span>
		</div>

		<div v-if="promptResult" class="promptResult">
			<el-input v-model="promptResult" type="textarea" :rows="16" readonly resize="vertical" />
			<div class="promptResultActions">
				<el-button @click="copyPrompt">复制提示词</el-button>
				<el-button type="primary" @click="openCreateFromPrompt">打开新建脚本</el-button>
			</div>
		</div>

		<template #footer>
			<el-button @click="promptVisible = false">关闭</el-button>
		</template>
	</el-drawer>

	<!-- 结构预览 / 试播 -->
	<el-drawer v-model="previewVisible" title="预览" size="880px" destroy-on-close>
		<el-tabs v-model="previewTab">
			<el-tab-pane label="结构大纲" name="outline">
				<div v-loading="previewLoading" class="previewBody">
					<template v-if="preview">
						<el-descriptions :column="2" border size="small" class="previewMeta">
							<el-descriptions-item label="标题">{{ preview.script?.title }}</el-descriptions-item>
							<el-descriptions-item label="版本">
								{{ preview.script?.version > 0 ? 'v' + preview.script.version : '未发布' }}
							</el-descriptions-item>
							<el-descriptions-item label="规范">{{ preview.ast?.schema || '-' }}</el-descriptions-item>
							<el-descriptions-item label="结构">
								{{ preview.script?.sceneCount }} 场景 / {{ preview.script?.stepCount }} 步 /
								{{ preview.script?.blockCount }} 块
							</el-descriptions-item>
						</el-descriptions>

						<div class="sectionTitle">大纲</div>
						<div class="outline">
							<div v-for="node in outline" :key="node.key" class="outlineRow" :class="'lv' + node.level">
								<el-tag size="small" effect="plain" :type="node.tagType">{{ node.badge }}</el-tag>
								<span class="outlineText">{{ node.text }}</span>
							</div>
						</div>
					</template>
				</div>
			</el-tab-pane>
			<el-tab-pane label="试播" name="play" lazy>
				<div class="playerBox">
					<ScriptCoursePlayer v-if="previewScriptId && previewTab === 'play'" mode="preview"
						:scriptid="previewScriptId" @complete="onPreviewComplete" />
				</div>
			</el-tab-pane>
		</el-tabs>
		<template #footer>
			<el-button v-if="previewScriptId" type="primary" @click="openEdit(previewScriptId)">编辑这个脚本</el-button>
			<el-button @click="previewVisible = false">关闭</el-button>
		</template>
	</el-drawer>

	<!-- DSL 说明 -->
	<el-drawer v-model="helpVisible" title="脚本 DSL 说明" size="820px" destroy-on-close>
		<div v-loading="helpLoading" class="markdownBody" v-html="helpHtml"></div>
	</el-drawer>
</template>

<script>
import { ElMessage, ElMessageBox } from 'element-plus';
import scriptCourseApi from '@/framework/api/admin/scriptcourse.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { describeError } from '@/framework/http';
import ScriptCoursePlayer from '@/views/components/share/ScriptCoursePlayer.vue';

const DEFAULT_SOURCE = `{
  "schema": "course/v1",
  "meta": {
    "title": "新建脚本课程",
    "summary": ""
  },
  "scenes": [
    {
      "id": "scene-1",
      "title": "开场",
      "steps": [
        {
          "id": "step-1",
          "title": "第一步",
          "blocks": [
            {
              "type": "markdown",
              "content": "在这里写课程内容。"
            }
          ]
        }
      ]
    }
  ]
}`;

const BLOCK_LABELS = {
	markdown: '正文',
	image: '图片',
	video: '视频',
	audio: '音频',
	callout: '提示框',
	code: '代码',
	quiz: '题目',
	table: '表格',
	flashcard: '卡片',
	fill: '填空题',
	attachment: '附件',
	divider: '分隔线',
};

export default {
	data() {
		return {
			dataSource: [],
			loading: false,
			search: { status: '', keyword: '' },
			page: { current: 1, limit: 20, total: 0 },

			editVisible: false,
			editId: 0,
			saving: false,
			savingPublish: false,
			formErrors: [],
			formWarnings: [],
			form: { title: '', subjectid: 0, summary: '', sourceformat: 'auto', source: DEFAULT_SOURCE },

			promptVisible: false,
			promptLoading: false,
			promptResult: '',
			prompt: {
				topic: '', audience: '', level: 'beginner', duration: 15,
				sceneMin: 2, sceneMax: 4, stepMin: 6, stepMax: 12, quizMin: 1, quizMax: 3,
				format: 'yaml', extra: '',
			},

			previewVisible: false,
			previewTab: 'outline',
			previewLoading: false,
			preview: null,
			previewScriptId: 0,

			helpVisible: false,
			helpLoading: false,
			helpHtml: '',
		};
	},
	mixins: [baseMixin],
	components: { ScriptCoursePlayer },
	computed: {
		outline() {
			const scenes = this.preview?.ast?.scenes || [];
			const rows = [];
			scenes.forEach((scene, si) => {
				rows.push({
					key: 'sc' + si,
					level: 0,
					badge: '场景 ' + (si + 1),
					tagType: 'primary',
					text: scene.title || scene.id || '未命名场景',
				});
				(scene.steps || []).forEach((step, sti) => {
					rows.push({
						key: 'sc' + si + 'st' + sti,
						level: 1,
						badge: '步骤 ' + (sti + 1),
						tagType: 'success',
						text: step.title || step.id || '未命名步骤',
					});
					(step.blocks || []).forEach((block, bi) => {
						rows.push({
							key: 'sc' + si + 'st' + sti + 'bl' + bi,
							level: 2,
							badge: BLOCK_LABELS[block.type] || block.type || '块',
							tagType: 'info',
							text: this.blockSummary(block),
						});
					});
				});
			});
			return rows;
		},
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			this.loading = true;
			try {
				const data = await scriptCourseApi.getList({
					status: this.search.status,
					keyword: this.search.keyword,
					page: this.page.current,
					limit: this.page.limit,
				});
				this.dataSource = data.items || [];
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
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
		blockSummary: function (block) {
			const raw = block.content ?? block.text ?? block.title ?? block.question ?? block.caption ?? '';
			const text = typeof raw === 'string' ? raw : JSON.stringify(raw);
			const flat = text.replace(/\s+/g, ' ').trim();
			if (!flat) return block.id || '（空）';
			return flat.length > 64 ? flat.slice(0, 64) + '…' : flat;
		},
		resetForm: function (source) {
			this.editId = 0;
			this.form = {
				title: '',
				subjectid: 0,
				summary: '',
				sourceformat: 'auto',
				source: source || DEFAULT_SOURCE,
			};
			this.formErrors = [];
			this.formWarnings = [];
		},
		openCreate: function () {
			this.resetForm(DEFAULT_SOURCE);
			this.editVisible = true;
		},
		openCreateFromPrompt: function () {
			this.promptVisible = false;
			this.openCreate();
		},
		openEdit: async function (id) {
			try {
				const data = await scriptCourseApi.getDetail(id);
				const script = data.script || {};
				this.editId = Number(script.id || 0);
				this.form = {
					title: script.title || '',
					subjectid: Number(script.subjectId || 0),
					summary: script.summary || '',
					sourceformat: script.sourceFormat || 'json',
					source: data.source || '',
				};
				this.formErrors = [];
				this.formWarnings = [];
				this.previewVisible = false;
				this.editVisible = true;
			} catch (e) {
				ElMessage.error(describeError(e, '加载脚本失败'));
			}
		},
		triggerFile: function () {
			this.$refs.fileInput?.click();
		},
		onFileChange: async function (event) {
			const file = event.target.files && event.target.files[0];
			if (!file) return;
			if (file.size > 2 * 1024 * 1024) {
				ElMessage.error('文件超过 2MB');
				event.target.value = '';
				return;
			}
			try {
				this.form.source = await file.text();
				const name = file.name.toLowerCase();
				if (name.endsWith('.yaml') || name.endsWith('.yml')) {
					this.form.sourceformat = 'yaml';
				} else if (name.endsWith('.json')) {
					this.form.sourceformat = 'json';
				}
				this.formErrors = [];
				this.formWarnings = [];
			} catch (e) {
				ElMessage.error('文件读取失败');
			} finally {
				event.target.value = '';
			}
		},
		save: async function (publishAfter) {
			if (!String(this.form.title || '').trim()) {
				ElMessage.error('请填写脚本标题');
				return;
			}
			if (!String(this.form.source || '').trim()) {
				ElMessage.error('脚本内容不能为空');
				return;
			}

			const flag = publishAfter ? 'savingPublish' : 'saving';
			this[flag] = true;
			this.formErrors = [];
			this.formWarnings = [];
			try {
				const res = await scriptCourseApi.save({
					scriptid: this.editId,
					title: String(this.form.title).trim(),
					subjectid: Number(this.form.subjectid || 0),
					summary: String(this.form.summary || '').trim(),
					sourceformat: this.form.sourceformat || 'auto',
					source: this.form.source,
				});

				const scriptId = Number(res.script?.id || this.editId);
				this.editId = scriptId;
				let warnings = Array.isArray(res.warnings) ? res.warnings : [];

				if (publishAfter) {
					const pub = await scriptCourseApi.publish(scriptId);
					if (Array.isArray(pub.warnings) && pub.warnings.length) {
						warnings = pub.warnings;
					}
					ElMessage.success(pub.message || '已发布');
				} else {
					ElMessage.success(res.message || '已保存');
				}

				if (warnings.length) {
					this.formWarnings = warnings;
					await this.getData();
					return;
				}
				this.editVisible = false;
				await this.getData();
			} catch (e) {
				const errors = e?.data?.errors;
				if (Array.isArray(errors)) {
					this.formErrors = errors;
				}
				ElMessage.error(describeError(e, '保存失败'));
			} finally {
				this[flag] = false;
			}
		},
		doPublish: async function (row) {
			try {
				await ElMessageBox.confirm(
					'发布后生成 v' + (Number(row.version || 0) + 1) + ' 快照，并成为课程模块可引用的版本。确定发布吗？',
					'发布脚本',
					{ confirmButtonText: '确认发布', cancelButtonText: '取消', type: 'info' }
				);
			} catch (e) {
				return;
			}
			try {
				const res = await scriptCourseApi.publish(row.id);
				ElMessage.success(res.message || '已发布');
			} catch (e) {
				ElMessage.error(describeError(e, '发布失败'));
			}
			await this.getData();
		},
		doDelete: function (row) {
			this.confirmOperate(
				'删除后脚本从列表隐藏，已发布的历史版本仍保留。确定删除「' + (row.title || '未命名') + '」吗？',
				() => scriptCourseApi.remove(row.id),
				this.getData
			);
		},
		openPrompt: function () {
			this.promptResult = '';
			this.promptVisible = true;
		},
		generatePrompt: async function () {
			if (!String(this.prompt.topic || '').trim()) {
				ElMessage.error('请填写课程主题');
				return;
			}
			this.promptLoading = true;
			try {
				const res = await scriptCourseApi.buildPrompt({
					topic: String(this.prompt.topic).trim(),
					audience: String(this.prompt.audience || '').trim(),
					level: this.prompt.level,
					duration: this.prompt.duration,
					sceneMin: this.prompt.sceneMin,
					sceneMax: this.prompt.sceneMax,
					stepMin: this.prompt.stepMin,
					stepMax: this.prompt.stepMax,
					quizMin: this.prompt.quizMin,
					quizMax: this.prompt.quizMax,
					format: this.prompt.format,
					extra: String(this.prompt.extra || '').trim(),
				});
				if (!res.prompt) {
					ElMessage.error('提示词内容为空');
					return;
				}
				this.promptResult = String(res.prompt);
				ElMessage.success('提示词已生成');
			} catch (e) {
				ElMessage.error(describeError(e, '提示词生成失败'));
			} finally {
				this.promptLoading = false;
			}
		},
		copyPrompt: async function () {
			if (!this.promptResult) {
				ElMessage.error('请先生成提示词');
				return;
			}
			try {
				if (navigator.clipboard && window.isSecureContext) {
					await navigator.clipboard.writeText(this.promptResult);
					ElMessage.success('提示词已复制');
					return;
				}
				const helper = document.createElement('textarea');
				helper.value = this.promptResult;
				helper.setAttribute('readonly', '');
				helper.style.position = 'fixed';
				helper.style.left = '-9999px';
				document.body.appendChild(helper);
				helper.select();
				const ok = document.execCommand('copy');
				helper.remove();
				if (!ok) throw new Error('当前浏览器不支持自动复制');
				ElMessage.success('提示词已复制');
			} catch (e) {
				ElMessage.error('复制失败，请手动选中文本复制');
			}
		},
		onPreviewComplete: function () {
			ElMessage.success('预览播放完毕（预览模式不记录学习进度）');
		},
		openPreview: async function (id) {
			this.previewScriptId = id;
			this.previewTab = 'outline';
			this.preview = null;
			this.previewVisible = true;
			this.previewLoading = true;
			try {
				this.preview = await scriptCourseApi.preview(id);
			} catch (e) {
				this.previewVisible = false;
				ElMessage.error(describeError(e, '预览失败'));
			} finally {
				this.previewLoading = false;
			}
		},
		openHelp: async function () {
			this.helpVisible = true;
			if (this.helpHtml) return;
			this.helpLoading = true;
			try {
				const res = await scriptCourseApi.getHelp();
				this.helpHtml = res.content
					|| '<p class="muted">没找到 docs/course-v1.md，DSL 说明暂不可用。</p>';
			} catch (e) {
				this.helpHtml = '<p class="muted">加载失败，请稍后重试。</p>';
			} finally {
				this.helpLoading = false;
			}
		},
	},
};
</script>

<style scoped>
.toolbar {
	display: flex;
	align-items: center;
	gap: 10px;
	flex-wrap: wrap;
}
.toolbar .gap {
	flex: 1;
}
.w120 { width: 120px; }
.w200 { width: 200px; }
.w110 { width: 110px; }
.wfull { width: 100%; }
.tip {
	margin-top: 10px;
	font-size: 13px;
	color: var(--el-text-color-secondary);
}
.titleCell strong {
	font-weight: 600;
}
.titleCell .sub {
	margin-top: 2px;
	font-size: 12px;
	color: var(--el-text-color-secondary);
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}
.mono {
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
}
.muted {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.tablefooter {
	margin-top: 14px;
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	flex-wrap: wrap;
}
.footerHint {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.editForm {
	padding-right: 8px;
}
.importRow {
	display: flex;
	align-items: center;
	gap: 10px;
	margin: 4px 0 10px;
}
.importRow .hint,
.promptActions .hint {
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.sourceInput :deep(textarea) {
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
	line-height: 1.65;
}
.errors {
	margin-top: 12px;
	padding: 10px 12px;
	border-left: 3px solid var(--el-color-danger);
	background: var(--el-color-danger-light-9);
	border-radius: 4px;
	font-size: 13px;
}
.errors.isWarning {
	border-left-color: var(--el-color-warning);
	background: var(--el-color-warning-light-9);
}
.errorsTitle {
	font-weight: 600;
	margin-bottom: 6px;
}
.errorLine {
	display: flex;
	gap: 8px;
	line-height: 1.8;
}
.errorLine code {
	color: var(--el-color-primary);
	white-space: nowrap;
}
.promptNote {
	margin-bottom: 14px;
	padding: 10px 12px;
	background: var(--el-fill-color-light);
	border-radius: 4px;
	font-size: 13px;
	line-height: 1.8;
	color: var(--el-text-color-regular);
}
.ranges {
	display: flex;
	flex-direction: column;
	gap: 8px;
}
.rangeItem {
	display: flex;
	align-items: center;
	gap: 8px;
}
.rangeLabel {
	width: 42px;
	font-size: 13px;
	color: var(--el-text-color-regular);
}
.rangeItem .sep {
	color: var(--el-text-color-secondary);
}
.promptActions {
	display: flex;
	align-items: center;
	gap: 10px;
	margin: 6px 0 0 88px;
}
.promptResult {
	margin-top: 14px;
	border-top: 1px dashed var(--el-border-color);
	padding-top: 14px;
}
.promptResultActions {
	margin-top: 10px;
	display: flex;
	gap: 10px;
}
.previewBody {
	min-height: 160px;
}
.playerBox {
	height: calc(100vh - 300px);
	min-height: 420px;
	display: flex;
}
.playerBox :deep(.scPlayer) {
	flex: 1;
}
.previewMeta {
	margin-bottom: 6px;
}
.sectionTitle {
	margin: 18px 0 10px;
	font-size: 13px;
	font-weight: 600;
}
.outlineRow {
	display: flex;
	align-items: flex-start;
	gap: 8px;
	padding: 5px 0;
	line-height: 1.6;
}
.outlineRow.lv1 { padding-left: 20px; }
.outlineRow.lv2 { padding-left: 40px; }
.outlineText {
	font-size: 13px;
	color: var(--el-text-color-regular);
	word-break: break-word;
}
.markdownBody {
	font-size: 14px;
	line-height: 1.85;
	color: var(--el-text-color-regular);
}
.markdownBody :deep(h1),
.markdownBody :deep(h2),
.markdownBody :deep(h3) {
	margin: 20px 0 10px;
	font-weight: 600;
	color: var(--el-text-color-primary);
}
.markdownBody :deep(h1) { font-size: 20px; }
.markdownBody :deep(h2) { font-size: 17px; }
.markdownBody :deep(h3) { font-size: 15px; }
.markdownBody :deep(code) {
	padding: 1px 5px;
	border-radius: 3px;
	background: var(--el-fill-color-light);
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
}
.markdownBody :deep(pre) {
	padding: 12px 14px;
	border-radius: 4px;
	background: var(--el-fill-color-light);
	overflow: auto;
}
.markdownBody :deep(pre code) {
	padding: 0;
	background: transparent;
}
.markdownBody :deep(table) {
	border-collapse: collapse;
	width: 100%;
}
.markdownBody :deep(th),
.markdownBody :deep(td) {
	border: 1px solid var(--el-border-color);
	padding: 6px 10px;
	font-size: 13px;
}
.markdownBody :deep(blockquote) {
	margin: 10px 0;
	padding-left: 12px;
	border-left: 3px solid var(--el-border-color);
	color: var(--el-text-color-secondary);
}
</style>