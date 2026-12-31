<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="姓名">
					<el-input v-model="search.mname" clearable class="w180" placeholder="请输入姓名" @keyup.enter="getData" />
				</el-form-item>
				<el-form-item label="通行证ID">
					<el-input v-model="search.mpassport" clearable class="w180" placeholder="请输入通行证ID" @keyup.enter="getData" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="getData">搜索</el-button>
			</div>
		</el-form>
	</el-card>
	<el-card shadow="never" class="pagecontent">
		<div class="tableToolbar">
			<span class="tableTitle">档案管理</span>
			<el-space>
				<el-button type="primary" @click="showImportPage = true">批量导入</el-button>
				<el-button type="primary" @click="openAdd">添加档案</el-button>
				<el-link href="public/attach/member.xlsx" target="_blank" type="primary" :underline="false">
					<el-button type="primary">模板下载</el-button>
				</el-link>
			</el-space>
			<ColumnSetting :columns="columnDefs" :model-value="visibleCols"
				@update:model-value="setVisible" @reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="mid" stripe @selection-change="selectedKeys = $event.map(i => i.mid)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column v-if="colVisible('mid')" prop="mid" label="ID" width="60" />
			<el-table-column v-if="colVisible('mname')" prop="mname" label="姓名" width="150" />
			<el-table-column v-if="colVisible('mpassport')" prop="mpassport" label="通行证号" width="240" show-overflow-tooltip />
			<el-table-column v-if="colVisible('msex')" prop="msex" label="性别" width="70" />
			<el-table-column v-if="colVisible('medu')" prop="medu" label="学历" width="150" />
			<el-table-column v-if="colVisible('munit')" prop="munit" label="单位" min-width="180" show-overflow-tooltip />
			<el-table-column label="操作" width="160" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" size="small" @click="showPageData(row)">查看</el-button>
					<el-button link type="primary" size="small" @click="showModify(row)">编辑</el-button>
					<el-button link type="danger" size="small" @click="delMember(row.mid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button :disabled="selectedKeys.length < 1" type="danger" @click="delMember()">删除选中档案</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<!-- 添加 / 编辑档案 -->
	<el-dialog v-model="showFormPage" :title="formMode === 'add' ? '添加档案' : '编辑档案'" width="960px" top="5vh" destroy-on-close>
		<el-form ref="memberForm" :model="model" :rules="rules" label-width="140px">
			<el-row :gutter="20">
				<el-col :xs="24" :md="12">
					<el-form-item label="照片" prop="mphoto">
						<myThumb v-model:src="model.mphoto" scope="private" style="width:90px;height:120px" />
					</el-form-item>
					<el-form-item label="姓名" prop="mname">
						<el-input v-model="model.mname" placeholder="请输入姓名" />
					</el-form-item>
					<el-form-item label="出生日期" prop="mbirthday">
						<el-date-picker v-model="model.mbirthday" type="date" value-format="YYYY-MM-DD" placeholder="选择出生日期" class="w-full" />
					</el-form-item>
					<el-form-item label="性别" prop="msex">
						<el-radio-group v-model="model.msex">
							<el-radio value="男">男</el-radio>
							<el-radio value="女">女</el-radio>
						</el-radio-group>
					</el-form-item>
					<el-form-item label="通行证ID" prop="mpassport">
						<el-input v-model="model.mpassport" placeholder="请输入通行证ID" />
					</el-form-item>
					<el-form-item label="电话" prop="mphone">
						<el-input v-model="model.mphone" placeholder="请输入电话" />
					</el-form-item>
					<el-form-item label="地址" prop="maddress">
						<el-input v-model="model.maddress" placeholder="请输入地址" />
					</el-form-item>
					<el-form-item label="文化程度" prop="medu">
						<el-select v-model="model.medu" placeholder="请选择文化程度" class="w-full">
							<el-option label="初中" value="初中" />
							<el-option label="高中" value="高中" />
							<el-option label="大专" value="大专" />
							<el-option label="本科" value="本科" />
							<el-option label="研究生" value="研究生" />
						</el-select>
					</el-form-item>
				</el-col>
				<el-col :xs="24" :md="12">
					<el-form-item label="单位全称" prop="munit">
						<el-input v-model="model.munit" placeholder="请输入单位全称" />
					</el-form-item>
					<el-form-item label="公司名称" prop="mcompany">
						<el-input v-model="model.mcompany" placeholder="请输入公司名称" />
					</el-form-item>
					<el-form-item label="部门名称" prop="mteam">
						<el-input v-model="model.mteam" placeholder="请输入部门名称" />
					</el-form-item>
					<el-form-item label="职务" prop="mjob">
						<el-input v-model="model.mjob" placeholder="请输入职务" />
					</el-form-item>
					<el-form-item label="职称" prop="mjobtitle">
						<el-input v-model="model.mjobtitle" placeholder="请输入职称或技能等级" />
					</el-form-item>
					<el-form-item label="政治面貌" prop="mpolitic">
						<el-select v-model="model.mpolitic" placeholder="请选择政治面貌" class="w-full">
							<el-option label="团员" value="团员" />
							<el-option label="党员" value="党员" />
							<el-option label="无党派人士" value="无党派人士" />
						</el-select>
					</el-form-item>
					<el-form-item label="身份证照片" prop="mpassportimg">
						<myThumb v-model:src="model.mpassportimg" scope="private" style="width:160px;height:120px" />
					</el-form-item>
					<el-form-item label="参加工作年份" prop="mjobtime">
						<el-date-picker v-model="model.mjobtime" type="year" value-format="YYYY" placeholder="选择年份" class="w-full" />
					</el-form-item>
				</el-col>
			</el-row>
			<el-form-item label="工作经历" prop="mresume">
				<myEditor v-model:content="model.mresume" />
			</el-form-item>
			<el-form-item label="其他有关情况陈述" prop="mtext">
				<myEditor v-model:content="model.mtext" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showFormPage = false">关闭</el-button>
			<el-button type="primary" @click="submitForm">提交</el-button>
		</template>
	</el-dialog>

	<!-- 档案详情 -->
	<el-dialog v-model="showPage" title="档案详情" width="900px" top="6vh" destroy-on-close>
		<div class="detailWrap">
			<table class="table">
				<thead>
					<tr><td colspan="7">学员登记表</td></tr>
				</thead>
				<tbody>
					<tr>
						<th>职称</th>
						<td colspan="3">{{ show.mjobtitle }}</td>
						<th>职务</th>
						<td>{{ show.mjob }}</td>
						<td rowspan="4"><img :src="show.mphoto" width="90"></td>
					</tr>
					<tr>
						<th>姓名</th>
						<td>{{ show.mname }}</td>
						<th>性别</th>
						<td>{{ show.msex }}</td>
						<th>通行证ID</th>
						<td>{{ show.mpassport }}</td>
					</tr>
					<tr>
						<th>出生年月</th>
						<td>{{ show.mbirthday }}</td>
						<th>参加工作年份</th>
						<td>{{ show.mjobtime }}</td>
						<th>文化程度</th>
						<td>{{ show.medu }}</td>
					</tr>
					<tr>
						<th>政治面貌</th>
						<td>{{ show.mpolitic }}</td>
						<th>部门名称</th>
						<td>{{ show.mteam }}</td>
						<th>参加工作年份</th>
						<td>{{ show.mjobtime }}年</td>
					</tr>
					<tr>
						<th>手机号</th>
						<td colspan="2">{{ show.mphone }}</td>
						<th>地址</th>
						<td colspan="3">{{ show.maddress }}</td>
					</tr>
					<tr>
						<th colspan="3">单位名称</th>
						<td colspan="4">{{ show.munit }}</td>
					</tr>
				</tbody>
			</table>
			<el-tabs v-model="searchType" style="margin-top:12px">
				<el-tab-pane label="个人经历" name="files">
					<table class="table">
						<tbody>
							<tr><th colspan="7">证件信息</th></tr>
							<tr>
								<td colspan="7">
									<img :src="show.mpassportimga" style="margin:5px;max-width:96%">
								</td>
							</tr>
							<tr><th colspan="7">工作经历</th></tr>
							<tr><td class="text-left" colspan="7" v-html="show.mworktext"></td></tr>
							<tr><th colspan="7">其他有关情况陈述</th></tr>
							<tr><td class="text-left" colspan="7" v-html="show.mtext"></td></tr>
						</tbody>
					</table>
				</el-tab-pane>
			</el-tabs>
		</div>
		<template #footer>
			<el-button @click="showPage = false">关闭</el-button>
		</template>
	</el-dialog>

	<!-- 批量导入 -->
	<el-dialog v-model="showImportPage" title="批量导入" width="700px" top="8vh" destroy-on-close>
		<el-form ref="importPageForm" :model="file" :rules="importRules" label-width="100px">
			<el-form-item label="档案信息" prop="member">
				<myUploadFile v-model="file.member" filetype=".xlsx" placeholder="上传档案信息表" />
			</el-form-item>
			<el-form-item label="档案附件" prop="zip">
				<myUploadFile v-model="file.zip" filetype=".zip" placeholder="上传档案附件压缩包" />
			</el-form-item>
		</el-form>
		<el-alert type="info" :closable="false" title="上传说明">
			<p>档案信息表为 .xlsx 格式；档案附件支持 .zip 压缩包格式；<el-link type="primary" href="public/attach/member.xlsx" target="_blank" :underline="false">下载导入模板</el-link></p>
			<p>档案附件文件名称格式为通行证ID+类型代码：如：620123199107010011zp；</p>
			<p>类型代码说明：</p>
			<p>身份证：仅通行证ID即可，无类型代码；头像：通行证ID+zp；</p>
		</el-alert>
		<template #footer>
			<el-button @click="showImportPage = false">关闭</el-button>
			<el-button type="primary" @click="submitImport">提交</el-button>
		</template>
	</el-dialog>
</template>
<script>
import memberApi from '@/framework/api/admin/member.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
import myThumb from '@/views/components/desktop/Thumb.vue';
import myUploadFile from '@/views/components/desktop/UploadFile.vue';
import myEditor from '@/views/components/master/Editor.vue';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import tableColumnsMixin from '@/framework/mixins/tableColumnsMixin.js';

export default {
	// 列设置：默认显示前 7 个数据列，其余在"列设置"里按需打开
	tableColumnScope: 'member/Member',
	tableColumnDefs: [
		{ key: 'mid', label: 'ID' },
		{ key: 'mname', label: '姓名' },
		{ key: 'mpassport', label: '通行证号' },
		{ key: 'msex', label: '性别' },
		{ key: 'medu', label: '学历' },
		{ key: 'munit', label: '单位' }
	],
	mixins: [baseMixin, tableColumnsMixin],
	data() {
		return {
			dataSource: [],
			search: {},
			selectedKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			model: {},
			file: {},
			show: {},
			searchType: 'files',
			formMode: 'add',
			showFormPage: false,
			showImportPage: false,
			showPage: false,
			rules: {
				mphoto: [{ required: true, message: '请上传照片', trigger: 'change' }],
				mname: [{ required: true, message: '请输入姓名', trigger: 'blur' }],
				mbirthday: [{ required: true, message: '请选择出生日期', trigger: 'change' }],
				msex: [{ required: true, message: '请选择性别', trigger: 'change' }],
				mpassport: [{ required: true, message: '请输入通行证ID', trigger: 'blur' }],
				mphone: [{ required: true, message: '请输入电话', trigger: 'blur' }],
				maddress: [{ required: true, message: '请输入地址', trigger: 'blur' }],
				medu: [{ required: true, message: '请选择文化程度', trigger: 'change' }],
				munit: [{ required: true, message: '请输入单位全称', trigger: 'blur' }],
				mcompany: [{ required: true, message: '请输入公司名称', trigger: 'blur' }],
				mteam: [{ required: true, message: '请输入部门名称', trigger: 'blur' }],
				mjob: [{ required: true, message: '请输入职务', trigger: 'blur' }],
				mjobtitle: [{ required: true, message: '请输入职称', trigger: 'blur' }],
				mpolitic: [{ required: true, message: '请选择政治面貌', trigger: 'change' }],
				mpassportimg: [{ required: true, message: '请上传身份证照片', trigger: 'change' }],
				mjobtime: [{ required: true, message: '请选择参加工作年份', trigger: 'change' }],
			},
			importRules: {
				member: [{ required: true, message: '请上传档案信息表', trigger: 'change' }],
			},
		}
	},
	components: {
		ColumnSetting,
		myThumb,
		myUploadFile,
		myEditor
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await memberApi.getMemberList({
					search: this.search,
					page: this.page.current,
					limit: this.page.limit
				});
				this.page = {
					current: data.page,
					limit: data.limit,
					total: data.total
				};
				this.dataSource = data.data;
			}, null, null);
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		delMember: function (id) {
			this.confirmDelete(async () => {
				await memberApi.delMember(id ? [id] : this.selectedKeys);
			}, this.getData);
		},
		openAdd() {
			this.formMode = 'add';
			this.model = {};
			this.showFormPage = true;
		},
		showModify: function (row) {
			this.formMode = 'modify';
			this.model = { ...row };
			this.showFormPage = true;
		},
		submitForm() {
			this.$refs.memberForm.validate(async (valid) => {
				if (!valid) return;
				if (this.formMode === 'add') {
					await this.addMember();
				} else {
					await this.modifyMember();
				}
			});
		},
		addMember: async function () {
			await this.base(async () => {
				await memberApi.addMember(this.model)
				this.showFormPage = false;
			}, '添加成功');
		},
		modifyMember: async function () {
			await this.base(async () => {
				await memberApi.modifyMember(this.model)
				this.showFormPage = false;
			}, '修改成功');
		},
		showPageData: function (row) {
			this.show = { ...row };
			this.searchType = 'files';
			this.showPage = true
		},
		submitImport() {
			this.$refs.importPageForm.validate(async (valid) => {
				if (!valid) return;
				await this.importMember();
			});
		},
		importMember: async function () {
			await this.base(async () => {
				await memberApi.importMember({
					file: this.file
				})
				this.showImportPage = false;
			}, '导入成功');
		}
	}
}
</script>
<style scoped>
.tableTitle {
	font-weight: 600;
	color: var(--el-text-color-primary);
}
.detailWrap {
	max-height: 70vh;
	overflow: auto;
}
.table {
	border-collapse: collapse;
	border: 1px solid var(--el-border-color);
	width: 100%;
	text-align: center;
}
.table thead {
	background-color: var(--el-fill-color-light);
	font-weight: bold;
}
.table th {
	border: 1px solid var(--el-border-color-lighter);
	padding: 10px;
	width: 80px;
}
.table td {
	padding: 10px;
	border: 1px solid var(--el-border-color-lighter);
	min-width: 80px;
}
.table .text-left {
	text-align: left;
}
:deep(.el-alert__title) {
	margin-bottom: 6px;
}
:deep(.el-alert p) {
	margin: 2px 0;
	line-height: 22px;
}
</style>

