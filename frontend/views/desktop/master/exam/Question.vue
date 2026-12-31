<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="ID">
					<el-input v-model="search.questionid" clearable class="w100" />
				</el-form-item>
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable class="w150" />
				</el-form-item>
				<el-form-item label="题型">
					<el-select v-model="search.questiontype" clearable placeholder="请选择" class="w150">
						<el-option v-for="(questype, qid) in questionTypes" :key="qid" :label="questype.questype"
							:value="questype.questid" />
					</el-select>
				</el-form-item>
				<el-form-item label="录入时间">
					<el-date-picker v-model="search.range" type="daterange" value-format="YYYY-MM-DD"
						start-placeholder="开始日期" end-placeholder="结束日期" class="w250" />
				</el-form-item>
				<el-form-item label="科目">
					<el-select v-model="search.subjectid" clearable placeholder="请选择" class="w160"
						@change="changeSubject(search.subjectid)">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="章节">
					<el-select v-model="search.sections" multiple clearable placeholder="请选择" class="w180"
						@change="changeSection(search.sections)">
						<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="知识点">
					<el-select v-model="search.points" multiple clearable placeholder="请选择" class="w180">
						<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
					</el-select>
				</el-form-item>
				<el-form-item label="难度">
					<el-select v-model="search.level" clearable placeholder="请选择" class="w110">
						<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
				<el-button type="danger" @click="batDelQuestions">删除</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock" v-if="!isTeachRoute">
			添加或删除试题后，请到科目管理中，更新对应科目的缓存。使用 Excel 文件导入时，请使用 |--| 来隔开选项，Excel 文件内不支持图片。带有图片的试题请使用 Word 文档导入。也可以使用 AI 生成 JSON 格式保存为 .json 文件导入【<el-link type="primary" :underline="false" @click="openPrompt">查看 AI 提示词</el-link>】。
		</div>
		<div class="tableToolbar">
			<el-space>
				<el-button type="primary" @click="openAdd">添加试题</el-button>
				<el-dropdown v-if="!isTeachRoute" split-button type="primary" @click="openImport('xlsx')" @command="openImport">
					导入试题
					<template #dropdown>
						<el-dropdown-menu>
							<el-dropdown-item command="xlsx">Excel(Xlsx)导入</el-dropdown-item>
							<el-dropdown-item command="json">JSON(json)导入</el-dropdown-item>
							<el-dropdown-item command="docx">Word(Docx)导入</el-dropdown-item>
						</el-dropdown-menu>
					</template>
				</el-dropdown>
				<el-button v-if="!isTeachRoute" @click="openPrompt">AI 提示词</el-button>
				<el-button v-if="!isTeachRoute" type="danger" @click="windowOpen('public/attach/question.xlsx')">试题模板</el-button>
			</el-space>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="qkid" stripe @selection-change="selectedKeys = $event.map(i => i.qkid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column v-if="colVisible('qkid')" prop="qkid" label="ID" width="70" />
			<el-table-column v-if="colVisible('questionid')" prop="questionid" label="题目ID" width="80" />
			<el-table-column v-if="colVisible('col3')" label="试题" min-width="260">
				<template #default="{ row }">
					<div class="questionCell" v-html="row.question"></div>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('col4')" label="题型" width="110">
				<template #default="{ row }">{{ questionTypes[row.questiontype]?.questype }}</template>
			</el-table-column>
			<el-table-column v-if="colVisible('point')" prop="point" label="知识点" width="135" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col6')" label="难度" width="70">
				<template #default="{ row }">{{ levels[row.questionlevel] }}</template>
			</el-table-column>
			<el-table-column label="操作" width="150" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showQuestion(row)">预览</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delQuestion(row.qkid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delQuestion()">删除选中数据</el-button>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="showInsertPoint()">插入知识点</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<!-- 预览 -->
	<el-dialog v-model="showQuestionPage" title="预览试题" width="960px" top="6vh">
		<div class="previewBox">
			<myQuestion :disabled="true" :question="modelShow"
				:questionType="questionTypes[modelShow.questiontype]" :userAnswer="modelShow.questionanswer"
				childIndex="0" index="1" />
		</div>
	</el-dialog>

	<!-- 插入知识点 -->
	<el-dialog v-model="showInsertPointPage" title="插入知识点" width="720px">
		<div class="quoteBlock">知识点仅插入，不删除，需要删除知识点对应关系请直接删除试题。</div>
		<el-form ref="insertPointPageFrom" :model="model" :rules="pointRules" label-width="100px">
			<el-form-item label="科目">
				<el-select v-model="model.subjectid" clearable placeholder="请选择" class="w-full"
					@change="changeSubject(model.subjectid)">
					<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="章节">
				<el-select v-model="model.sections" multiple clearable placeholder="请选择" class="w-full"
					@change="changeSection(model.sections)">
					<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="知识点" prop="points">
				<el-select v-model="model.points" multiple clearable placeholder="请选择" class="w-full">
					<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showInsertPointPage = false">取消</el-button>
			<el-button type="primary" @click="insertPoint">确认</el-button>
		</template>
	</el-dialog>

	<!-- 添加试题 -->
	<el-dialog v-model="showAddPage" title="添加试题" width="960px" top="5vh">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="科目/章节">
				<el-space wrap>
					<el-select v-model="model.subjectid" clearable placeholder="科目" class="w180"
						@change="changeSubject(model.subjectid)">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
					</el-select>
					<el-select v-model="model.sections" multiple clearable placeholder="章节" class="w440"
						@change="changeSection(model.sections)">
						<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="Number(seid)" />
					</el-select>
				</el-space>
			</el-form-item>
			<el-form-item label="知识点" prop="points">
				<el-select v-model="model.points" multiple clearable placeholder="请选择" class="w-full">
					<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="Number(pid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="题型" prop="questiontype">
				<el-select v-model="model.questiontype" placeholder="请选择" class="w240" @change="onTypeChange(model)">
					<el-option v-for="(questype, questid) in questionTypes" :key="questid" :label="questype.questype"
						:value="questype.questid" />
				</el-select>
			</el-form-item>
			<el-form-item label="题干" prop="question">
				<myEditor v-model:content="model.question" />
			</el-form-item>
			<template v-if="questionTypes[model.questiontype]?.questsort === 0 && questionTypes[model.questiontype]?.questchoice < 4">
				<el-form-item label="备选项模式">
					<el-space>
						<el-radio-group v-model="model.questionselecttype">
							<el-radio :value="0">纯文字选项</el-radio>
							<el-radio :value="1">标签型选项</el-radio>
						</el-radio-group>
						<span v-if="model.questionselecttype === 1">编辑器 <el-switch v-model="editorOn" /></span>
					</el-space>
				</el-form-item>
				<el-form-item v-if="model.questionselecttype === 1 && editorOn" label="备选项" prop="questionselect">
					<myEditor v-model:content="model.questionselect" />
				</el-form-item>
				<el-form-item v-else-if="model.questionselecttype === 1" label="备选项" prop="questionselect">
					<el-input v-model="model.questionselect" type="textarea" :rows="8" placeholder="每行一个，支持HTML标签" />
				</el-form-item>
				<el-form-item v-else label="备选项" prop="questionselect">
					<el-input v-model="model.questionselect" type="textarea" :rows="8" placeholder="每行一个，不支持HTML标签" />
				</el-form-item>
			</template>
			<div v-if="questionTypes[model.questiontype]">
				<el-form-item v-if="questionTypes[model.questiontype].questsort === 1" label="参考答案" prop="questionanswer">
					<myEditor v-model:content="model.questionanswer" />
				</el-form-item>
				<el-form-item v-else-if="questionTypes[model.questiontype].questchoice === 4" label="参考答案" prop="questionanswer">
					<el-radio-group v-model="model.questionanswer">
						<el-radio value="A">正确</el-radio>
						<el-radio value="B">错误</el-radio>
					</el-radio-group>
				</el-form-item>
				<el-form-item v-else-if="questionTypes[model.questiontype].questchoice === 5" label="参考答案" prop="questionanswer">
					<el-input v-model="model.questionanswer" placeholder="请输入参考答案" />
				</el-form-item>
				<el-form-item
					v-else-if="questionTypes[model.questiontype].questchoice === 2 || questionTypes[model.questiontype].questchoice === 3"
					label="参考答案" prop="questionanswer">
					<el-checkbox-group v-model="addAnswerList">
						<el-checkbox v-for="(selector, slid) in selectors" :key="slid" :value="selector">{{ selector }}</el-checkbox>
					</el-checkbox-group>
				</el-form-item>
				<el-form-item v-else label="参考答案" prop="questionanswer">
					<el-radio-group v-model="model.questionanswer">
						<el-radio v-for="(selector, slid) in selectors" :key="slid" :value="selector">{{ selector }}</el-radio>
					</el-radio-group>
				</el-form-item>
			</div>
			<el-form-item label="习题解析">
				<myEditor v-model:content="model.questiondescribe" />
			</el-form-item>
			<el-form-item label="难度" prop="questionlevel">
				<el-select v-model="model.questionlevel" placeholder="请选择" class="w160">
					<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="addQuestion">确认</el-button>
		</template>
	</el-dialog>

	<!-- 修改试题 -->
	<el-dialog v-model="showModifyPage" title="修改试题" width="960px" top="5vh">
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="rules" label-width="100px">
			<el-form-item label="题型" prop="questiontype">
				<el-select v-model="modelModify.questiontype" placeholder="请选择" class="w240" @change="onTypeChange(modelModify)">
					<el-option v-for="(questype, questid) in questionTypes" :key="questid" :label="questype.questype"
						:value="questype.questid" />
				</el-select>
			</el-form-item>
			<el-form-item label="题干" prop="question">
				<myEditor v-model:content="modelModify.question" />
			</el-form-item>
			<template v-if="questionTypes[modelModify.questiontype]?.questsort === 0 && questionTypes[modelModify.questiontype]?.questchoice < 4">
				<el-form-item label="备选项模式">
					<el-space>
						<el-radio-group v-model="modelModify.questionselecttype">
							<el-radio :value="0">纯文字选项</el-radio>
							<el-radio :value="1">标签型选项</el-radio>
						</el-radio-group>
						<span v-if="modelModify.questionselecttype === 1">编辑器 <el-switch v-model="editorOn" /></span>
					</el-space>
				</el-form-item>
				<el-form-item v-if="modelModify.questionselecttype === 1 && editorOn" label="备选项" prop="questionselect">
					<myEditor v-model:content="modelModify.questionselect" />
				</el-form-item>
				<el-form-item v-else-if="modelModify.questionselecttype === 1" label="备选项" prop="questionselect">
					<el-input v-model="modelModify.questionselect" type="textarea" :rows="8" placeholder="每行一个，支持HTML标签" />
				</el-form-item>
				<el-form-item v-else label="备选项" prop="questionselect">
					<el-input v-model="modelModify.questionselect" type="textarea" :rows="8" placeholder="每行一个，不支持HTML标签" />
				</el-form-item>
			</template>
			<div v-if="questionTypes[modelModify.questiontype]">
				<el-form-item v-if="questionTypes[modelModify.questiontype].questsort === 1" label="参考答案" prop="questionanswer">
					<myEditor v-model:content="modelModify.questionanswer" />
				</el-form-item>
				<el-form-item v-else-if="questionTypes[modelModify.questiontype].questchoice === 4" label="参考答案" prop="questionanswer">
					<el-radio-group v-model="modelModify.questionanswer">
						<el-radio value="A">正确</el-radio>
						<el-radio value="B">错误</el-radio>
					</el-radio-group>
				</el-form-item>
				<el-form-item v-else-if="questionTypes[modelModify.questiontype].questchoice === 5" label="参考答案" prop="questionanswer">
					<el-input v-model="modelModify.questionanswer" placeholder="请输入参考答案" />
				</el-form-item>
				<el-form-item
					v-else-if="questionTypes[modelModify.questiontype].questchoice === 2 || questionTypes[modelModify.questiontype].questchoice === 3"
					label="参考答案" prop="questionanswer">
					<el-checkbox-group v-model="modifyAnswerList">
						<el-checkbox v-for="(selector, slid) in selectors" :key="slid" :value="selector">{{ selector }}</el-checkbox>
					</el-checkbox-group>
				</el-form-item>
				<el-form-item v-else label="参考答案" prop="questionanswer">
					<el-radio-group v-model="modelModify.questionanswer">
						<el-radio v-for="(selector, slid) in selectors" :key="slid" :value="selector">{{ selector }}</el-radio>
					</el-radio-group>
				</el-form-item>
			</div>
			<el-form-item label="习题解析">
				<myEditor v-model:content="modelModify.questiondescribe" />
			</el-form-item>
			<el-form-item label="难度" prop="questionlevel">
				<el-select v-model="modelModify.questionlevel" placeholder="请选择" class="w160">
					<el-option v-for="(level, lid) in levels" :key="lid" :label="level" :value="Number(lid)" />
				</el-select>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="modifyQuestion">确认</el-button>
		</template>
	</el-dialog>

	<!-- 导入试题 -->
	<el-dialog v-model="showImportPage" :title="'导入试题 · ' + importConfig.label" width="680px" top="7vh">
		<div class="promptNote">
			<p>{{ importConfig.note }}</p>
		</div>
		<el-upload :auto-upload="false" :show-file-list="false" :accept="importConfig.accept"
			:on-change="handleImportFile">
			<el-button type="primary">选择文件（{{ importConfig.accept }}）</el-button>
		</el-upload>
		<div v-if="importPreviewLines.length" class="importPreview" :class="{ error: importErrors.length > 0 }">
			<p v-for="(line, index) in importPreviewLines" :key="index" :class="line.cls">{{ line.text }}</p>
		</div>
		<template #footer>
			<el-button @click="showImportPage = false">取消</el-button>
			<el-button type="primary" :disabled="!importValid" :loading="importing" @click="submitImport">开始导入</el-button>
		</template>
	</el-dialog>

	<!-- AI 提示词 -->
	<el-drawer v-model="showAIPromptDailog" title="AI 提示词" size="760px" destroy-on-close>
		<div class="promptNote">
			<p>选择目标科目后生成提示词。复制给任意 AI，生成 JSON 后保存为 <code>.json</code>，回到本页用「导入试题 → JSON(json)导入」上传。提示词会带出该科目的题型、章节和知识点清单（含 ID），AI 需要据此填写 <code>questiontype</code> 与 <code>questionpoint</code>。</p>
			<p>目标科目只用于生成提示词，不会影响上方的试题筛选。</p>
			<p>导入成功后，请到「科目管理」更新对应科目的缓存，新题才会参与组卷。</p>
		</div>
		<el-form label-width="88px" label-position="left">
			<el-form-item label="目标科目" required>
				<el-select v-model="promptSubject" filterable clearable placeholder="请选择出题科目" class="w-full"
					@change="clearPrompt">
					<el-option v-for="(name, sid) in subjects" :key="sid" :label="name" :value="Number(sid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="生成题数">
				<el-input-number v-model="promptCount" :min="1" :max="200" controls-position="right" class="promptCount" />
				<span class="promptHint">仅作建议，AI 可上下浮动</span>
			</el-form-item>
		</el-form>
		<div class="promptActions">
			<el-button type="primary" :loading="promptLoading" @click="generatePrompt">生成提示词</el-button>
			<span class="promptHint">{{ promptHint }}</span>
		</div>
		<div v-if="promptText" class="promptResult">
			<el-input v-model="promptText" type="textarea" :rows="16" readonly resize="vertical" />
			<div class="promptResultActions">
				<el-button @click="copyPrompt">复制提示词</el-button>
				<el-button type="primary" @click="goImportJson">去导入 JSON</el-button>
			</div>
		</div>
		<template #footer>
			<el-button @click="showAIPromptDailog = false">关闭</el-button>
		</template>
	</el-drawer>
</template>
<style scoped>
.questionCell :deep(p) {
	margin: 0;
}
.questionCell :deep(img) {
	max-width: 100%;
}
.previewBox {
	min-height: 200px;
}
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
.promptHint {
	margin-left: 12px;
	line-height: 32px;
	font-size: 12px;
	color: var(--el-text-color-secondary);
}
.promptCount {
	width: 130px;
	flex: 0 0 130px;
}
.promptActions {
	display: flex;
	align-items: center;
	gap: 12px;
	margin: 4px 0 14px;
}
.promptActions .promptHint {
	margin-left: 0;
}
.promptResultActions {
	display: flex;
	gap: 8px;
	margin-top: 10px;
}
.importPreview {
	margin-top: 14px;
	padding: 10px 12px;
	border-radius: 3px;
	background: var(--el-fill-color-light);
	font-size: 12px;
	line-height: 1.8;
	max-height: 40vh;
	overflow: auto;
}
.importPreview p {
	margin: 0;
	word-break: break-word;
}
.importPreview p.title {
	font-weight: 600;
}
.importPreview p.bad {
	color: var(--el-color-danger);
}
.importPreview p.warn {
	color: var(--el-color-warning);
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import { ElMessage, ElMessageBox } from 'element-plus';
import { describeError } from '@/framework/http';
import myQuestion from '@/views/components/master/Question.vue';
import myEditor from '@/views/components/master/Editor.vue';
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/Question',
	tableColumnDefs: [
		{ key: 'qkid', label: 'ID' },
		{ key: 'questionid', label: '题目ID' },
		{ key: 'col3', label: '试题' },
		{ key: 'col4', label: '题型' },
		{ key: 'point', label: '知识点' },
		{ key: 'col6', label: '难度' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting, myEditor, myQuestion },
	computed: {
		isTeachRoute() {
			return this.$route.path.startsWith('/desktop/teach');
		},
		importConfig() {
			return this.importConfigs[this.importType] ?? this.importConfigs.xlsx;
		},
		// el-checkbox-group 的 v-model 必须是数组：库里 questionanswer 存的是 "AB" 这样的字符串，
		// 直接绑字符串会让勾选内部 push 报错（表现为点不上），这里做双向转换。
		addAnswerList: {
			get() {
				const a = this.model?.questionanswer;
				if (Array.isArray(a)) return a;
				return a ? String(a).split('') : [];
			},
			set(v) {
				this.model.questionanswer = v;
			}
		},
		modifyAnswerList: {
			get() {
				const a = this.modelModify?.questionanswer;
				if (Array.isArray(a)) return a;
				return a ? String(a).split('') : [];
			},
			set(v) {
				this.modelModify.questionanswer = v;
			}
		}
	},
	data() {
		return {
			editorOn: false,
			dataSource: [],
			subjects: [],
			sections: [],
			points: [],
			search: {},
			selectedKeys: [],
			selectors: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K'],
			questionTypes: {},
			levels: { '1': '易', '2': '中', '3': '难' },
			page: { limit: 20, current: 1, total: 0 },
			showAddPage: false,
			showModifyPage: false,
			showQuestionPage: false,
			showInsertPointPage: false,
			showAIPromptDailog: false,
			// AI 提示词
			promptSubject: null,
			promptCount: 20,
			promptText: '',
			promptHint: '选择科目后生成，提示词会带出该科目的章节与知识点。',
			promptLoading: false,
			knowledgeCache: new Map(),
			// 导入试题
			showImportPage: false,
			importType: 'xlsx',
			importFile: null,
			importFileName: '',
			importValid: false,
			importing: false,
			importErrors: [],
			importWarnings: [],
			importPreviewLines: [],
			importConfigs: {
				xlsx: {
					label: 'Excel(Xlsx)',
					accept: '.xlsx',
					note: '使用 Excel 文件导入时，请用 |--| 隔开选项；Excel 内不支持图片，带图片的试题请用 Word 导入。文件由服务端按行解析，错误会返回具体行号。'
				},
				json: {
					label: 'JSON(json)',
					accept: '.json',
					note: 'AI 生成的试题 JSON 数组。选择文件后会先在本地校验题型、选项、答案、难度与知识点 ID，校验通过才能开始导入。'
				},
				docx: {
					label: 'Word(Docx)',
					accept: '.docx',
					note: '按固定格式编写的 Word 文档，由服务端解析；带图片的试题请用这种方式。'
				}
			},
			model: {},
			modelModify: {},
			modelShow: {},
			insertPoints: [],
			rules: {
				points: [{ required: true, message: '请选择知识点', trigger: 'change' }],
				questiontype: [{ required: true, message: '请选择题型', trigger: 'change' }],
				question: [{ required: true, message: '请填写题干', trigger: 'blur' }],
				questionanswer: [{ required: true, message: '请填写参考答案', trigger: 'blur' }],
				questionlevel: [{ required: true, message: '请选择难度', trigger: 'change' }]
			},
			pointRules: {
				points: [{ required: true, message: '请选择知识点', trigger: 'change' }]
			}
		};
	},
	async mounted() {
		if (this.$route.query.questionid) this.search.questionid = this.$route.query.questionid;
		await this.getQuestionTypes();
		await this.getSubjects();
		await this.getData();
	},
	async activated() {
		await this.getData();
	},
	methods: {
		windowOpen: function (url) {
			window.open(url);
		},
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getSubjects: async function () {
			this.subjects = await examApi.getAllSubjects();
		},
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getQuestionList({
					search: this.search,
					limit: this.page.limit,
					page: this.page.current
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
			this.model = { questionselecttype: 0 };
			this.showAddPage = true;
		},
		showQuestion: function (row) {
			this.modelShow = { ...row };
			this.showQuestionPage = true;
		},
		showModify: function (row) {
			const question = { ...row };
			const qt = this.questionTypes[question.questiontype];
			if (qt?.questsort === 0 && (qt?.questchoice === 2 || qt?.questchoice === 3)) {
				question.questionanswer = question.questionanswer ? question.questionanswer.split('') : [];
			}
			this.modelModify = question;
			this.showModifyPage = true;
		},
		// 判断题型：只在考试类题型（questsort=0）里区分多选/不定项
		isMultiChoice: function (typeId) {
			const qt = this.questionTypes[typeId];
			return !!qt && qt.questsort === 0 && (qt.questchoice === 2 || qt.questchoice === 3);
		},
		// 切换题型时把答案转成新题型需要的数据形状，避免单选改多选后点不上、或多选改单选留下 "ABC"
		onTypeChange: function (target) {
			const qt = this.questionTypes[target.questiontype];
			const answer = target.questionanswer;
			if (!qt) {
				target.questionanswer = '';
				return;
			}
			// 主观题：保留原文本
			if (qt.questsort === 1) {
				if (Array.isArray(answer)) target.questionanswer = answer.join('');
				return;
			}
			// 多选 / 不定项：必须是数组
			if (qt.questchoice === 2 || qt.questchoice === 3) {
				target.questionanswer = Array.isArray(answer) ? answer : (answer ? String(answer).split('') : []);
				return;
			}
			// 判断题只接受 A / B
			if (qt.questchoice === 4) {
				const first = Array.isArray(answer) ? (answer[0] ?? '') : String(answer ?? '');
				target.questionanswer = (first === 'A' || first === 'B') ? first : '';
				return;
			}
			// 填空：保留原文本
			if (qt.questchoice === 5) {
				if (Array.isArray(answer)) target.questionanswer = answer.join('');
				return;
			}
			// 单选：数组只保留第一个字母
			if (Array.isArray(answer)) target.questionanswer = answer.length > 0 ? answer[0] : '';
		},
		// 提交前统一成字符串；多选还要拦住空答案（required 对空数组判为有值，会漏过去）
		serializeAnswer: function (target) {
			const answer = target.questionanswer;
			if (!this.isMultiChoice(target.questiontype)) {
				return Array.isArray(answer) ? answer.join('') : (answer ?? '');
			}
			const list = Array.isArray(answer) ? answer : (answer ? String(answer).split('') : []);
			if (list.length === 0) return false;
			return [...list].sort().join('');
		},
		batDelQuestions: function () {
			this.confirmOperate('删除仅删除与知识点关联，试题不删除，确定要操作吗？', async () => {
				await examApi.delQuestions({ search: this.search });
			}, this.getData);
		},
		delQuestion: function (id) {
			this.confirmOperate('删除仅删除与知识点关联，试题不删除，确定要操作吗？', async () => {
				await examApi.delQuestions({ ids: id ? [id] : this.selectedKeys });
			}, this.getData);
		},
		addQuestion: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				const payload = { ...this.model };
				const answer = this.serializeAnswer(payload);
				if (answer === false) return ElMessage.warning('请至少选择一个正确答案');
				payload.questionanswer = answer;
				await this.execute(async () => {
					await examApi.addQuestion(payload);
					this.showAddPage = false;
				}, '添加成功', null, this.getData);
			});
		},
		modifyQuestion: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				const payload = { ...this.modelModify };
				const answer = this.serializeAnswer(payload);
				if (answer === false) return ElMessage.warning('请至少选择一个正确答案');
				payload.questionanswer = answer;
				await this.execute(async () => {
					await examApi.modifyQuestion(payload);
					this.showModifyPage = false;
				}, '保存成功', null, this.getData);
			});
		},
		// ===== 导入试题 =====
		openImport: function (type = 'xlsx') {
			this.importType = this.importConfigs[type] ? type : 'xlsx';
			this.importFile = null;
			this.importFileName = '';
			this.importValid = false;
			this.importing = false;
			this.importErrors = [];
			this.importWarnings = [];
			this.importPreviewLines = [];
			this.showImportPage = true;
		},
		resetImport: function () {
			this.importFile = null;
			this.importFileName = '';
			this.importValid = false;
			this.importErrors = [];
			this.importWarnings = [];
			this.importPreviewLines = [];
		},
		handleImportFile: async function (uploadFile) {
			this.resetImport();
			const raw = uploadFile?.raw ?? null;
			if (!raw) return;
			const suffix = '.' + String(raw.name).split('.').pop().toLowerCase();
			if (raw.size > 10 * 1024 * 1024) {
				this.importErrors = ['文件超过 10MB，请拆分后再导入'];
				this.importPreviewLines = this.buildImportLines();
				return;
			}
			if (suffix !== this.importConfig.accept) {
				this.importErrors = [`文件格式不对，需要 ${this.importConfig.accept} 文件`];
				this.importPreviewLines = this.buildImportLines();
				return;
			}
			this.importFile = raw;
			this.importFileName = raw.name;
			if (this.importType !== 'json') {
				this.importValid = true;
				this.importPreviewLines = [{
					text: `${this.importConfig.label} 由服务端解析，导入时的错误会按行号/题号返回。`,
					cls: ''
				}];
				return;
			}
			try {
				const text = await raw.text();
				let list;
				try {
					list = JSON.parse(text);
				} catch (err) {
					throw new Error('不是合法的 JSON：' + err.message);
				}
				if (!Array.isArray(list)) throw new Error('JSON 顶层必须是试题数组');
				if (list.length < 1) throw new Error('JSON 里没有试题数据');
				// 知识点存在性按"目标科目"校验，一次请求；目标科目未选时退回筛选科目，都没有则跳过并给出提示
				let points = new Set();
				const checkSubjectId = Number(this.promptSubject || this.search.subjectid || 0);
				if (checkSubjectId) {
					try {
						points = (await this.loadKnowledge(checkSubjectId)).points;
					} catch (err) {
						points = new Set();
					}
				}
				const result = this.validateQuestionJson(list, points);
				this.importErrors = result.errors;
				this.importWarnings = result.warnings;
				if (!points.size) {
					this.importWarnings.push('未选择目标科目或筛选科目，已跳过「知识点 ID 是否属于该科目」的校验');
				}
				this.importValid = result.errors.length === 0;
				this.importPreviewLines = this.buildImportLines(result.stats);
			} catch (err) {
				this.importFile = null;
				this.importErrors = [err.message || '文件内容有误'];
				this.importPreviewLines = this.buildImportLines();
			}
		},
		buildImportLines: function (stats) {
			const lines = [];
			if (this.importFileName) {
				lines.push({ text: `已选择：${this.importFileName}`, cls: 'title' });
			}
			if (stats) {
				const typeText = Object.entries(stats.byType).map(([name, count]) => `${name} ${count}`).join('、');
				lines.push({ text: `共 ${stats.total} 题${stats.parents ? `，其中题帽题 ${stats.parents} 道` : ''}`, cls: '' });
				if (typeText) lines.push({ text: `题型分布：${typeText}`, cls: '' });
				lines.push({ text: `涉及知识点：${stats.points.size} 个`, cls: '' });
				if (stats.previews.length) lines.push({ text: stats.previews.join('　'), cls: '' });
			}
			if (this.importErrors.length) {
				lines.push({ text: `发现 ${this.importErrors.length} 处问题，修正后才能导入：`, cls: 'bad' });
				this.importErrors.slice(0, 8).forEach((message) => lines.push({ text: '· ' + message, cls: 'bad' }));
				if (this.importErrors.length > 8) {
					lines.push({ text: `……其余 ${this.importErrors.length - 8} 处未显示`, cls: 'bad' });
				}
			}
			if (this.importWarnings.length) {
				this.importWarnings.slice(0, 6).forEach((message) => lines.push({ text: '提示：' + message, cls: 'warn' }));
			}
			return lines;
		},
		findQuestionType: function (value) {
			const key = String(value ?? '').trim();
			if (!key) return null;
			if (this.questionTypes?.[key]) return this.questionTypes[key];
			return Object.values(this.questionTypes ?? {})
				.find((record) => String(record.questype ?? '').trim() === key) ?? null;
		},
		stripHtml: function (html) {
			return String(html ?? '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
		},
		validateQuestionJson: function (list, points) {
			const errors = [];
			const warnings = [];
			const stats = { total: list.length, parents: 0, points: new Set(), byType: {}, previews: [] };
			const checkSelect = (item, record, label) => {
				if (Number(record.questsort) !== 0) {
					if (Array.isArray(item.questionselect) && item.questionselect.length) {
						errors.push(`${label}：主观题的 questionselect 应为空数组`);
					}
					return;
				}
				const choice = Number(record.questchoice);
				if (choice >= 1 && choice <= 3) {
					if (!Array.isArray(item.questionselect) || item.questionselect.length < 2) {
						errors.push(`${label}：${record.questype} 至少需要 2 个选项（questionselect 数组）`);
					}
				}
				if (choice === 4) {
					const answer = String(item.questionanswer ?? '').trim().toUpperCase();
					if (answer && answer !== 'A' && answer !== 'B') {
						errors.push(`${label}：判断题答案只能是 A 或 B`);
					}
				}
			};
			const checkPoint = (item, label) => {
				const raw = String(item.questionpoint ?? '').trim();
				if (!raw) {
					errors.push(`${label}：缺少知识点ID（questionpoint）`);
					return;
				}
				raw.split(',').map((part) => part.trim()).filter(Boolean).forEach((part) => {
					if (!/^\d+$/.test(part)) {
						errors.push(`${label}：知识点ID「${part}」必须是数字`);
						return;
					}
					if (points.size && !points.has(Number(part))) {
						warnings.push(`${label}：知识点ID ${part} 不在当前科目清单中`);
						return;
					}
					stats.points.add(Number(part));
				});
			};
			list.forEach((item, index) => {
				const label = `第 ${index + 1} 题`;
				if (!item || typeof item !== 'object' || Array.isArray(item)) {
					errors.push(`${label}：不是试题对象`);
					return;
				}
				const record = this.findQuestionType(item.questiontype);
				if (!record) {
					errors.push(`${label}：题型「${item.questiontype ?? ''}」不在题型清单中`);
				} else {
					stats.byType[record.questype] = (stats.byType[record.questype] ?? 0) + 1;
				}
				if (!this.stripHtml(item.question)) errors.push(`${label}：题干不能为空（question）`);
				if (![1, 2, 3].includes(Number(item.questionlevel))) {
					errors.push(`${label}：难度只能是 1、2、3`);
				}
				checkPoint(item, label);
				if (Array.isArray(item.children) && item.children.length) {
					stats.parents++;
					item.children.forEach((child, childIndex) => {
						const childLabel = `${label} · 子题 ${childIndex + 1}`;
						if (!child || typeof child !== 'object') {
							errors.push(`${childLabel}：不是试题对象`);
							return;
						}
						const childRecord = this.findQuestionType(child.questiontype);
						if (!childRecord) errors.push(`${childLabel}：题型「${child.questiontype ?? ''}」不在题型清单中`);
						if (!this.stripHtml(child.question)) errors.push(`${childLabel}：题干不能为空`);
						if (!String(child.questionanswer ?? '').trim()) errors.push(`${childLabel}：答案不能为空`);
						if (![1, 2, 3].includes(Number(child.questionlevel))) {
							errors.push(`${childLabel}：难度只能是 1、2、3`);
						}
						if (childRecord) checkSelect(child, childRecord, childLabel);
					});
				} else {
					if (!String(item.questionanswer ?? '').trim()) errors.push(`${label}：答案不能为空（questionanswer）`);
					if (record) checkSelect(item, record, label);
				}
				if (index < 3) {
					stats.previews.push(`${index + 1}. ${this.stripHtml(item.question).slice(0, 40)}`);
				}
			});
			return { errors, warnings, stats };
		},
		submitImport: async function () {
			if (!this.importFile || !this.importValid || this.importing) return;
			this.importing = true;
			try {
				const formData = new FormData();
				formData.append('file', this.importFile, this.importFile.name);
				await examApi.importQuestion(formData);
				ElMessage.success('导入成功，请到「科目管理」更新对应科目的缓存');
				this.showImportPage = false;
				await this.getData();
			} catch (e) {
				if (!e?.silent) ElMessageBox.alert(describeError(e, '操作失败'), '导入失败', { type: 'warning' });
			} finally {
				this.importing = false;
			}
		},
		// ===== AI 提示词 =====
		openPrompt: function () {
			this.showAIPromptDailog = true;
		},
		clearPrompt: function () {
			this.promptText = '';
			this.promptHint = '选择科目后生成，提示词会带出该科目的章节与知识点。';
		},
		questypeList: function () {
			return Object.values(this.questionTypes ?? {}).map((record) => ({
				questid: Number(record.questid),
				questype: String(record.questype ?? '')
			})).sort((a, b) => a.questid - b.questid);
		},
		typeRule: function (name) {
			if (/判断/.test(name)) return 'questionselect 为空数组，questionanswer 只能是 A（正确）或 B（错误）';
			if (/定值/.test(name)) return 'questionselect 为空数组，questionanswer 是单个答案字符串';
			if (/多选|不定项/.test(name)) return 'questionselect 至少 2 个选项，questionanswer 用字母连写，如 "ABD"';
			if (/单选/.test(name)) return 'questionselect 至少 2 个选项，questionanswer 是一个字母，如 "A"';
			if (/填空|问答|简答|论述/.test(name)) return 'questionselect 为空数组 []，questionanswer 是参考答案文本';
			return 'questionselect 为选项数组（无选项时为空数组），questionanswer 为答案';
		},
		loadKnowledge: async function (subjectId) {
			const key = Number(subjectId) || 0;
			if (this.knowledgeCache.has(key)) return this.knowledgeCache.get(key);
			const data = await examApi.exportSectionJson(key);
			const rows = Array.isArray(data) ? data : (Array.isArray(data?.data) ? data.data : []);
			const sections = rows.map((section) => ({
				sectionid: Number(section.sectionid),
				section: String(section.section ?? ''),
				points: (section.children ?? []).map((point) => ({
					pointid: Number(point.pointid),
					point: String(point.point ?? '')
				}))
			}));
			const points = new Set();
			sections.forEach((section) => section.points.forEach((point) => points.add(point.pointid)));
			const knowledge = { sections, points };
			this.knowledgeCache.set(key, knowledge);
			return knowledge;
		},
		buildPrompt: function (types, knowledge, subjectName, count) {
			const typeJson = JSON.stringify(types, null, 1);
			const pointJson = JSON.stringify(knowledge.sections.map((section) => ({
				section: section.section,
				points: section.points.map((point) => ({ pointid: point.pointid, point: point.point }))
			})), null, 1);
			const typeRules = types
				.map((type) => `- ${type.questype}（questid=${type.questid}）：${this.typeRule(type.questype)}`)
				.join('\n');
			return `# 任务
请以「${subjectName}」科目为基础，生成一份可以直接导入题库的试题 JSON 数组。只输出 JSON，不要解释文字，不要 Markdown 代码块。

# 题型清单（questiontype 必须填这里的 questid）
${typeJson}

# 各题型的作答规则
${typeRules}

# 知识点清单（questionpoint 必须填这里的 pointid，多个用英文逗号；子题不需要填）
${pointJson}

# 输出格式（字段名不可增删）
[
  {
    "questiontype": 1,
    "question": "题干，可包含 HTML",
    "questionselect": ["选项 A 内容", "选项 B 内容"],
    "questionanswer": "A",
    "questiondescribe": "习题解析",
    "questionlevel": 1,
    "questionpoint": "12,18"
  }
]

# 题帽题格式
{
  "questiontype": 2,
  "question": "题帽或材料内容",
  "questionlevel": 1,
  "questionpoint": "12",
  "children": [
    {
      "questiontype": 1,
      "question": "子题题干",
      "questionselect": ["选项 A 内容", "选项 B 内容"],
      "questionanswer": "A",
      "questiondescribe": "习题解析",
      "questionlevel": 1
    }
  ]
}

# 字段要求
- questiontype 必须取「题型清单」里的 questid（也可以直接写题型名称，但不推荐），不要自造题型；作答方式按上面的题型规则。
- questionpoint 必须是「知识点清单」里的 pointid，多个用英文逗号分隔，不要使用清单之外的 ID。
- questionlevel 只能是 1、2、3，分别代表简单、中等、困难。
- 题目数量 ${count || 20} 道左右，普通题与题帽题自由搭配，题干简洁、答案唯一且正确。
- 所有字符串使用双引号，确保能被 JSON.parse 直接解析。`;
		},
		generatePrompt: async function () {
			const subjectId = Number(this.promptSubject ?? 0);
			if (!subjectId) {
				ElMessage.warning('请选择目标科目');
				return;
			}
			const subjectName = this.subjects?.[subjectId] ?? `科目 ${subjectId}`;
			this.promptLoading = true;
			try {
				const knowledge = await this.loadKnowledge(subjectId);
				this.promptText = this.buildPrompt(this.questypeList(), knowledge, subjectName, this.promptCount);
				this.promptHint = `已生成：${subjectName} · ${knowledge.sections.length} 个章节 / ${knowledge.points.size} 个知识点`;
			} catch (e) {
				if (!e?.silent) ElMessage.error(describeError(e, '提示词生成失败'));
			} finally {
				this.promptLoading = false;
			}
		},
		copyPrompt: async function () {
			const text = this.promptText || '';
			if (!text) {
				ElMessage.warning('请先生成提示词');
				return;
			}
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
		goImportJson: function () {
			this.showAIPromptDailog = false;
			this.openImport('json');
		},
		changeSubject: async function (subjectId) {
			if (subjectId > 0) {
				this.sections = await examApi.getAllSections({ subjectid: subjectId });
			} else {
				this.sections = [];
			}
		},
		changeSection: async function (sections) {
			if (sections && sections.length > 0) {
				this.points = await examApi.getAllPoints({ sectionid: sections, singletype: true });
			} else {
				this.points = [];
			}
		},
		showInsertPoint: function (id) {
			this.insertPoints = id ? [id] : this.selectedKeys;
			if (this.insertPoints.length < 1) {
				ElMessage.warning('请选择要插入知识点的试题');
				return;
			}
			this.model = { points: [] };
			this.showInsertPointPage = true;
		},
		insertPoint: function () {
			this.$refs.insertPointPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.insertQuestionPoint({
						ids: this.insertPoints,
						points: this.model.points
					});
					this.showInsertPointPage = false;
				}, '插入成功', null, this.getData);
			});
		}
	}
}
</script>