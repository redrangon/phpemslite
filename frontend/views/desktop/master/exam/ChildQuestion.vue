<template>
	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock" style="font-size:16px;line-height:2">
			<div v-html="question.question"></div>
		</div>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button type="primary" @click="showAdd">添加试题</el-button>
		</div>
		<el-table :data="pageData" row-key="questionid" stripe @selection-change="selectedKeys = $event.map(i => i.questionid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.questionsequence" placeholder="排序" @blur="liteChildren(row.questionid, row.questionsequence)" />
				</template>
			</el-table-column>
			<el-table-column prop="questionid" label="ID" width="70" />
			<el-table-column label="试题" min-width="280">
				<template #default="{ row }">
					<div class="questionCell" v-html="row.question"></div>
				</template>
			</el-table-column>
			<el-table-column label="题型" width="120">
				<template #default="{ row }">{{ questionTypes[row.questiontype]?.questype }}</template>
			</el-table-column>
			<el-table-column label="操作" width="150" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showQuestion(row)">预览</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delQuestion(row.questionid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" :disabled="selectedKeys.length < 1" @click="delQuestion()">删除选中数据</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="children.length"
				:page-sizes="[10, 20, 50, 100]" layout="total, sizes, prev, pager, next" />
		</div>
	</el-card>

	<el-dialog v-model="showQuestionPage" title="预览试题" width="960px" top="6vh">
		<myQuestion :disabled="true" :question="modelShow" :questionType="questionTypes[modelShow.questiontype]"
			:userAnswer="modelShow.questionanswer" childIndex="0" index="1" />
	</el-dialog>

	<el-dialog v-model="showAddPage" title="添加试题" width="960px" top="5vh">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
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
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="addQuestion">确认</el-button>
		</template>
	</el-dialog>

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
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="modifyQuestion">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
.questionCell :deep(p) {
	margin: 0;
}
.questionCell :deep(img) {
	max-width: 100%;
}
</style>
<script>
import myEditor from '@/views/components/master/Editor.vue';
import myQuestion from '@/views/components/master/Question.vue';
import examApi from '@/framework/api/admin/exam.js';
import { withConfirm, withLayer } from "@/framework/utils/decorators.js";
import { ElMessage } from 'element-plus';

export default {
	components: { myEditor, myQuestion },
	data() {
		return {
			editorOn: false,
			levels: { '1': '易', '2': '中', '3': '难' },
			page: { current: 1, limit: 20, total: 0 },
			questionid: 0,
			question: {},
			selectedKeys: [],
			selectors: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'],
			questionTypes: {},
			showAddPage: false,
			showModifyPage: false,
			showQuestionPage: false,
			model: {},
			modelModify: {},
			modelShow: {},
			rules: {
				questiontype: [{ required: true, message: '请选择题型', trigger: 'change' }],
				question: [{ required: true, message: '请填写题干', trigger: 'blur' }],
				questionanswer: [{ required: true, message: '请填写参考答案', trigger: 'blur' }]
			}
		};
	},
	computed: {
		// el-checkbox-group 需要数组：库里子题答案存的是 "AB" 字符串，直接绑定会让勾选失效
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
		},
		children() {
			return this.question.data || [];
		},
		pageData() {
			const start = (this.page.current - 1) * this.page.limit;
			return this.children.slice(start, start + this.page.limit);
		}
	},
	async created() {
		this.questionid = this.$route.params.questionid;
		await this.getQuestionTypes();
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getData: async function () {
			this.question = await examApi.getQuestion(this.questionid);
			this.page.total = this.children.length;
		},
		showAdd: function () {
			this.model = { questionselecttype: 0 };
			this.showAddPage = true;
		},
		showModify: function (row) {
			const question = { ...row };
			const qt = this.questionTypes[question.questiontype];
			if (qt && qt.questsort === 0 && (qt.questchoice === 2 || qt.questchoice === 3)) {
				question.questionanswer = question.questionanswer ? question.questionanswer.split('') : [];
			}
			this.modelModify = question;
			this.showModifyPage = true;
		},
		showQuestion: function (row) {
			this.modelShow = { ...row };
			this.showQuestionPage = true;
		},
		delQuestion: function (id) {
			withConfirm('删除后将不能找回，确定要操作吗？', async () => {
				await examApi.delChildren(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		isMultiChoice: function (typeId) {
			const qt = this.questionTypes[typeId];
			return !!qt && qt.questsort === 0 && (qt.questchoice === 2 || qt.questchoice === 3);
		},
		// 切换题型时转换答案形状：单选改多选要变数组，多选改单选只留第一个字母
		onTypeChange: function (target) {
			const qt = this.questionTypes[target.questiontype];
			const answer = target.questionanswer;
			if (!qt) {
				target.questionanswer = '';
				return;
			}
			if (qt.questsort === 1) {
				if (Array.isArray(answer)) target.questionanswer = answer.join('');
				return;
			}
			if (qt.questchoice === 2 || qt.questchoice === 3) {
				target.questionanswer = Array.isArray(answer) ? answer : (answer ? String(answer).split('') : []);
				return;
			}
			if (qt.questchoice === 4) {
				const first = Array.isArray(answer) ? (answer[0] ?? '') : String(answer ?? '');
				target.questionanswer = (first === 'A' || first === 'B') ? first : '';
				return;
			}
			if (qt.questchoice === 5) {
				if (Array.isArray(answer)) target.questionanswer = answer.join('');
				return;
			}
			if (Array.isArray(answer)) target.questionanswer = answer.length > 0 ? answer[0] : '';
		},
		// 提交前统一成字符串；多选空答案返回 false 由调用方拦下
		serializeAnswer: function (target) {
			const answer = target.questionanswer;
			if (!this.isMultiChoice(target.questiontype)) {
				return Array.isArray(answer) ? answer.join('') : (answer ?? '');
			}
			const list = Array.isArray(answer) ? answer : (answer ? String(answer).split('') : []);
			if (list.length === 0) return false;
			return [...list].sort().join('');
		},
		addQuestion: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				const payload = { ...this.model, questionparent: this.questionid };
				const answer = this.serializeAnswer(payload);
				if (answer === false) return ElMessage.warning('请至少选择一个正确答案');
				payload.questionanswer = answer;
				await withLayer(async () => {
					await examApi.addQuestion(payload);
					this.showAddPage = false;
				}, ['添加成功', '添加失败'], this.getData);
			});
		},
		modifyQuestion: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				const payload = { ...this.modelModify };
				const answer = this.serializeAnswer(payload);
				if (answer === false) return ElMessage.warning('请至少选择一个正确答案');
				payload.questionanswer = answer;
				await withLayer(async () => {
					await examApi.modifyQuestion(payload);
					this.showModifyPage = false;
				}, ['保存成功', '保存失败'], this.getData);
			});
		},
		liteChildren: async function (id, lite) {
			await withLayer(async () => {
				await examApi.modifyQuestion({ questionid: id, questionsequence: lite });
			}, null, this.getData);
		}
	}
}
</script>