<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="消费记录" name="1">
					<el-table :data="expenses" border stripe class="w-full">
						<el-table-column prop="ueid" label="流水号" width="100"></el-table-column>
						<el-table-column prop="uedescribe" label="消费记录" min-width="260" show-overflow-tooltip></el-table-column>
						<el-table-column prop="ueamount" label="消费积分" width="120" align="center"></el-table-column>
						<el-table-column prop="uetime" label="消费时间" width="180"></el-table-column>
						<template #empty>
							<el-empty description="暂无消费记录"></el-empty>
						</template>
					</el-table>
					<div class="pagerBox" v-if="page.total > page.limit">
						<el-pagination
							background
							layout="total, prev, pager, next, sizes, jumper"
							:total="page.total"
							:current-page="page.current"
							:page-size="page.limit"
							:page-sizes="[10, 20, 50, 100]"
							@current-change="pageChange"
							@size-change="sizeChange"
						></el-pagination>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>
	</div>
</template>
<script>
import userApi from '@/framework/api/user.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	data() {
		return {
			expenses: [],
			tabCurrent: '1',
			page: { current: 1, total: 0, limit: 10 }
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await userApi.getMyExpense({
					page: this.page.current,
					limit: this.page.limit
				});
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
				this.expenses = data.data;
			}, null, null);
		},
		pageChange: function (current) {
			this.page.current = current;
			this.getData();
		},
		sizeChange: function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			this.getData();
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.pagerBox {
	display: flex;
	justify-content: flex-end;
	padding: 16px 0 4px;
}
</style>