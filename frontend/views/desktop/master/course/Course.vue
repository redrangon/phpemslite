<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable placeholder="课件名称" class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-space>
				<el-button type="primary" @click="showAddPage">添加课件</el-button>
				<el-button type="primary" v-if="dirid > 0" @click="upLevel">向上一级</el-button>
			</el-space>
			<el-button type="primary" @click="showStruct">课件结构图</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="courseid" stripe @selection-change="selectedKeys = $event.map(i => i.courseid)">
			<el-table-column type="selection" width="50" fixed="left" />
			<el-table-column v-if="colVisible('col1')" label="排序" width="66">
				<template #default="{ row }">
					<el-input v-model="row.coursesequence" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('courseid')" prop="courseid" label="ID" width="60" />
			<el-table-column v-if="colVisible('col3')" label="缩略图" width="90">
				<template #default="{ row }">
					<el-avatar :src="row.coursethumb" :size="40" shape="square">
						<el-icon><Picture /></el-icon>
					</el-avatar>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('coursetitle')" prop="coursetitle" label="课程名称" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('col5')" label="课件类型" width="95">
				<template #default="{ row }">
					<span v-if="row.coursemodule === 'pdf'">PDF课件</span>
					<span v-else-if="row.coursemodule === 'video'">视频课件</span>
					<span v-else-if="row.coursemodule === 'html'">文本课件</span>
					<span v-else-if="row.coursemodule === 'md'">MarkDown</span>
					<span v-else-if="row.coursemodule === 'yaml'">脚本课程</span>
					<span v-else>文件夹</span>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('courseinputtime')" prop="courseinputtime" label="发布时间" width="165" />
			<el-table-column label="操作" width="190" fixed="right">
				<template #default="{ row }">
					<el-button v-if="row.coursemodule === 'dir'" link type="primary" size="small" @click="courseDir(row.courseid)">课件</el-button>
					<el-button link type="primary" size="small" @click="showMoveDir(row)">移动</el-button>
					<el-button link type="primary" size="small" @click="modifyPage(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delCourse(row.courseid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="danger" :disabled="selectedKeys.length < 1" @click="delCourse()">删除选中数据</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showMoveDirPage" title="移动课件" width="480px" top="12vh">
		<el-form ref="moveDirPageFrom" :model="targetData" label-width="110px">
			<el-form-item label="目标文件夹" prop="coursedirid">
				<el-tree-select v-model="targetData.coursedirid" :data="moveData" :props="moveProps"
					check-strictly placeholder="选择目标文件夹" class="w-full" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showMoveDirPage = false">取消</el-button>
			<el-button type="primary" @click="submitMove">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showStructPage" title="课件结构图" width="800px" top="6vh">
		<div style="max-height:60vh;overflow:auto">
			<courseTree :data="treeData" />
		</div>
	</el-dialog>

	<el-dialog v-model="showCoursePage" title="添加课件" width="960px" top="5vh" destroy-on-close>
		<el-form ref="addPageFrom" :model="model" :rules="addFormRules" label-width="100px">
			<el-form-item label="课件类型" prop="coursemodule">
				<el-radio-group v-model="model.coursemodule" @change="onModuleChange('add')">
					<el-radio-button value="dir">文件夹</el-radio-button>
					<el-radio-button value="html">文本课程</el-radio-button>
					<el-radio-button value="video">视频课程</el-radio-button>
					<el-radio-button value="pdf">PDF课程</el-radio-button>
					<el-radio-button value="md">MarkDown</el-radio-button>
					<el-radio-button v-if="yamlEnabled || model.coursemodule === 'yaml'" value="yaml">脚本课程</el-radio-button>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="课件名称" prop="coursetitle">
				<el-input v-model="model.coursetitle" placeholder="请输入课件名称" />
			</el-form-item>
			<el-form-item label="缩略图" prop="coursethumb">
				<myThumb v-model:src="model.coursethumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'video'" label="课件来源">
				<el-radio-group v-model="modelVideoSource" @change="switchVideoSource('add')">
					<el-radio-button value="upload">上传文件</el-radio-button>
					<el-radio-button value="link">填写外链</el-radio-button>
				</el-radio-group>
				<div class="sourceHint">外链支持 mp4 / m3u8；OSS 或云视频地址需允许跨域（CORS）与 Range 请求。</div>
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'video' && modelVideoSource === 'upload'" label="课件上传" prop="coursepath">
				<myUploadFile v-model="model.coursepath" filetype=".mp4" class="w480" />
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'video' && modelVideoSource === 'link'" label="视频外链" prop="coursepath">
				<el-input v-model="model.coursepath" placeholder="https://.../video.m3u8 或 https://.../video.mp4" class="w480" />
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'pdf'" label="课件上传" prop="coursepath">
				<myUploadFile v-model="model.coursepath" filetype=".pdf" class="w480" />
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'yaml'" label="脚本课程" prop="coursepath">
				<div class="yamlPicker">
					<el-select
						v-if="!addYamlManual"
						v-model="model.coursepath"
						filterable
						remote
						clearable
						:remote-method="searchScripts"
						:loading="scriptLoading"
						placeholder="输入标题搜索「已发布」的脚本课程"
						style="width:100%"
						@visible-change="onScriptDropdown"
					>
						<el-option
							v-for="item in scriptOptions"
							:key="item.id"
							:value="String(item.id)"
							:label="scriptLabel(item)"
						/>
						<template #empty>
							<span style="padding:0 12px;color:var(--el-text-color-secondary);font-size:12px">没有已发布的脚本匹配</span>
						</template>
					</el-select>
					<el-input v-else v-model="model.coursepath" placeholder="直接填写脚本课程库中的 sclid" class="w480" />
					<el-button link type="primary" @click="addYamlManual = !addYamlManual">
						{{ addYamlManual ? '改为搜索选择' : '手填 sclid' }}
					</el-button>
					<div class="yamlHint">仅可选择脚本课程库中「已发布」的脚本；下拉最多列出 20 条，请用标题搜索。</div>
				</div>
			</el-form-item>
			<el-form-item v-if="model.coursemodule === 'md'" label="课件内容" prop="coursedescribe">
				<MDEditor v-model:content="model.coursedescribe" />
			</el-form-item>
			<el-form-item v-else-if="model.coursemodule !== 'yaml'" label="课件内容" prop="coursedescribe">
				<myEditor v-model:content="model.coursedescribe" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showCoursePage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyCoursePage" title="修改课件" width="960px" top="5vh" destroy-on-close>
		<el-form ref="modifyPageFrom" :model="modelModify" :rules="modifyFormRules" label-width="100px">
			<el-form-item label="课件类型" prop="coursemodule">
				<el-radio-group v-model="modelModify.coursemodule" @change="onModuleChange('modify')">
					<el-radio-button value="dir">文件夹</el-radio-button>
					<el-radio-button value="html">文本课程</el-radio-button>
					<el-radio-button value="video">视频课程</el-radio-button>
					<el-radio-button value="pdf">PDF课程</el-radio-button>
					<el-radio-button value="md">MarkDown</el-radio-button>
					<el-radio-button v-if="yamlEnabled || modelModify.coursemodule === 'yaml'" value="yaml">脚本课程</el-radio-button>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="课件名称" prop="coursetitle">
				<el-input v-model="modelModify.coursetitle" placeholder="请输入课件名称" />
			</el-form-item>
			<el-form-item label="缩略图" prop="coursethumb">
				<myThumb v-model:src="modelModify.coursethumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'video'" label="课件来源">
				<el-radio-group v-model="modifyVideoSource" @change="switchVideoSource('modify')">
					<el-radio-button value="upload">上传文件</el-radio-button>
					<el-radio-button value="link">填写外链</el-radio-button>
				</el-radio-group>
				<div class="sourceHint">外链支持 mp4 / m3u8；OSS 或云视频地址需允许跨域（CORS）与 Range 请求。</div>
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'video' && modifyVideoSource === 'upload'" label="课件上传" prop="coursepath">
				<myUploadFile v-model="modelModify.coursepath" filetype=".mp4" class="w480" />
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'video' && modifyVideoSource === 'link'" label="视频外链" prop="coursepath">
				<el-input v-model="modelModify.coursepath" placeholder="https://.../video.m3u8 或 https://.../video.mp4" class="w480" />
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'pdf'" label="课件上传" prop="coursepath">
				<myUploadFile v-model="modelModify.coursepath" filetype=".pdf" class="w480" />
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'yaml'" label="脚本课程" prop="coursepath">
				<div class="yamlPicker">
					<el-select
						v-if="!modifyYamlManual"
						v-model="modelModify.coursepath"
						filterable
						remote
						clearable
						:remote-method="searchScripts"
						:loading="scriptLoading"
						placeholder="输入标题搜索「已发布」的脚本课程"
						style="width:100%"
						@visible-change="onScriptDropdown"
					>
						<el-option
							v-for="item in scriptOptions"
							:key="item.id"
							:value="String(item.id)"
							:label="scriptLabel(item)"
						/>
						<template #empty>
							<span style="padding:0 12px;color:var(--el-text-color-secondary);font-size:12px">没有已发布的脚本匹配</span>
						</template>
					</el-select>
					<el-input v-else v-model="modelModify.coursepath" placeholder="直接填写脚本课程库中的 sclid" class="w480" />
					<el-button link type="primary" @click="modifyYamlManual = !modifyYamlManual">
						{{ modifyYamlManual ? '改为搜索选择' : '手填 sclid' }}
					</el-button>
					<div class="yamlHint">仅可选择脚本课程库中「已发布」的脚本；下拉最多列出 20 条，请用标题搜索。</div>
				</div>
			</el-form-item>
			<el-form-item v-if="modelModify.coursemodule === 'md'" label="课件内容" prop="coursedescribe">
				<MDEditor v-model:content="modelModify.coursedescribe" />
			</el-form-item>
			<el-form-item v-else-if="modelModify.coursemodule !== 'yaml'" label="课件内容" prop="coursedescribe">
				<myEditor v-model:content="modelModify.coursedescribe" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyCoursePage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<script>
import courseApi from '@/framework/api/admin/course.js';
import scriptCourseApi from '@/framework/api/admin/scriptcourse.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import myUploadFile from '@/views/components/desktop/UploadFile.vue';
import myEditor from '@/views/components/master/Editor.vue';
import MDEditor from "@/views/components/master/MDEditor.vue";
import courseTree from '@/views/components/master/CourseTree.vue';
import { withConfirm, withLayer } from "@/framework/utils/decorators.js";
import baseMixin from "@/framework/mixins/baseMixin.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'course/Course',
	tableColumnDefs: [
		{ key: 'col1', label: '排序' },
		{ key: 'courseid', label: 'ID' },
		{ key: 'col3', label: '缩略图' },
		{ key: 'coursetitle', label: '课程名称' },
		{ key: 'col5', label: '课件类型' },
		{ key: 'courseinputtime', label: '发布时间' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting, myThumb, myUploadFile, myEditor, MDEditor, courseTree },
	data() {
		return {
			csid: 0,
			uplevelid: 0,
			dirid: 0,
			dataSource: [],
			treeData: [],
			moveData: [],
			targetData: {},
			selectedKeys: [],
			page: { current: 1, limit: 10, total: 0 },
			search: {},
			model: {},
			modelModify: {},
			showMoveDirPage: false,
			showCoursePage: false,
			showStructPage: false,
			showModifyCoursePage: false,
			moveProps: { value: 'courseid', label: 'coursetitle', children: 'children' },
			// 脚本课程（yaml）：功能开关 + 远程分页搜索候选 + 手填兜底
			yamlEnabled: false,
			scriptOptions: [],
			scriptLoading: false,
			scriptTimer: null,
			addYamlManual: false,
			modifyYamlManual: false,
			// 视频课件来源：upload 走附件上传，link 直接填 mp4 / m3u8 外链
			modelVideoSource: 'upload',
			modifyVideoSource: 'upload',
			rules: {
				coursemodule: [{ required: true, message: '请选择课件类型', trigger: 'change' }],
				coursetitle: [{ required: true, message: '请输入课件名称', trigger: 'blur' }],
			},
		};
	},
	computed: {
		// 课件类型选到 yaml 时，脚本标识必须必填，且只能是 sclid
		addFormRules: function () {
			return this.buildRules(this.model);
		},
		modifyFormRules: function () {
			return this.buildRules(this.modelModify);
		},
	},
	async mounted() {
		this.csid = this.$route.params.csid;
		this.dirid = this.$route.params.dirid || 0;
		await Promise.all([this.getFeatures(), this.getData()]);
	},
	watch: {
		dirid: async function (value) {
			if (value > 0) {
				const data = await courseApi.getCourse(value);
				this.uplevelid = data?.coursedirid ?? 0;
			}
			await this.getData();
		}
	},
	methods: {
		// scriptcourse 插件是否启用：决定「脚本课程」这个课件类型是否下发
		getFeatures: async function () {
			try {
				const data = await courseApi.getFeatures();
				this.yamlEnabled = !!data?.scriptcourse;
			} catch (e) {
				this.yamlEnabled = false;
			}
		},
		buildRules: function (model) {
			const rules = {
				coursemodule: [{ required: true, message: '请选择课件类型', trigger: 'change' }],
				coursetitle: [{ required: true, message: '请输入课件名称', trigger: 'blur' }],
			};
			if (model && model.coursemodule === 'yaml') {
				rules.coursepath = [
					{ required: true, message: '请选择脚本课程', trigger: 'change' },
					{ pattern: /^[1-9][0-9]{0,9}$/, message: '脚本标识必须是有效的 sclid', trigger: 'change' },
				];
			}
			return rules;
		},
		// 切换课件类型：离开 yaml 时清掉残留的 sclid，避免被当成 video/pdf 的地址提交
		onModuleChange: function (scope) {
			const model = scope === 'add' ? this.model : this.modelModify;
			if (!model) return;
			// 切到 video 时按现有地址回填来源：http(s) 视为外链，其余按已上传文件处理
			if (model.coursemodule === 'video') {
				const source = /^https?:\/\//i.test(String(model.coursepath || '')) ? 'link' : 'upload';
				if (scope === 'add') this.modelVideoSource = source;
				else this.modifyVideoSource = source;
			}
			if (model.coursemodule === 'yaml') {
				if (scope === 'add') this.addYamlManual = false;
				else this.modifyYamlManual = false;
				// 从 video/pdf 切过来时旧值是文件地址，不能当 sclid 用
				if (model.coursepath && !/^[1-9][0-9]{0,9}$/.test(String(model.coursepath))) {
					model.coursepath = '';
				}
				this.ensureScriptLabel(model.coursepath);
				if (!this.scriptOptions.length) this.loadScripts('');
			} else if (model.coursepath && /^[1-9][0-9]{0,9}$/.test(String(model.coursepath))) {
				model.coursepath = '';
			}
		},
		// 上传与填外链互斥：换来源时清空旧值，避免把文件地址当外链或反之
		switchVideoSource: function (scope) {
			const model = scope === 'add' ? this.model : this.modelModify;
			if (model) model.coursepath = '';
		},
		onScriptDropdown: function (visible) {
			if (visible && !this.scriptOptions.length) this.loadScripts('');
		},
		searchScripts: function (keyword) {
			clearTimeout(this.scriptTimer);
			this.scriptTimer = setTimeout(() => this.loadScripts(keyword), 250);
		},
		// 远程分页：limit 固定 20，脚本数量再多也不会拖慢下拉
		loadScripts: async function (keyword) {
			this.scriptLoading = true;
			try {
				const data = await scriptCourseApi.getList({ status: 1, keyword: keyword || '', page: 1, limit: 20 });
				const items = (data?.items || []).map(item => ({
					id: item.id,
					title: item.title,
					version: item.version,
					stepCount: item.stepCount
				}));
				// 当前已选中的脚本即使不在本次结果里也要保留，否则下拉会显示成空值
				const selected = [this.model?.coursepath, this.modelModify?.coursepath].map(v => String(v ?? ''));
				const keep = this.scriptOptions.filter(
					item => selected.includes(String(item.id)) && !items.some(row => row.id === item.id)
				);
				this.scriptOptions = [...keep, ...items];
			} catch (e) {
				this.scriptOptions = [];
			} finally {
				this.scriptLoading = false;
			}
		},
		// 打开修改弹窗时，把已保存的 sclid 解析成可读标题
		ensureScriptLabel: async function (sclid) {
			const value = String(sclid ?? '').trim();
			if (!/^[1-9][0-9]{0,9}$/.test(value)) return;
			if (this.scriptOptions.some(item => String(item.id) === value)) return;
			try {
				const data = await scriptCourseApi.getDetail(Number(value));
				const script = data?.script || {};
				this.scriptOptions = [{
					id: Number(value),
					title: script.title || `脚本 ${value}`,
					version: script.version || 0,
					stepCount: script.stepCount || 0
				}, ...this.scriptOptions];
			} catch (e) {
				this.scriptOptions = [{ id: Number(value), title: '脚本不存在或已删除', missing: true }, ...this.scriptOptions];
			}
		},
		scriptLabel: function (item) {
			if (item.missing) return `${item.id} · ${item.title}`;
			return `${item.id} · ${item.title} · v${item.version} · ${item.stepCount} 步`;
		},
		getData: async function () {
			await withLayer(async () => {
				const data = await courseApi.getCourseList({
					csid: this.csid,
					search: this.search,
					dirid: this.dirid ?? 0,
					limit: this.page.limit,
					page: this.page.current
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		getAllCourse: async function () {
			const data = await courseApi.getAllCourse(this.csid);
			return courseApi.buildCourseTree(data);
		},
		showStruct: async function () {
			this.treeData = await this.getAllCourse();
			this.showStructPage = true;
		},
		showAddPage: function () {
			this.model = {
				coursemodule: 'dir',
				coursecsid: this.csid,
				coursedirid: this.dirid ?? 0
			};
			this.addYamlManual = false;
			this.modelVideoSource = 'upload';
			this.showCoursePage = true;
		},
		modifyPage: function (row) {
			this.modelModify = { ...row };
			this.modifyYamlManual = false;
			this.modifyVideoSource = /^https?:\/\//i.test(String(row.coursepath || '')) ? 'link' : 'upload';
			this.showModifyCoursePage = true;
			if (row.coursemodule === 'yaml') {
				this.ensureScriptLabel(row.coursepath);
				if (!this.scriptOptions.length) this.loadScripts('');
			}
		},
		showMoveDir: async function (row) {
			this.targetData = {
				courseid: row.courseid,
				coursedirid: row.coursedirid,
			};
			const data = await this.getAllCourse();
			this.moveData = [{ courseid: 0, coursetitle: '根目录', children: data }];
			this.showMoveDirPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showCoursePage = false;
				await this.base(async () => {
					await courseApi.addCourse(this.model);
				}, '添加成功');
			});
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyCoursePage = false;
				await this.base(async () => {
					await courseApi.modifyCourse(this.modelModify);
				}, '修改成功');
			});
		},
		submitMove: function () {
			this.showMoveDirPage = false;
			this.base(async () => {
				await courseApi.modifyCourse(this.targetData);
			}, '移动成功');
		},
		modifySequence: function (row) {
			this.base(async () => {
				await courseApi.modifyCourse({ courseid: row.courseid, coursesequence: row.coursesequence });
			}, '排序已保存');
		},
		delCourse: function (id) {
			const ids = id ? [id] : this.selectedKeys;
			if (!ids || !ids.length) return;
			withConfirm('确定要删除吗？', async () => {
				await courseApi.delCourse(ids);
			}, this.getData);
		},
		courseDir: function (courseId) {
			this.dirid = courseId;
			this.$router.replace((this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach/course/course/' : '/desktop/master/course/course/') + this.csid + '/' + courseId);
		},
		upLevel: function () {
			const target = this.uplevelid ?? 0;
			this.dirid = target;
			if (target > 0) this.$router.replace((this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach/course/course/' : '/desktop/master/course/course/') + this.csid + '/' + target);
			else this.$router.replace((this.$route.path.startsWith('/desktop/teach') ? '/desktop/teach/course/course/' : '/desktop/master/course/course/') + this.csid);
		}
	}
}
</script>

<style scoped>
.yamlPicker {
	width: 100%;
	max-width: 520px;
}
.yamlPicker .w480 {
	width: 100%;
}
.yamlHint {
	margin-top: 4px;
	font-size: 12px;
	line-height: 18px;
	color: var(--el-text-color-secondary);
}
.sourceHint {
	width: 100%;
	margin-top: 4px;
	font-size: 12px;
	line-height: 18px;
	color: var(--el-text-color-secondary);
}
</style>
