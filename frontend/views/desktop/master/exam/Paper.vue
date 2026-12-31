<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable class="w180" placeholder="试卷名称" />
				</el-form-item>
				<el-form-item label="科目">
					<el-select v-model="search.subjectid" clearable placeholder="请选择" class="w200">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="sid" />
					</el-select>
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-dropdown split-button type="primary" @click="showAdd(1)" @command="showAdd">
				添加试卷
				<template #dropdown>
					<el-dropdown-menu>
						<el-dropdown-item v-for="(paperType, ptid) in paperTypes" :key="ptid" :command="Number(ptid)">
							{{ paperType }}
						</el-dropdown-item>
					</el-dropdown-menu>
				</template>
			</el-dropdown>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="examid" stripe
			@selection-change="selectedKeys = $event.map(i => i.examid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column v-if="colVisible('examid')" prop="examid" label="ID" width="70" />
			<el-table-column v-if="colVisible('col2')" label="试卷类型" width="110">
				<template #default="{ row }">{{ paperTypes[row.examtype] }}</template>
			</el-table-column>
			<el-table-column v-if="colVisible('exam')" prop="exam" label="试卷名称" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('subject')" prop="subject" label="科目名称" min-width="120" show-overflow-tooltip />
			<el-table-column v-if="colVisible('examtotalscore')" prop="examtotalscore" label="总分" width="80" />
			<el-table-column v-if="colVisible('examtime')" prop="examtime" label="组卷时间" width="130" />
			<el-table-column label="操作" width="190" fixed="right">
				<template #default="{ row }">
					<el-button v-if="row.examtype === 2" link type="primary" size="small" @click="showSetScore(row)">设分</el-button>
					<el-button v-if="row.examtype === 2" link type="primary" size="small" @click="downloadPaper(row.examid)">下载</el-button>
					<el-button link type="primary" size="small" @click="showModify(row.examid)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delPaper(row.examid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" :disabled="selectedKeys.length < 1" @click="delPaper()">删除选中数据</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<!-- 添加试卷 -->
	<el-dialog v-model="showAddPage" title="添加试卷" width="1060px" top="6vh">
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="考试科目" prop="examsubject">
				<el-select v-model="model.examsubject" filterable clearable placeholder="请选择" class="w-full"
					@change="changeSubject">
					<el-option v-for="(subject, sid) in subjects" :key="sid" :label="subject" :value="Number(sid)" />
				</el-select>
			</el-form-item>
			<el-form-item label="试卷名称" prop="exam">
				<el-input v-model="model.exam" placeholder="请输入试卷名称" />
			</el-form-item>
			<el-form-item label="考试时间" prop="examtotaltime">
				<el-input v-model="model.examtotaltime" placeholder="请输入考试时间" class="w160">
					<template #append>分钟</template>
				</el-input>
			</el-form-item>
			<el-form-item label="总分" prop="examtotalscore">
				<el-input v-model="model.examtotalscore" placeholder="请输入总分" class="w160">
					<template #append>分</template>
				</el-input>
			</el-form-item>
			<el-form-item label="及格线" prop="exampassmark">
				<el-input v-model="model.exampassmark" placeholder="请输入及格线" class="w160">
					<template #append>分</template>
				</el-input>
			</el-form-item>
			<el-form-item label="选项乱序">
				<el-radio-group v-model="model.examsetting.shuffleOptions">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">开启</el-radio>
				</el-radio-group>
				<span class="hint">开启后正式考试随机打乱选项位置，并隐藏选项前的字母标识</span>
			</el-form-item>
			<template v-if="model.examsubject && model.examtype === 1">
				<el-form-item label="题型排序">
					<mySort v-model="model.examsetting.lite" :datas="model.sort" />
				</el-form-item>
				<el-form-item label="题型配比">
					<el-radio-group v-model="model.examscalemodel">
						<el-radio :value="0">关闭</el-radio>
						<el-radio :value="1">开启</el-radio>
					</el-radio-group>
				</el-form-item>
				<template v-for="questid in model.examsetting.lite" :key="questid">
					<el-form-item v-if="model.examsetting.questionTypes?.[questid]"
						:label="questionTypes[questid]?.questype">
						<el-space wrap>
							<span>共 <el-input v-model="model.examsetting.questionTypes[questid].number" class="w64" /></span>
							<span>题 &nbsp;每题 <el-input v-model="model.examsetting.questionTypes[questid].score" class="w64" /></span>
							<span>分 &nbsp;题型描述 <el-input v-model="model.examsetting.questionTypes[questid].describe" class="w220" /></span>
							<template v-if="model.examscalemodel !== 1">
								<span>易 <el-input v-model="model.examsetting.questionTypes[questid].easyNumber" class="w60" /></span>
								<span>中 <el-input v-model="model.examsetting.questionTypes[questid].middleNumber" class="w60" /></span>
								<span>难 <el-input v-model="model.examsetting.questionTypes[questid].hardNumber" class="w60" /></span>
							</template>
						</el-space>
					</el-form-item>
					<el-form-item v-if="model.examscalemodel === 1" label="配比率">
						<el-input v-model="model.examsetting.examScale[questid]" type="textarea" :rows="4"
							placeholder="知识点ID1,知识点ID2:总题数:易题数,中题数,难题数；每行一个，可设置多行" />
					</el-form-item>
				</template>
			</template>
			<template v-else-if="model.examsubject && model.examtype === 2">
				<el-form-item label="题型排序">
					<mySort v-model="model.examsetting.lite" :datas="model.sort" />
				</el-form-item>
				<el-form-item v-for="questid in model.examsetting.lite" :key="questid"
					:label="questionTypes[questid]?.questype">
					<el-space wrap>
						<span>共 <el-input v-model="model.examsetting.questionTypes[questid].number" class="w64" /></span>
						<span>题 &nbsp;每题 <el-input v-model="model.examsetting.questionTypes[questid].score" class="w64" /></span>
						<span>分 &nbsp;题型描述 <el-input v-model="model.examsetting.questionTypes[questid].describe" class="w200" /></span>
					</el-space>
					<el-space wrap style="margin-left:6px">
						<el-button @click="showSelectedQuestions(questid)">
							普通题（{{ selectednumber[questid]?.question ?? 0 }}）
						</el-button>
						<el-button @click="showSelectedQuestions(questid, 1)">
							题帽题（{{ selectednumber[questid]?.rowsquestion ?? 0 }}）
						</el-button>
						<el-button type="primary" @click="selectQuestions(questid)">选题</el-button>
						<el-button type="warning" @click="clearSelectedQuestions(questid)">清空</el-button>
					</el-space>
				</el-form-item>
			</template>
			<el-form-item v-else label="其他设置">
				<el-input disabled placeholder="请选择科目" class="w240" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="addPaper">确认</el-button>
		</template>
	</el-dialog>

	<!-- 修改试卷 -->
	<el-dialog v-model="showModifyPage" title="修改试卷" width="1060px" top="6vh">
		<el-form ref="modifyPageFrom" :model="model" :rules="rules" label-width="100px">
			<el-form-item label="试卷名称" prop="exam">
				<el-input v-model="model.exam" placeholder="请输入试卷名称" />
			</el-form-item>
			<el-form-item label="考试时间" prop="examtotaltime">
				<el-input v-model="model.examtotaltime" placeholder="请输入考试时间" class="w160">
					<template #append>分钟</template>
				</el-input>
			</el-form-item>
			<el-form-item label="总分" prop="examtotalscore">
				<el-input v-model="model.examtotalscore" placeholder="请输入总分" class="w160">
					<template #append>分</template>
				</el-input>
			</el-form-item>
			<el-form-item label="及格线" prop="exampassmark">
				<el-input v-model="model.exampassmark" placeholder="请输入及格线" class="w160">
					<template #append>分</template>
				</el-input>
			</el-form-item>
			<el-form-item label="选项乱序">
				<el-radio-group v-model="model.examsetting.shuffleOptions">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">开启</el-radio>
				</el-radio-group>
				<span class="hint">开启后正式考试随机打乱选项位置，并隐藏选项前的字母标识</span>
			</el-form-item>
			<template v-if="model.examsubject && model.examtype === 1">
				<el-form-item label="题型排序">
					<mySort v-model="model.examsetting.lite" :datas="model.sort" />
				</el-form-item>
				<el-form-item label="题型配比">
					<el-radio-group v-model="model.examscalemodel">
						<el-radio :value="0">关闭</el-radio>
						<el-radio :value="1">开启</el-radio>
					</el-radio-group>
				</el-form-item>
				<template v-for="questid in model.examsetting.lite" :key="questid">
					<el-form-item v-if="model.examsetting.questionTypes?.[questid]"
						:label="questionTypes[questid]?.questype">
						<el-space wrap>
							<span>共 <el-input v-model="model.examsetting.questionTypes[questid].number" class="w64" /></span>
							<span>题 &nbsp;每题 <el-input v-model="model.examsetting.questionTypes[questid].score" class="w64" /></span>
							<span>分 &nbsp;题型描述 <el-input v-model="model.examsetting.questionTypes[questid].describe" class="w220" /></span>
							<template v-if="model.examscalemodel !== 1">
								<span>易 <el-input v-model="model.examsetting.questionTypes[questid].easyNumber" class="w60" /></span>
								<span>中 <el-input v-model="model.examsetting.questionTypes[questid].middleNumber" class="w60" /></span>
								<span>难 <el-input v-model="model.examsetting.questionTypes[questid].hardNumber" class="w60" /></span>
							</template>
						</el-space>
					</el-form-item>
					<el-form-item v-if="model.examscalemodel === 1" label="配比率">
						<el-input v-model="model.examsetting.examScale[questid]" type="textarea" :rows="4"
							placeholder="知识点ID1,知识点ID2:总题数:易题数,中题数,难题数；每行一个，可设置多行" />
					</el-form-item>
				</template>
			</template>
			<template v-else-if="model.examsubject && model.examtype === 2">
				<el-form-item label="题型排序">
					<mySort v-model="model.examsetting.lite" :datas="model.sort" />
				</el-form-item>
				<el-form-item v-for="questid in model.examsetting.lite" :key="questid"
					:label="questionTypes[questid]?.questype">
					<el-space wrap>
						<span>共 <el-input v-model="model.examsetting.questionTypes[questid].number" class="w64" /></span>
						<span>题 &nbsp;每题 <el-input v-model="model.examsetting.questionTypes[questid].score" class="w64" /></span>
						<span>分 &nbsp;题型描述 <el-input v-model="model.examsetting.questionTypes[questid].describe" class="w200" /></span>
					</el-space>
					<el-space wrap style="margin-top:6px">
						<el-button @click="showSelectedQuestions(questid)">
							普通题（{{ selectednumber[questid]?.question ?? 0 }}）
						</el-button>
						<el-button @click="showSelectedQuestions(questid, 1)">
							题帽题（{{ selectednumber[questid]?.rowsquestion ?? 0 }}）
						</el-button>
						<el-button type="primary" @click="selectQuestions(questid)">选题</el-button>
						<el-button type="warning" @click="clearSelectedQuestions(questid)">清空</el-button>
					</el-space>
				</el-form-item>
			</template>
			<el-form-item v-else label="其他设置">
				<el-input disabled placeholder="请选择科目" class="w240" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="modifyPaper">确认</el-button>
		</template>
	</el-dialog>

	<!-- 选题 / 看题 -->
	<el-dialog v-model="showSelectQuestionPage" :title="questionDialogTitle" width="1060px" top="5vh">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<el-form-item label="关键字">
				<el-input v-model="questionSearch.keyword" clearable class="w160" />
			</el-form-item>
			<el-form-item label="类型">
				<el-select v-model="questionSearch.haschildren" clearable placeholder="请选择" class="w130"
					@change="searchQuestion">
					<el-option :value="0" label="普通试题" />
					<el-option :value="1" label="题冒题" />
				</el-select>
			</el-form-item>
			<el-form-item label="章节">
				<el-select v-model="questionSearch.sections" multiple clearable placeholder="请选择" class="w200"
					@change="changeSection">
					<el-option v-for="(section, seid) in sections" :key="seid" :label="section" :value="seid" />
				</el-select>
			</el-form-item>
			<el-form-item label="知识点">
				<el-select v-model="questionSearch.points" multiple clearable placeholder="请选择" class="w200">
					<el-option v-for="(point, pid) in points" :key="pid" :label="point" :value="pid" />
				</el-select>
			</el-form-item>
			<el-form-item>
				<el-button type="primary" @click="searchQuestion">搜索</el-button>
			</el-form-item>
		</el-form>
		<el-table :data="questionDataSource" row-key="questionid" stripe max-height="46vh"
			@selection-change="onQuestionSelection">
			<el-table-column type="selection" width="50" fixed="left"
				:selectable="(row) => !readonly" />
			<el-table-column prop="questionid" label="ID" width="70" />
			<el-table-column label="试题" min-width="240">
				<template #default="{ row }">
					<div class="questionCell" v-html="row.question"></div>
				</template>
			</el-table-column>
			<el-table-column label="题型" width="120">
				<template #default="{ row }">{{ questionTypes[row.questiontype]?.questype }}</template>
			</el-table-column>
			<el-table-column label="难度" width="70">
				<template #default="{ row }">{{ levels[row.questionlevel] }}</template>
			</el-table-column>
			<el-table-column v-if="questionSearch.haschildren === 1" prop="questionchildnumber" label="子题数" width="80" />
		</el-table>
		<div class="tablefooter">
			<span />
			<el-pagination v-model:current-page="questionPage.current" v-model:page-size="questionPage.limit"
				:total="questionPage.total" :page-sizes="[10, 20, 50, 100]"
				layout="total, sizes, prev, pager, next" @current-change="searchQuestion" @size-change="searchQuestion" />
		</div>
		<template #footer>
			<el-button @click="cancelSelectQuestion">取消</el-button>
			<el-button type="primary" @click="confirmSelectQuestion">确认</el-button>
		</template>
	</el-dialog>

	<!-- 单题设分 -->
	<el-dialog v-model="showScorePage" title="单题设分" width="1060px" top="6vh">
		<el-collapse v-model="openScoreKeys">
			<el-collapse-item v-for="(score, sid) in scores" :key="sid" :name="Number(sid)"
				:title="questionTypes[sid]?.questype">
				<el-table v-if="score.questions" :data="score.questions" row-key="questionid" stripe>
					<el-table-column prop="questionid" label="ID" width="70" />
					<el-table-column label="题干" min-width="240">
						<template #default="{ row }">
							<div class="questionCell" v-html="row.question"></div>
						</template>
					</el-table-column>
					<el-table-column label="分数" width="150">
						<template #default="{ row }">
							<el-input v-model="examscore.examscore[row.questionid]" placeholder="分数" />
						</template>
					</el-table-column>
				</el-table>
				<template v-if="score.rowsquestions">
					<div v-for="(rowsquestion, rid) in score.rowsquestions" :key="rid" style="margin-top:10px">
						<div class="quoteBlock" v-html="rowsquestion.question"></div>
						<el-table :data="rowsquestion.data" row-key="questionid" stripe>
							<el-table-column prop="questionid" label="ID" width="70" />
							<el-table-column label="题干" min-width="240">
								<template #default="{ row }">
									<div class="questionCell" v-html="row.question"></div>
								</template>
							</el-table-column>
							<el-table-column label="分数" width="150">
								<template #default="{ row }">
									<el-input v-model="examscore.examscore[row.questionid]" placeholder="分数" />
								</template>
							</el-table-column>
						</el-table>
					</div>
				</template>
			</el-collapse-item>
		</el-collapse>
		<template #footer>
			<el-button @click="showScorePage = false">取消</el-button>
			<el-button type="primary" @click="confirmScore">确认</el-button>
		</template>
	</el-dialog>
</template>
<script>
import examApi from '@/framework/api/admin/exam.js';
import { ElMessage, ElMessageBox } from 'element-plus';
import { withConfirm, withLayer } from "@/framework/utils/decorators.js";
import mySort from "@/views/components/master/Sort.vue";
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/Paper',
	tableColumnDefs: [
		{ key: 'examid', label: 'ID' },
		{ key: 'col2', label: '试卷类型' },
		{ key: 'exam', label: '试卷名称' },
		{ key: 'subject', label: '科目名称' },
		{ key: 'examtotalscore', label: '总分' },
		{ key: 'examtime', label: '组卷时间' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting, mySort },
	data() {
		return {
			paperTypes: { "1": "随机组卷", "2": "手动组卷" },
			levels: { '1': '易', '2': '中', '3': '难' },
			dataSource: [],
			questionDataSource: [],
			subjects: [],
			sections: [],
			points: [],
			questionTypes: {},
			search: {},
			questionSearch: { haschildren: 0 },
			selectedKeys: [],
			selectedQuestionsKeys: [],
			selectedRowsQuestionsKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			questionPage: { current: 1, limit: 20, total: 0 },
			model: {},
			scores: {},
			examscore: { examscore: {} },
			openScoreKeys: [],
			totalscore: 0,
			readonly: false,
			showAddPage: false,
			showModifyPage: false,
			showSelectQuestionPage: false,
			showScorePage: false,
			rules: {
				examsubject: [{ required: true, message: '请选择考试科目', trigger: 'change' }],
				exam: [{ required: true, message: '请输入试卷名称', trigger: 'blur' }],
				examtotaltime: [{ required: true, message: '请输入考试时间', trigger: 'blur' }],
				examtotalscore: [{ required: true, message: '请输入总分', trigger: 'blur' }],
				exampassmark: [{ required: true, message: '请输入及格线', trigger: 'blur' }]
			}
		};
	},
	computed: {
		questionDialogTitle() {
			return this.readonly ? '看题' : '选题';
		},
		selectednumber() {
			const number = {};
			const examquestions = this.model.examquestions || null;
			for (let x in this.questionTypes) {
				number[x] = {
					question: examquestions?.[x]?.questions?.length ?? 0,
					rowsquestion: examquestions?.[x]?.rowsquestions?.length ?? 0
				};
			}
			return number;
		}
	},
	async mounted() {
		await this.getQuestionTypes();
		await this.getSubjects();
		await this.getData();
	},
	methods: {
		getQuestionTypes: async function () {
			this.questionTypes = await examApi.getAllQuestionTypes();
		},
		getSubjects: async function () {
			this.subjects = await examApi.getAllSubjects();
		},
		getData: async function () {
			await withLayer(async () => {
				const data = await examApi.getPaperList({
					search: this.search,
					limit: this.page.limit,
					page: this.page.current
				});
				this.page.current = data.page;
				this.page.total = data.total;
				this.page.limit = data.limit;
				this.dataSource = data.data;
			}, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		showAdd: function (examtype) {
			this.model = {
				examsetting: { lite: [], questionTypes: {}, examScale: {}, shuffleOptions: 0 },
				examquestions: {},
				sort: {},
				examscalemodel: 0,
				examtype
			};
			this.showAddPage = true;
		},
		showModify: async function (paperid) {
			const model = await examApi.getPaper(paperid);
			const sort = {};
			if (model.examsetting?.lite) {
				model.examsetting.lite.map(item => {
					if (this.questionTypes[item]) sort[item] = this.questionTypes[item].questype;
				});
			}
			if (!model.examsetting.examScale) model.examsetting.examScale = {};
			if (!model.examsetting.questionTypes) model.examsetting.questionTypes = {};
			// 存量试卷没有该字段，统一按“关闭”兜底，避免后端取不到值
			if (model.examsetting.shuffleOptions === undefined) model.examsetting.shuffleOptions = 0;
			model.sort = sort;
			if (model.examscalemodel === undefined) model.examscalemodel = 0;
			this.model = model;
			this.showModifyPage = true;
		},
		delPaper: function (id) {
			withConfirm('删除后试卷无法恢复，确定要操作吗？', async () => {
				await examApi.delPapers(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		addPaper: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.addPaper(this.model);
					this.showAddPage = false;
				}, '添加成功', null, this.getData);
			});
		},
		modifyPaper: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.modifyPaper(this.model);
					this.showModifyPage = false;
				}, '保存成功', null, this.getData);
			});
		},
		changeSubject: async function (subjectid) {
			const subject = await examApi.getSubject(subjectid);
			const sort = {};
			const model = JSON.parse(JSON.stringify(this.model));
			model.examquestions = {};
			model.examsetting = model.examsetting || {};
			model.examsetting.lite = [];
			if (subject.subjectsetting) {
				subject.subjectsetting.map(item => {
					if (this.questionTypes[item]) {
						sort[item] = this.questionTypes[item].questype;
						model.examquestions[item] = { questions: [], rowsquestions: [] };
						model.examsetting.lite.push(item);
					}
				});
			}
			model.examsetting.questionTypes = {};
			model.examsetting.examScale = {};
			model.examsetting.lite.map(item => {
				model.examsetting.questionTypes[item] = {
					number: 0, score: 0, describe: '',
					easyNumber: 0, middleNumber: 0, hardNumber: 0
				};
			});
			model.examscalemodel = 0;
			model.sort = sort;
			this.model = model;
		},
		clearSelectedQuestions: function (questype) {
			if (this.model.examquestions?.[questype]) {
				this.model.examquestions[questype] = { questions: [], rowsquestions: [] };
				ElMessage.success('已清空');
			}
		},
		showSelectedQuestions: function (questype, isrows) {
			if (isrows) {
				if ((this.model.examquestions?.[questype]?.rowsquestions?.length ?? 0) <= 0) {
					ElMessage.warning('没有选择试题');
					return;
				}
			} else {
				if ((this.model.examquestions?.[questype]?.questions?.length ?? 0) <= 0) {
					ElMessage.warning('没有选择试题');
					return;
				}
			}
			this.questionSearch.questype = questype;
			this.questionSearch.questiontype = questype;
			this.questionSearch.haschildren = isrows ? 1 : 0;
			this.selectedQuestionsKeys = (this.model.examquestions?.[questype]?.questions ?? []).map(Number);
			this.selectedRowsQuestionsKeys = (this.model.examquestions?.[questype]?.rowsquestions ?? []).map(Number);
			this.readonly = true;
			this.searchQuestion(questype, true);
			this.showSelectQuestionPage = true;
		},
		selectQuestions: function (questiontype) {
			this.questionSearch.questiontype = questiontype;
			this.questionSearch.haschildren = 0;
			this.selectedQuestionsKeys = (this.model.examquestions?.[questiontype]?.questions ?? []).map(Number);
			this.selectedRowsQuestionsKeys = (this.model.examquestions?.[questiontype]?.rowsquestions ?? []).map(Number);
			this.readonly = false;
			this.searchQuestion();
			this.getSections(this.model.examsubject);
			this.showSelectQuestionPage = true;
		},
		onQuestionSelection: function (rows) {
			if (this.questionSearch.haschildren === 1) {
				this.selectedRowsQuestionsKeys = rows.map(i => i.questionid);
			} else {
				this.selectedQuestionsKeys = rows.map(i => i.questionid);
			}
		},
		searchQuestion: async function (questiontype, withids) {
			await withLayer(async () => {
				this.questionSearch.subjectid = this.model.examsubject;
				if (this.questionSearch.haschildren === 1) {
					this.questionSearch.ids = withids
						? (this.model.examquestions?.[questiontype]?.rowsquestions ?? [0])
						: {};
					const data = await examApi.getQuestionList({
						search: this.questionSearch,
						limit: this.questionPage.limit,
						page: this.questionPage.current,
						haschildren: 1
					});
					this.questionPage.current = data.page;
					this.questionPage.total = data.total;
					this.questionPage.limit = data.limit;
					this.questionDataSource = data.data;
				} else {
					this.questionSearch.ids = withids
						? (this.model.examquestions?.[questiontype]?.questions ?? [0])
						: {};
					const data = await examApi.getQuestionList({
						search: this.questionSearch,
						limit: this.questionPage.limit,
						page: this.questionPage.current
					});
					this.questionPage.current = data.page;
					this.questionPage.total = data.total;
					this.questionPage.limit = data.limit;
					this.questionDataSource = data.data;
				}
			}, null);
		},
		getSections: async function (subjectid) {
			if (subjectid > 0) {
				this.sections = await examApi.getAllSections({ subjectid });
			} else {
				this.sections = [];
			}
		},
		changeSection: async function (sectionid) {
			if (sectionid && sectionid.length > 0) {
				this.points = await examApi.getAllPoints({ sectionid });
			} else {
				this.points = [];
			}
		},
		cancelSelectQuestion: function () {
			this.selectedQuestionsKeys = [];
			this.selectedRowsQuestionsKeys = [];
			this.showSelectQuestionPage = false;
		},
		confirmSelectQuestion: function () {
			const model = JSON.parse(JSON.stringify(this.model));
			if (!model.examquestions) model.examquestions = {};
			model.examquestions[this.questionSearch.questiontype] = {
				questions: (this.selectedQuestionsKeys ?? []).map(Number),
				rowsquestions: (this.selectedRowsQuestionsKeys ?? []).map(Number)
			};
			this.selectedQuestionsKeys = [];
			this.selectedRowsQuestionsKeys = [];
			this.model = model;
			this.showSelectQuestionPage = false;
		},
		showSetScore: async function (row) {
			await withLayer(async () => {
				this.totalscore = row.examtotalscore;
				const paperId = row.examid;
				const data = await examApi.getPaperQuestion(paperId);
				const examscore = data.examscore ?? {};
				const openkeys = [];
				Object.values(this.questionTypes).map(item => {
					if (data.questions?.[item.questid]?.questions || data.questions?.[item.questid]?.rowsquestions) {
						openkeys.push(item.questid);
					}
				});
				this.openScoreKeys = openkeys;
				this.examscore = { examid: paperId, examscore };
				this.scores = data.questions ?? {};
				this.showScorePage = true;
			}, null);
		},
		confirmScore: function () {
			const sumScore = Object.values(this.examscore.examscore).reduce((sum, current) => sum + Number(current || 0), 0);
			if (sumScore.toFixed(0) !== Number(this.totalscore).toFixed(0)) {
				ElMessageBox.alert('试题分数和与总分不一致', '错误提示', { type: 'warning' });
				return;
			}
			this.execute(async () => {
				await examApi.modifyPaper(this.examscore);
				this.showScorePage = false;
			}, '设置成功', null, this.getData);
		},
		downloadPaper: async function (paperId) {
			await withLayer(async () => {
				const data = await examApi.downloadPaper(paperId);
				const a = document.createElement("a");
				a.download = "data.docx";
				const blob = new Blob([data]);
				const downloadURL = (window.URL || window.webkitURL).createObjectURL(blob);
				a.href = downloadURL;
				a.click();
				URL.revokeObjectURL(downloadURL);
			}, null);
		}
	}
}
</script>
<style scoped>
.questionCell :deep(img) {
	max-width: 100%;
}
.questionCell :deep(p) {
	margin: 0;
}
.quoteBlock {
	border-left: 4px solid var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
	padding: 8px 12px;
	border-radius: 3px;
	margin-bottom: 6px;
}
</style>