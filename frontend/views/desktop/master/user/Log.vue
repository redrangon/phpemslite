<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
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
		<el-table :data="dataSource" row-key="ulid" stripe @selection-change="selectedKeys = $event.map(i => i.ulid)">
			<el-table-column type="selection" width="55" />
			<el-table-column prop="ulid" label="ID" width="70" />
			<el-table-column prop="ultime" label="登录时间" width="200" />
			<el-table-column prop="ulip" label="登录IP" width="200" />
			<el-table-column prop="ulclient" label="登录设备" min-width="240" show-overflow-tooltip />
		</el-table>
		<div class="tablefooter">
			<span></span>
			<el-pagination v-model:current-page="page.current" v-model:page-size="page.limit" :total="page.total"
				:page-sizes="[20, 50, 100]" layout="total, sizes, prev, pager, next, jumper"
				@current-change="getData" @size-change="changeSize" />
		</div>
	</el-card>
</template>
<script>
import userApi from "@/framework/api/admin/user.js";
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			dataSource: [],
			userId: 0,
			selectedKeys: [],
			page: { limit: 20, current: 1, total: 0 },
			search: {},
		}
	},
	emits: ['setVal'],
	created() {
		this.userId = this.$route.params.userid;
		this.getData()
	},
	methods: {
		getData: function () {
			this.execute(async () => {
				const userData = await userApi.getUserLogList({
					userid: this.userId,
					limit: this.page.limit,
					page: this.page.current,
					search: this.search
				});
				this.page.current = userData.page;
				this.page.limit = userData.limit;
				this.page.total = userData.total;
				this.dataSource = userData.data;
			}, null, null);
		},
		changeSize: function () {
			this.page.current = 1
			this.getData()
		}
	}
}
</script>