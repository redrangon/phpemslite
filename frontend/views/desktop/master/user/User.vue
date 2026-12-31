<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="用户ID">
					<el-input v-model="search.userid" clearable class="w120" />
				</el-form-item>
				<el-form-item label="用户名">
					<el-input v-model="search.username" clearable class="w140" />
				</el-form-item>
				<el-form-item label="邮箱">
					<el-input v-model="search.useremail" clearable class="w180" />
				</el-form-item>
				<el-form-item label="用户组">
					<el-select v-model="search.groupid" clearable placeholder="请选择" class="w150">
						<el-option v-for="group in groups" :key="group.groupid" :value="group.groupid" :label="group.groupname" />
					</el-select>
				</el-form-item>
				<el-form-item label="起止时间">
					<el-date-picker v-model="search.range" type="daterange" range-separator="至"
						start-placeholder="开始日期" end-placeholder="结束日期" value-format="YYYY-MM-DD" />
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
				<el-button type="primary" @click="openAdd">添加用户</el-button>
				<el-button type="primary" @click="importUser">导入用户</el-button>
				<el-button type="primary" @click="downloadTemplate">下载导入模板</el-button>
			</el-space>
			<ColumnSetting :columns="colDefs" :model-value="visibleKeys" @update:model-value="setVisible"
				@reset="resetColumns" />
		</div>
		<el-table :data="dataSource" row-key="userid" stripe @selection-change="selectedKeys = $event.map(i => i.userid)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column v-if="colVisible('userid')" prop="userid" label="ID" width="70" />
			<el-table-column v-if="colVisible('username')" prop="username" label="用户名" width="160" show-overflow-tooltip />
			<el-table-column v-if="colVisible('userpassport')" prop="userpassport" label="通行证ID" width="230" show-overflow-tooltip />
			<el-table-column v-if="colVisible('useremail')" prop="useremail" label="邮箱" min-width="180" show-overflow-tooltip />
			<el-table-column v-if="colVisible('usertruename')" prop="usertruename" label="姓名" width="110" />
			<el-table-column v-if="colVisible('usercoin')" prop="usercoin" label="积分" width="90" />
			<el-table-column v-if="colVisible('groupname')" prop="groupname" label="用户组" width="140" />
			<el-table-column v-if="colVisible('userregtime')" prop="userregtime" label="注册时间" width="120" />
			<el-table-column label="操作" width="200" fixed="right">
				<template #default="{ row }">
					<el-button link type="primary" @click="goLog(row)">日志</el-button>
					<el-button link type="primary" @click="goCoin(row)">消费</el-button>
					<el-button link type="primary" @click="showModify(row)">编辑</el-button>
					<el-dropdown trigger="click" @command="cmd => handleMore(cmd, row)">
						<el-button link class="moreBtn">更多<el-icon><ArrowDown /></el-icon></el-button>
						<template #dropdown>
							<el-dropdown-menu>
								<el-dropdown-item command="password">改密</el-dropdown-item>
								<el-dropdown-item command="delete" divided>删除</el-dropdown-item>
							</el-dropdown-menu>
						</template>
					</el-dropdown>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="delUser()">删除选中用户</el-button>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="syncUser()">同步选中用户</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>

	<!-- 添加用户 -->
	<el-dialog v-model="showAddPage" title="添加用户" width="800px" top="6vh" destroy-on-close>
		<el-form ref="addPageForm" :model="model" :rules="addRules" label-width="100px">
			<el-form-item label="照片" prop="userphoto">
				<myThumb v-model:src="model.userphoto" style="width:90px;height:120px" />
			</el-form-item>
			<el-form-item label="用户名" prop="username">
				<el-input v-model="model.username" placeholder="请输入用户名" />
			</el-form-item>
			<el-form-item label="邮箱" prop="useremail">
				<el-input v-model="model.useremail" placeholder="请输入邮箱" />
			</el-form-item>
			<el-form-item label="密码" prop="userpassword">
				<el-input v-model="model.userpassword" type="password" show-password placeholder="请输入密码" />
			</el-form-item>
			<el-form-item label="用户组" prop="usergroupid">
				<el-select v-model="model.usergroupid" placeholder="请选择" class="w-full">
					<el-option v-for="group in groups" :key="group.groupid" :value="group.groupid" :label="group.groupname" />
				</el-select>
			</el-form-item>
			<el-form-item label="姓名" prop="usertruename">
				<el-input v-model="model.usertruename" placeholder="请输入姓名" />
			</el-form-item>
			<el-form-item label="性别" prop="usergender">
				<el-radio-group v-model="model.usergender">
					<el-radio value="男">男</el-radio>
					<el-radio value="女">女</el-radio>
				</el-radio-group>
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<!-- 修改用户 -->
	<el-dialog v-model="showModifyPage" title="修改用户" width="800px" top="6vh" destroy-on-close>
		<el-form ref="modifyPageForm" :model="modelModify" :rules="modifyRules" label-width="100px">
			<el-form-item label="照片" prop="userphoto">
				<myThumb v-model:src="modelModify.userphoto" style="width:90px;height:120px" />
			</el-form-item>
			<el-form-item label="用户组" prop="usergroupid">
				<el-select v-model="modelModify.usergroupid" placeholder="请选择" class="w-full">
					<el-option v-for="group in groups" :key="group.groupid" :value="group.groupid" :label="group.groupname" />
				</el-select>
			</el-form-item>
			<el-form-item label="姓名" prop="usertruename">
				<el-input v-model="modelModify.usertruename" placeholder="请输入姓名" />
			</el-form-item>
			<el-form-item label="性别" prop="usergender">
				<el-radio-group v-model="modelModify.usergender">
					<el-radio value="男">男</el-radio>
					<el-radio value="女">女</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="通行证ID" prop="userpassport">
				<el-input v-model="modelModify.userpassport" disabled />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>

	<!-- 修改密码 -->
	<el-dialog v-model="showModifyPasswordPage" title="修改密码" width="500px" top="12vh" destroy-on-close>
		<el-form ref="modifyPasswordPageForm" :model="modelModifyPassword" :rules="passwordRules" label-width="100px">
			<el-form-item label="新密码" prop="password">
				<el-input v-model="modelModifyPassword.password" type="password" show-password placeholder="请输入新密码" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPasswordPage = false">取消</el-button>
			<el-button type="primary" @click="submitModifyPassword">确认</el-button>
		</template>
	</el-dialog>
</template>
<script setup>
import userApi from '@/framework/api/admin/user.js';
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import myThumb from '@/views/components/desktop/Thumb.vue';
import ColumnSetting from '@/views/components/master/table/ColumnSetting.vue';
import { useTableColumns } from '@/framework/composables/useTableColumns.js';
import { withConfirm } from "@/framework/utils/decorators.js";
import { withLayer } from "@/framework/utils/decorator-adapter.js";

const router = useRouter();

// 列设置：通行证ID、邮箱这类长列不关，姓名/积分/注册时间默认收起，首屏留 5 个数据列
const { colDefs, visibleKeys, setVisible, resetColumns, colVisible } = useTableColumns('user/user', [
	{ key: 'userid', label: 'ID' },
	{ key: 'username', label: '用户名' },
	{ key: 'userpassport', label: '通行证ID' },
	{ key: 'useremail', label: '邮箱' },
	{ key: 'usertruename', label: '姓名', defaultHidden: true },
	{ key: 'usercoin', label: '积分', defaultHidden: true },
	{ key: 'groupname', label: '用户组' },
	{ key: 'userregtime', label: '注册时间', defaultHidden: true }
]);

const dataSource = ref([]);
const selectedKeys = ref([]);
const page = ref({ current: 1, limit: 20, total: 0 });
const search = ref({});
const showAddPage = ref(false);
const showModifyPage = ref(false);
const showModifyPasswordPage = ref(false);
const groups = ref([]);
const model = ref({});
const modelModify = ref({});
const modelModifyPassword = ref({ userId: '', password: '' });
const addPageForm = ref();
const modifyPageForm = ref();
const modifyPasswordPageForm = ref();

const addRules = {
	username: [{ required: true, message: '请输入用户名', trigger: 'blur' }],
	useremail: [
		{ required: true, message: '请输入邮箱', trigger: 'blur' },
		{ type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
	],
	userpassword: [{ required: true, message: '请输入密码', trigger: 'blur' }],
	usergroupid: [{ required: true, message: '请选择用户组', trigger: 'change' }],
	usertruename: [{ required: true, message: '请输入姓名', trigger: 'blur' }],
	usergender: [{ required: true, message: '请选择性别', trigger: 'change' }],
};

const modifyRules = {
	usergroupid: [{ required: true, message: '请选择用户组', trigger: 'change' }],
};

const passwordRules = {
	password: [{ required: true, message: '请输入新密码', trigger: 'blur' }],
};

const getData = async () => {
	await withLayer(async () => {
		const data = await userApi.getUsers({
			limit: page.value.limit,
			page: page.value.current,
			search: search.value
		});
		page.value.current = data.page;
		page.value.limit = data.limit;
		page.value.total = data.total;
		dataSource.value = data.data;
	}, null);
};

const getGroups = async (retry = true) => {
	try {
		groups.value = await userApi.getGroups({});
	} catch (e) {
		console.error('getGroups failed:', e?.message, e?.code);
		// 首次进入页面时本请求可能与 App 初始化请求并发，token 轮换期可能返回 401，稍后重试一次
		if (retry) setTimeout(() => getGroups(false), 800);
	}
};

const changeSize = () => {
	page.value.current = 1;
	getData();
};

const goLog = (row) => router.push(`/desktop/master/user/log/${row.userid}`);
const goCoin = (row) => router.push(`/desktop/master/user/coin/${row.userpassport}`);

const downloadTemplate = () => {
	window.open('public/attach/user.xlsx', '_blank');
};

const delUser = (id) => {
	let ids = selectedKeys.value;
	if (id) {
		ids = [id];
	}
	if (!ids || !ids.length) return;
	withConfirm(
		'确定要删除吗？',
		async () => {
			await userApi.deleteUsers(ids);
		},
		getData
	)
};

const openAdd = () => {
	model.value = {};
	showAddPage.value = true;
};

const submitAdd = () => {
	addPageForm.value.validate(async (valid) => {
		if (!valid) return;
		showAddPage.value = false;
		await addUser();
	});
};

const submitModify = () => {
	modifyPageForm.value.validate(async (valid) => {
		if (!valid) return;
		showModifyPage.value = false;
		await modifyUser();
	});
};

const submitModifyPassword = () => {
	modifyPasswordPageForm.value.validate(async (valid) => {
		if (!valid) return;
		showModifyPasswordPage.value = false;
		await modifyUserPassword();
	});
};

const addUser = async () => {
	await withLayer(async () => {
		await userApi.addUser(model.value);
		await getData();
	}, ['添加成功', '添加失败'])
};

const modifyUser = async () => {
	await withLayer(async () => {
		await userApi.modifyUser(modelModify.value);
		await getData();
	}, ['修改成功', '修改失败'])
};

const modifyUserPassword = async () => {
	await withLayer(async () => {
		await userApi.modifyPassword(modelModifyPassword.value.userId, modelModifyPassword.value.password);
		await getData();
	}, ['密码已修改', '修改失败'])
};

const importUser = () => {
	const input = document.createElement('input');
	input.setAttribute('type', 'file');
	input.setAttribute('accept', '.xlsx');
	input.click();
	input.onchange = async () => {
		if (!input.files || !input.files.length) return;
		await withLayer(async () => {
			const formData = new FormData();
			formData.append('file', input.files[0], input.files[0].name);
			await userApi.importUsers(formData);
			await getData();
		}, ['导入完成', '导入失败'])
	};
};

const showModify = (row) => {
	showModifyPage.value = true;
	modelModify.value = { ...row };
};

const showModifyPassword = (row) => {
	showModifyPasswordPage.value = true;
	modelModifyPassword.value = {
		userId: row.userid,
		password: ''
	};
};

/** 「更多」下拉分发：把低频操作（改密、删除）收进菜单，操作列从 250px 收到 200px */
const handleMore = (command, row) => {
	if (command === 'password') showModifyPassword(row);
	else if (command === 'delete') delUser(row.userid);
};

const syncUser = () => {
	withConfirm(
		'确定要同步吗？',
		async () => {
			await userApi.syncUser(selectedKeys.value);
		},
		getData
	)
};

onMounted(async () => {
	await getGroups();
	await getData();
});
</script>
