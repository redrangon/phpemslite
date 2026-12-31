<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="考场ID">
					<el-input v-model="search.basicid" clearable class="w120" />
				</el-form-item>
				<el-form-item label="关键词">
					<el-input v-model="search.keyword" clearable class="w160" />
				</el-form-item>
				<el-form-item label="科目">
					<el-select v-model="search.basicsubjectid" placeholder="请选择科目" clearable class="w160">
						<el-option v-for="(subject, sid) in subjects" :key="sid" :value="Number(sid)" :label="subject" />
					</el-select>
				</el-form-item>
				<el-form-item label="分类">
					<el-tree-select v-model="search.basiccatid" :data="cats" :props="treeProps" node-key="id" check-strictly clearable
						placeholder="选择分类" class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button v-if="!isTeach" type="primary" @click="showAdd">添加考场</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="basicid" class="w-full" @selection-change="onSelect">
			<el-table-column v-if="!isTeach" type="selection" width="48" fixed="left" />
			<el-table-column v-if="colVisible('basicid')" prop="basicid" label="ID" width="64" />
			<el-table-column v-if="colVisible('col2')" label="缩略图" width="80">
				<template #default="{ row }">
					<el-image v-if="row.basicthumb" :src="row.basicthumb" fit="cover" class="listThumb" />
					<div v-else class="listThumb empty"><el-icon><Picture /></el-icon></div>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('basic')" prop="basic" label="考场名称" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('catname')" prop="catname" label="考场分类" width="105" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col5')" label="考试科目" width="120" show-overflow-tooltip>
				<template #default="{ row }">{{ subjects[row.basicsubjectid] }}</template>
			</el-table-column>
			<el-table-column v-if="colVisible('basicnumber')" prop="basicnumber" label="开通人数" width="100" />
			<el-table-column label="操作" width="220" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="showBasicPrice(row.basicid)">价格</el-button>
					<el-button link @click="showMember(row.basicid)">人员</el-button>
					<el-button v-if="!isTeach" link @click="showModify(row)">编辑</el-button>
					<el-dropdown trigger="click" @command="cmd => handleMore(cmd, row)">
                        <el-button link class="moreBtn">更多<el-icon><ArrowDown /></el-icon></el-button>
						<template #dropdown>
							<el-dropdown-menu>
								<el-dropdown-item command="monitor">监考</el-dropdown-item>
								<el-dropdown-item command="config">配置</el-dropdown-item>
								<el-dropdown-item command="unscore">批卷</el-dropdown-item>
								<el-dropdown-item command="score">成绩</el-dropdown-item>
								<el-dropdown-item v-if="!isTeach" command="delete" divided>删除</el-dropdown-item>
							</el-dropdown-menu>
						</template>
					</el-dropdown>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button v-if="!isTeach" type="danger" @click="delBasic()" :disabled="selectedKeys.length < 1">删除选择考场</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[10, 20, 50]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<!-- 考场设置 -->
	<el-dialog v-model="showConfigPage" title="考场设置" width="1200px" top="5vh">
		<el-form :model="basicModel" label-width="160px" ref="configPageFrom" class="configForm">
			<div class="groupTitle rangeTitle">
				<span>考试范围设定</span>
				<div v-if="sectionCount > 0" class="rangeTools">
					<span class="rangeCount">已选 <b>{{ selectedCount }}</b> / {{ totalCount }}</span>
					<el-checkbox v-model="onlySelected">只看已选</el-checkbox>
					<el-divider direction="vertical" />
					<el-button link type="primary" @click="selectAllPoints">全部章节全选</el-button>
					<el-button link @click="inversePoints">反选</el-button>
					<el-button link @click="clearAllPoints">全部清空</el-button>
				</div>
			</div>
			<el-empty v-if="sectionCount === 0" description="该考场尚未选择考试科目，无章节可配置" :image-size="70" />
			<div v-else-if="visibleSections.length === 0" class="rangeEmptyTip">
				没有已选知识点的章节，取消勾选「只看已选」可查看全部章节
			</div>
			<div v-for="item in visibleSections" :key="item.sid" class="rangeItem">
				<div class="rangeName" :title="item.name">{{ item.name }}</div>
				<div class="rangeField">
					<el-select v-model="basicModel.basicpoint[item.sid]" multiple clearable filterable
						collapse-tags collapse-tags-tooltip :max-collapse-tags="3"
						:disabled="item.total === 0" :placeholder="item.total === 0 ? '该章节暂无知识点' : '请选择'"
						class="rangeSelect">
						<el-option v-for="(point, pid) in (points[item.sid] || {})" :key="pid" :value="pid" :label="point" />
					</el-select>
					<span class="rangeItemCount" :class="{ zero: item.selected === 0 }">
						{{ item.selected }}/{{ item.total }}
					</span>
					<el-button link type="primary" :disabled="item.total === 0" @click="selectSection(item)">全选</el-button>
					<el-button link :disabled="item.selected === 0" @click="clearSection(item)">清空</el-button>
				</div>
			</div>

			<div class="groupTitle">考场配置</div>
			<el-form-item label="配比设定">
				<el-radio-group v-model="basicModel.basicexam.rulemodel">
					<el-radio :value="0">考试范围约束题型配比</el-radio>
					<el-radio :value="1">考试范围不约束题型配比</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="考场模式">
				<el-radio-group v-model="basicModel.basicexam.model">
					<el-radio :value="0">全功能模式【显示试题库】</el-radio>
					<el-radio :value="1">练习模式【不显示试题库】</el-radio>
					<el-radio :value="2">考试模式</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="试题排序">
				<el-radio-group v-model="basicModel.basicexam.changesequence">
					<el-radio :value="0">正式考试不打乱试题</el-radio>
					<el-radio :value="1">正式考试打乱试题</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="模拟考试试卷">
				<el-select v-model="basicModel.basicexam.auto" multiple clearable placeholder="请选择" style="width:90%">
					<el-option v-for="(paper, pid) in papers" :key="pid" :value="pid" :label="paper" />
				</el-select>
			</el-form-item>
			<el-form-item label="模拟考试试卷模板">
				<el-select v-model="basicModel.basicexam.autotemplate" placeholder="请选择" class="w260">
					<el-option value="0" label="整页显示" />
					<el-option value="1" label="一页一题" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试试卷">
				<el-select v-model="basicModel.basicexam.self" multiple clearable placeholder="请选择" style="width:90%">
					<el-option v-for="(paper, pid) in papers" :key="pid" :value="pid" :label="paper" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试试卷模板">
				<el-select v-model="basicModel.basicexam.selftemplate" placeholder="请选择" class="w260">
					<el-option value="0" label="整页显示" />
					<el-option value="1" label="一页一题" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试开始时间">
				<el-space>
					<el-date-picker v-model="basicModel.basicexam.opentime" type="datetime"
						value-format="YYYY-MM-DD HH:mm:ss" placeholder="选择时间" class="w220" />
					<span class="fieldTip">不填写为不限制开始时间</span>
				</el-space>
			</el-form-item>
			<el-form-item label="正式考试结束时间">
				<el-space>
					<el-date-picker v-model="basicModel.basicexam.closetime" type="datetime"
						value-format="YYYY-MM-DD HH:mm:ss" placeholder="选择时间" class="w220" />
					<span class="fieldTip">不填写为不限制结束时间</span>
				</el-space>
			</el-form-item>
			<el-form-item label="正式考试抽卷规则">
				<el-radio-group v-model="basicModel.basicexam.selectrule">
					<el-radio :value="0">系统随机抽卷</el-radio>
					<el-radio :value="1">用户手动选卷</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="未答完题禁止交卷">
				<el-radio-group v-model="basicModel.basicexam.fullsubmit">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">开启</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="开考限制">
				<el-space>
					<el-input v-model="basicModel.basicexam.unjointime" class="w120" />
					<span class="fieldTip">（填写分钟数，开考经过设定分钟时间后禁止抽卷，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="限考次数">
				<el-space>
					<el-input v-model="basicModel.basicexam.examnumber" class="w120" />
					<span class="fieldTip">（正式考试最多考试次数，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="切屏次数">
				<el-space>
					<el-input v-model="basicModel.basicexam.screennumber" class="w120" />
					<span class="fieldTip">（考试时允许的切屏次数，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="交卷后">
				<el-radio-group v-model="basicModel.basicexam.notviewscore">
					<el-radio :value="0">直接显示分数</el-radio>
					<el-radio :value="1">暂不显示分数</el-radio>
				</el-radio-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showConfigPage = false">取消</el-button>
			<el-button type="primary" @click="submitConfig">确认</el-button>
		</template>
	</el-dialog>

	<!-- 添加考场 -->
	<el-dialog v-model="showAddPage" title="添加考场" width="960px">
		<el-form :model="model" :rules="rules" label-width="110px" ref="addPageFrom">
			<el-form-item label="考场名称" prop="basic">
				<el-input v-model="model.basic" placeholder="考场名称" />
			</el-form-item>
			<el-form-item label="考场缩略图" prop="basicthumb">
				<myThumb v-model:src="model.basicthumb" style="width:160px;height:120px;" />
			</el-form-item>
			<el-form-item label="考场分类" prop="basiccatid">
				<el-tree-select v-model="model.basiccatid" :data="cats" :props="treeProps" node-key="id" check-strictly
					placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="考试科目" prop="basicsubjectid">
				<el-select v-model="model.basicsubjectid" placeholder="请选择考试科目" class="w-full">
					<el-option v-for="(subject, sid) in subjects" :key="sid" :value="Number(sid)" :label="subject" />
				</el-select>
			</el-form-item>
			<el-form-item label="人脸对比时间" prop="basicfacetime">
				<el-radio-group v-model="model.basicfacetime">
					<el-radio v-for="m in faceTimes" :key="m.value" :value="m.value">{{ m.label }}</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="考场简介" prop="basicdescribe">
				<el-input v-model="model.basicdescribe" type="textarea" :rows="3" placeholder="请输入考场简介" />
			</el-form-item>
			<el-form-item label="考场详情" prop="basictext">
				<myEditor v-model:content="model.basictext" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<!-- 编辑考场 -->
	<el-dialog v-model="showModifyPage" title="编辑考场" width="960px">
		<el-form :model="modify" :rules="rules" label-width="110px" ref="modifyPageFrom">
			<el-form-item label="考场名称" prop="basic">
				<el-input v-model="modify.basic" placeholder="考场名称" />
			</el-form-item>
			<el-form-item label="考场缩略图" prop="basicthumb">
				<myThumb v-model:src="modify.basicthumb" style="width:160px;height:120px;" />
			</el-form-item>
			<el-form-item label="考场分类" prop="basiccatid">
				<el-tree-select v-model="modify.basiccatid" :data="cats" :props="treeProps" node-key="id" check-strictly
					placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="考试科目" prop="basicsubjectid">
				<el-select v-model="modify.basicsubjectid" placeholder="请选择考试科目" class="w-full">
					<el-option v-for="(subject, sid) in subjects" :key="sid" :value="Number(sid)" :label="subject" />
				</el-select>
			</el-form-item>
			<el-form-item label="人脸对比时间" prop="basicfacetime">
				<el-radio-group v-model="modify.basicfacetime">
					<el-radio v-for="m in faceTimes" :key="m.value" :value="m.value">{{ m.label }}</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="考场简介" prop="basicdescribe">
				<el-input v-model="modify.basicdescribe" type="textarea" :rows="3" placeholder="请输入考场简介" />
			</el-form-item>
			<el-form-item label="考场详情" prop="basictext">
				<myEditor v-model:content="modify.basictext" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped>
/* 搜索条宽度走 utilities.css 的 w120/w160/w200，不再写内联 style */
.groupTitle {
	font-size: 14px;
	font-weight: 600;
	border-left: 3px solid var(--el-color-primary);
	padding-left: 8px;
	margin: 16px 0 14px;
}
.fieldTip {
	color: var(--el-text-color-secondary);
	font-size: 13px;
}
/* ── 考试范围批量选择 ── */
.rangeTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	flex-wrap: wrap;
	gap: 8px;
}
.rangeTools {
	display: flex;
	align-items: center;
	gap: 8px;
	font-weight: 400;
}
.rangeTools .el-button + .el-button {
	margin-left: 0;
}
.rangeCount {
	font-size: 13px;
	color: var(--el-text-color-secondary);
}
.rangeCount b {
	color: var(--el-color-primary);
	font-weight: 600;
}
.rangeEmptyTip {
	color: var(--el-text-color-secondary);
	font-size: 13px;
	padding: 12px 4px 20px;
}
.rangeItem {
	display: flex;
	align-items: flex-start;
	gap: 12px;
	padding: 6px 0 10px;
	border-bottom: 1px dashed var(--el-border-color-lighter);
}
.rangeItem:last-child {
	border-bottom: 0;
}
.rangeName {
	width: 168px;
	flex: 0 0 168px;
	text-align: right;
	font-size: 14px;
	line-height: 32px;
	color: var(--el-text-color-regular);
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
}
.rangeField {
	flex: 1;
	min-width: 0;
	display: flex;
	align-items: center;
	gap: 10px;
}
.rangeSelect {
	flex: 1;
	min-width: 0;
}
.rangeItemCount {
	flex: 0 0 56px;
	font-size: 13px;
	color: var(--el-color-primary);
	text-align: center;
	font-variant-numeric: tabular-nums;
}
.rangeItemCount.zero {
	color: var(--el-text-color-placeholder);
}
.rangeField .el-button + .el-button {
	margin-left: 0;
}
.configForm {
	max-height: 68vh;
	overflow-y: auto;
	padding-right: 8px;
}
.listThumb {
	width: 32px;
	height: 32px;
	border-radius: var(--pe-radius-sm);
}
.listThumb.empty {
	display: flex;
	align-items: center;
	justify-content: center;
	background: var(--el-fill-color-light);
	color: var(--el-text-color-placeholder);
	font-size: 16px;
}
/* 「更多」按钮：图标与文字贴紧，整组操作不超出列宽 */
.moreBtn {
	gap: 2px;
}
.moreBtn .el-icon {
	margin-left: 0;
	font-size: 12px;
}
</style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import myEditor from "@/views/components/master/Editor.vue";
import baseMixin from "@/framework/mixins/baseMixin.js";
import { TREE_PROPS } from '@/framework/utils/dataProps';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'exam/Basic',
	tableColumnDefs: [
		{ key: 'basicid', label: 'ID' },
		{ key: 'col2', label: '缩略图' },
		{ key: 'basic', label: '考场名称' },
		{ key: 'catname', label: '考场分类' },
		{ key: 'col5', label: '考试科目' },
		{ key: 'basicnumber', label: '开通人数' },
		{ key: 'col7', label: '状态' }
	],
	name: 'examBasic',
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting,
		myEditor,
		myThumb
	},
	data() {
		return {
			dataSource: [],
			selectedKeys: [],
			page: { limit: 10, current: 1, total: 0 },
			search: {},
			subjects: [],
			cats: [],
			treeProps: TREE_PROPS,
			model: {},
			modify: {},
			showAddPage: false,
			showModifyPage: false,
			showConfigPage: false,
			basicModel: { basicpoint: {}, basicexam: {} },
			sections: {},
			points: {},
			/* 考试范围辅助：只看已选章节 */
			onlySelected: false,
			papers: [],
			faceTimes: [
				{ value: 0, label: '不验证' },
				{ value: 10, label: '10分钟' },
				{ value: 20, label: '20分钟' },
				{ value: 30, label: '30分钟' },
				{ value: 40, label: '40分钟' },
				{ value: 50, label: '50分钟' },
				{ value: 60, label: '60分钟' }
			],
			rules: {
				basic: [{ required: true, message: '请输入考场名称', trigger: 'blur' }],
				basiccatid: [{ required: true, message: '请选择考场分类', trigger: 'change' }],
				basicsubjectid: [{ required: true, message: '请选择考试科目', trigger: 'change' }]
			}
		}
	},
	computed: {
		/* 教师端：考场只能查看与改“设置”，不能新增/编辑/删除 */
		isTeach() {
			return this.$route.path.startsWith('/desktop/teach');
		},
		sectionCount() {
			if (Array.isArray(this.sections)) return this.sections.length;
			return Object.keys(this.sections || {}).length;
		},
		/* 全部章节 + 每章知识点总数/已选数 */
		allSections() {
			if (Array.isArray(this.sections) || !this.sections) return [];
			return Object.keys(this.sections).map(sid => {
				const ids = Object.keys(this.points[sid] || {});
				const selected = (this.basicModel.basicpoint?.[sid] || []).filter(pid => ids.includes(String(pid)));
				return {
					sid,
					name: this.sections[sid],
					total: ids.length,
					ids,
					selected: selected.length
				};
			});
		},
		visibleSections() {
			return this.onlySelected ? this.allSections.filter(s => s.selected > 0) : this.allSections;
		},
		totalCount() {
			return this.allSections.reduce((sum, s) => sum + s.total, 0);
		},
		selectedCount() {
			return this.allSections.reduce((sum, s) => sum + s.selected, 0);
		}
	},
	async mounted() {
		this.cats = await examApi.getCategroyTree();
		this.subjects = await examApi.getAllSubjects();
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(
				async () => {
					const data = await examApi.getBasicList({
						search: this.search,
						limit: this.page.limit,
						page: this.page.current
					});
					this.page.current = data.page;
					this.page.total = data.total;
					this.page.limit = data.limit;
					this.dataSource = data.data;
				}, null, null
			);
		},
		searchData: function () {
			this.page.current = 1;
			this.getData();
		},
		onSelect: function (rows) {
			this.selectedKeys = rows.map(r => r.basicid);
		},
		showAdd: function () {
			this.model = { basicfacetime: 0 };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.addBasic(this.model);
					this.showAddPage = false;
				}, '添加成功', null, this.getData);
			});
		},
		showModify: function (row) {
			this.modify = JSON.parse(JSON.stringify(row));
			this.modify.basicstatus = this.modify.basicstatus === 1;
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				await this.execute(async () => {
					await examApi.modifyBasic(this.modify);
					this.showModifyPage = false;
				}, '保存成功', null, this.getData);
			});
		},
		delBasic: function (id) {
			this.confirmDelete(async () => {
				await examApi.delBasics(id ? [id] : this.selectedKeys);
				await this.getData();
			});
		},
		config: async function (basicid) {
			await this.execute(
				async () => {
					const data = await examApi.getBasic(basicid);
					/* basicpoint/basicexam 正常是对象；后端清空后可能存成 "[]"，统一归一成对象 */
					if (!data.basicpoint || typeof data.basicpoint !== 'object' || Array.isArray(data.basicpoint)) data.basicpoint = {};
					if (!data.basicexam || typeof data.basicexam !== 'object' || Array.isArray(data.basicexam)) data.basicexam = {};
					this.basicModel = data;
					this.papers = await examApi.getAllPapers({
						subjectid: this.basicModel.basicsubjectid,
						search: {}
					});
					if (this.basicModel.basicsubjectid > 0) {
						this.sections = await examApi.getAllSections({
							subjectid: this.basicModel.basicsubjectid
						});
						this.points = await examApi.getAllPoints({
							subjectid: this.basicModel.basicsubjectid
						});
					} else {
						this.sections = [];
						this.points = {};
					}
					this.showConfigPage = true;
				}, null, '加载失败'
			)
		},
		/* ── 考试范围批量选择 ── */
		/* 整对象赋值，保证 Vue 3 响应式对新增/删除章节键也能立即刷新 */
		setSectionPoints: function (sid, list) {
			this.basicModel.basicpoint = { ...(this.basicModel.basicpoint || {}), [sid]: list };
		},
		selectSection: function (item) {
			this.setSectionPoints(item.sid, [...item.ids]);
		},
		clearSection: function (item) {
			this.setSectionPoints(item.sid, []);
		},
		selectAllPoints: function () {
			const next = { ...(this.basicModel.basicpoint || {}) };
			this.allSections.forEach(s => {
				if (s.total > 0) next[s.sid] = [...s.ids];
			});
			this.basicModel.basicpoint = next;
		},
		inversePoints: function () {
			const next = {};
			this.allSections.forEach(s => {
				if (!s.total) return;
				const selected = new Set((this.basicModel.basicpoint?.[s.sid] || []).map(String));
				const rest = s.ids.filter(pid => !selected.has(pid));
				if (rest.length) next[s.sid] = rest;
			});
			this.basicModel.basicpoint = next;
		},
		clearAllPoints: function () {
			this.basicModel.basicpoint = {};
		},
		submitConfig: async function () {
			await this.execute(
				async () => {
					/* 空章节不落库，避免 basicpoint 里堆积 "22":[] 这类空键 */
					const basicpoint = {};
					Object.keys(this.basicModel.basicpoint || {}).forEach(sid => {
						const list = this.basicModel.basicpoint[sid];
						if (Array.isArray(list) && list.length) basicpoint[sid] = list;
					});
					const params = {
						basicid: this.basicModel.basicid,
						basicpoint,
						basicexam: this.basicModel.basicexam
					};
					/* 教师端只能改考试范围与考场配置，走独立的 config 动作（不带名称/科目等基础字段） */
					if (this.isTeach) await examApi.saveBasicConfig(params);
					else await examApi.modifyBasic(params);
					this.showConfigPage = false;
				},
				'保存成功', '保存失败', this.getData
			);
		},
		showBasicPrice: function (basicId) {
			const base = this.isTeach ? '/desktop/teach' : '/desktop/master';
			this.$router.push(base + '/exam/price/' + basicId);
		},
		showUnScore: function (basicId) {
			const base = this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach' : '/desktop/master';
			this.$router.push(base + '/exam/decide/' + basicId);
		},
		monitor: function (basicId) {
			const base = this.isTeach ? '/desktop/teach' : '/desktop/master';
			this.$router.push(base + '/exam/monitor/' + basicId);
		},
		showScore: function (basicId) {
			const base = this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach' : '/desktop/master';
			this.$router.push(base + '/exam/history/' + basicId);
		},
		showMember: function (basicId) {
			const base = this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach' : '/desktop/master';
			this.$router.push(base + '/exam/member/' + basicId);
		},
		/* 操作列超过 4 个动作时收进「更多」下拉，避免在窄屏下把中间列全遮住 */
		handleMore: function (command, row) {
			const actions = {
				monitor: () => this.monitor(row.basicid),
				config: () => this.config(row.basicid),
				unscore: () => this.showUnScore(row.basicid),
				score: () => this.showScore(row.basicid),
				delete: () => this.delBasic(row.basicid)
			};
			const action = actions[command];
			if (action) action();
		}
	}
}
</script>