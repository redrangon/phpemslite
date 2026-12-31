<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="用户ID">
					<el-input v-model="search.user" clearable class="w130" />
				</el-form-item>
				<el-form-item label="用户名">
					<el-input v-model="search.username" clearable class="w150" />
				</el-form-item>
				<el-form-item label="姓名">
					<el-input v-model="search.usertruename" clearable class="w140" />
				</el-form-item>
				<el-form-item label="通行证ID">
					<el-input v-model="search.userpassport" clearable class="w180" />
				</el-form-item>
				<el-form-item label="审核状态">
					<el-select v-model="search.userstatus" placeholder="请选择" class="w130">
						<el-option :value="0" label="全部" />
						<el-option :value="1" label="待审核" />
						<el-option :value="2" label="拒绝审核" />
						<el-option :value="3" label="通过审核" />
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
			<span class="tableTitle">实名认证</span>
		</div>
		<el-table :data="dataSource" row-key="userid" stripe @selection-change="selectedKeys = $event.map(i => i.userid)">
			<el-table-column type="selection" width="55" fixed="left" />
			<el-table-column prop="userid" label="ID" width="70" />
			<el-table-column prop="username" label="用户名" width="200" show-overflow-tooltip />
			<el-table-column prop="usertruename" label="姓名" width="200" show-overflow-tooltip />
			<el-table-column prop="userpassport" label="通行证ID" min-width="220" show-overflow-tooltip />
			<el-table-column label="状态" width="110">
				<template #default="{ row }">
					<el-tag v-if="row.userstatus === 1" type="warning">待审核</el-tag>
					<el-tag v-else-if="row.userstatus === 2" type="danger">拒绝审核</el-tag>
					<el-tag v-else-if="row.userstatus === 3" type="success">通过审核</el-tag>
					<el-tag v-else type="info">未申请</el-tag>
				</template>
			</el-table-column>
			<el-table-column label="操作" width="120" fixed="right">
				<template #default="{ row }">
					<el-button v-if="row.userstatus > 1" link type="danger" size="small" @click="setVerify(row.userid, 0)">撤销</el-button>
					<template v-else-if="row.userstatus === 1">
						<el-button link type="primary" size="small" @click="setVerify(row.userid, 3)">通过</el-button>
						<el-button link type="danger" size="small" @click="setVerify(row.userid, 2)">拒绝</el-button>
					</template>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-space>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="setVerify(null, 3)">通过审核</el-button>
				<el-button type="primary" :disabled="selectedKeys.length < 1" @click="setVerify(null, 2)">拒绝审核</el-button>
			</el-space>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>
</template>
<script>
import userApi from '@/framework/api/admin/user.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			selectedKeys: [],
			page: { current: 1, limit: 20, total: 0 },
			search: {}
		}
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await userApi.getUsers({
					limit: this.page.limit,
					page: this.page.current,
					search: this.search
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.dataSource = data.data;
			}, null, null)
		},
		changeSize: function () {
			this.page.current = 1;
			this.getData();
		},
		setVerify: function (id, status) {
			this.confirmOperate('确定要进行操作吗？', async () => {
				let ids = this.selectedKeys;
				if (id) {
					ids = [id];
				}
				await userApi.setUserVerifyStatus(ids, status);
			}, this.getData);
		},
	}
}
</script>
<style scoped>
.tableTitle {
	font-weight: 600;
	color: var(--el-text-color-primary);
}
</style>