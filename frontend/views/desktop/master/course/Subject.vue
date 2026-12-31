<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="关键字">
					<el-input v-model="search.keyword" clearable placeholder="课程标题" class="w180" />
				</el-form-item>
				<el-form-item v-if="!isTeach" label="分类">
					<el-tree-select v-model="search.cscatid" :data="cats" :props="treeProps" check-strictly clearable
						placeholder="选择分类" class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<el-button v-if="!isTeach" type="primary" @click="showAdd">添加课程</el-button>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="csid" stripe @selection-change="selectedKeys = $event.map(i => i.csid)">
			<el-table-column v-if="!isTeach" type="selection" width="50" fixed="left" />
			<el-table-column v-if="!isTeach && colVisible('col1')" label="排序" width="70">
				<template #default="{ row }">
					<el-input v-model="row.cssequence" size="small" @change="modifySequence(row)" />
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('csid')" prop="csid" label="ID" width="60" />
			<el-table-column v-if="colVisible('col3')" label="缩略图" width="76">
				<template #default="{ row }">
					<el-avatar :src="row.csthumb" :size="40" shape="square">
						<el-icon><Picture /></el-icon>
					</el-avatar>
				</template>
			</el-table-column>
			<el-table-column v-if="colVisible('cstitle')" prop="cstitle" label="课程名称" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('catname')" prop="catname" label="课程分类" width="130" />
			<el-table-column v-if="colVisible('cstime')" prop="cstime" label="发布时间" width="160" />
			<el-table-column v-if="colVisible('csnumber')" prop="csnumber" label="开通人数" width="90" />
			<el-table-column v-if="!isTeach" label="授课教师" width="90">
				<template #default="{ row }">{{ row.teachercount || 0 }} 人</template>
			</el-table-column>
			<el-table-column label="操作" :width="isTeach ? 120 : 270" fixed="right">
				<template #default="{ row }">
					<el-button v-if="!isTeach" link type="primary" @click="showPrice(row.csid)">价格</el-button>
					<el-button link type="primary" @click="showMember(row.csid)">人员</el-button>
					<el-button link type="primary" @click="showVideos(row.csid)">课件</el-button>
					<el-button v-if="!isTeach" link type="primary" @click="openTeachers(row)">教师授权</el-button>
					<el-dropdown v-if="!isTeach" trigger="click" @command="cmd => handleMore(cmd, row)">
						<el-button link class="moreBtn">更多<el-icon><ArrowDown /></el-icon></el-button>
						<template #dropdown>
							<el-dropdown-menu>
								<el-dropdown-item command="modify">编辑</el-dropdown-item>
								<el-dropdown-item command="delete" divided>删除</el-dropdown-item>
							</el-dropdown-menu>
						</template>
					</el-dropdown>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button v-if="!isTeach" type="danger" :disabled="selectedKeys.length < 1" @click="delSubject()">删除选中数据</el-button>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[10, 20, 50]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加课程" width="960px" top="5vh" destroy-on-close>
		<el-form ref="addPageFrom" :model="model" :rules="rules" label-width="110px">
			<el-form-item label="课程标题" prop="cstitle">
				<el-input v-model="model.cstitle" placeholder="请填写课程标题" />
			</el-form-item>
			<el-form-item label="缩略图" prop="csthumb">
				<myThumb v-model:src="model.csthumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item label="课程分类" prop="cscatid">
				<el-tree-select v-model="model.cscatid" :data="cats" :props="treeProps" check-strictly
					placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="控制进度" prop="csprogress">
				<el-radio-group v-model="model.csprogress">
					<el-radio :value="0">禁止</el-radio>
					<el-radio :value="1">允许</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="人脸对比时间" prop="csfacetime">
				<el-radio-group v-model="model.csfacetime">
					<el-radio v-for="m in faceTimes" :key="m" :value="m">{{ m === 0 ? '不验证' : m + '分钟' }}</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="课程简介" prop="csdescribe">
				<el-input v-model="model.csdescribe" type="textarea" :rows="3" placeholder="请输入课程简介" />
			</el-form-item>
			<el-form-item label="课程详情" prop="cstext">
				<myEditor v-model:content="model.cstext" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="编辑课程" width="960px" top="5vh" destroy-on-close>
		<el-form ref="modifyPageFrom" :model="modify" :rules="rules" label-width="110px">
			<el-form-item label="课程标题" prop="cstitle">
				<el-input v-model="modify.cstitle" placeholder="请填写课程标题" />
			</el-form-item>
			<el-form-item label="缩略图" prop="csthumb">
				<myThumb v-model:src="modify.csthumb" style="width:160px;height:120px" />
			</el-form-item>
			<el-form-item label="课程分类" prop="cscatid">
				<el-tree-select v-model="modify.cscatid" :data="cats" :props="treeProps" check-strictly
					placeholder="选择分类" class="w-full" />
			</el-form-item>
			<el-form-item label="控制进度" prop="csprogress">
				<el-radio-group v-model="modify.csprogress">
					<el-radio :value="0">禁止</el-radio>
					<el-radio :value="1">允许</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="人脸对比时间" prop="csfacetime">
				<el-radio-group v-model="modify.csfacetime">
					<el-radio v-for="m in faceTimes" :key="m" :value="m">{{ m === 0 ? '不验证' : m + '分钟' }}</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="课程简介" prop="csdescribe">
				<el-input v-model="modify.csdescribe" type="textarea" :rows="3" placeholder="请输入课程简介" />
			</el-form-item>
			<el-form-item label="课程详情" prop="cstext">
				<myEditor v-model:content="modify.cstext" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
	<TeacherScopeDialog v-model="teacherDialog" scope="course_subject" :target-id="teacherTarget" :title="授课教师授权" @saved="getData" />
</template>
<script>
import courseApi from '@/framework/api/admin/course.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import myEditor from '@/views/components/master/Editor.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { withConfirm, withLayer } from "@/framework/utils/decorators.js";
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';
import TeacherScopeDialog from '@/views/components/master/TeacherScopeDialog.vue';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'course/Subject',
	tableColumnDefs: [
		{ key: 'col1', label: '排序' },
		{ key: 'csid', label: 'ID' },
		{ key: 'col3', label: '缩略图' },
		{ key: 'cstitle', label: '课程名称' },
		{ key: 'catname', label: '课程分类' },
		{ key: 'cstime', label: '发布时间' },
		{ key: 'csnumber', label: '开通人数' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	components: {
		ColumnSetting, myThumb, myEditor, TeacherScopeDialog },
	data() {
		return {
			dataSource: [],
			cats: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 10, total: 0 },
			model: {},
			modify: {},
			showAddPage: false,
			showModifyPage: false,
			teacherDialog: false,
			teacherTarget: 0,
			faceTimes: [0, 10, 20, 30, 40, 50, 60],
			treeProps: { value: 'id', label: 'title', children: 'children' },
			rules: {
				cstitle: [{ required: true, message: '请填写课程标题', trigger: 'blur' }],
				cscatid: [{ required: true, message: '请选择课程分类', trigger: 'change' }],
			},
		};
	},
	computed: {
		isTeach() { return this.$route.path.startsWith('/desktop/teach'); },
	},
	async mounted() {
		if (!this.isTeach) this.cats = await courseApi.getCategroyTree();
		await this.getData();
	},
	methods: {
		openTeachers(row) {
			this.teacherTarget = Number(row.csid || 0);
			this.teacherDialog = true;
		},
		getData: async function () {
			await withLayer(async () => {
				const data = await courseApi.getSubjectList({
					search: this.search,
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
		/** 「更多」下拉分发：编辑、删除收进菜单，操作列从 250px 收到 200px */
		handleMore: function (command, row) {
			if (command === 'modify') this.showModify(row);
			else if (command === 'delete') this.delSubject(row.csid);
		},
		showAdd: function () {
			this.model = { csprogress: 0, csfacetime: 0 };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await courseApi.addSubject(this.model);
				}, '添加成功');
			});
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await courseApi.modifySubject(this.modify);
				}, '修改成功');
			});
		},
		modifySequence: function (row) {
			this.base(async () => {
				await courseApi.modifySubject({ csid: row.csid, cssequence: row.cssequence });
			}, '排序已保存');
		},
		delSubject: function (id) {
			const ids = id ? [id] : this.selectedKeys;
			if (!ids || !ids.length) return;
			withConfirm('确定要删除吗？', async () => {
				await courseApi.delSubject(ids);
			}, this.getData);
		},
		showVideos: function (id) {
			this.$router.push((this.isTeach ? '/desktop/teach/course/course/' : '/desktop/master/course/course/') + id);
		},
		showPrice: function (id) {
			this.$router.push('/desktop/master/course/price/' + id);
		},
		showMember: function (id) {
			this.$router.push((this.isTeach ? '/desktop/teach/course/member/' : '/desktop/master/course/member/') + id);
		},
		showModify: function (course) {
			this.modify = { ...course };
			this.showModifyPage = true;
		}
	}
}
</script>