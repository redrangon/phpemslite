<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar" @submit.prevent>
			<div class="searchFields">
				<el-form-item label="科目关键字">
					<el-input v-model="search.keyword" placeholder="请输入科目关键字" clearable class="w200" @keyup.enter="reload" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="reload">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<el-table :data="dataSource" row-key="subjectid" class="w-full" v-loading="loading">
			<template #empty><el-empty description="暂无授权考试科目" /></template>
			<el-table-column prop="subjectid" label="ID" width="70" />
			<el-table-column prop="subject" label="科目名称" min-width="200" show-overflow-tooltip />
			<el-table-column prop="questionnumber" label="题数" width="100" />
			<el-table-column prop="papernumber" label="试卷数" width="100" />
			<el-table-column label="操作" width="120" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="openSections(row.subjectid)">章节</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-pagination
				background
				layout="total, sizes, prev, pager, next, jumper"
				:total="page.total"
				v-model:current-page="page.current"
				v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]"
				@current-change="getData"
				@size-change="getData"
			/>
		</div>
	</el-card>
</template>

<script>
import examApi from '@/framework/api/admin/exam.js';

export default {
	name: 'TeachExamSubject',
	data() {
		return {
			loading: false,
			dataSource: [],
			search: { keyword: '' },
			page: { current: 1, limit: 20, total: 0 }
		};
	},
	mounted() {
		this.getData();
	},
	methods: {
		reload() {
			this.page.current = 1;
			this.getData();
		},
		async getData() {
			this.loading = true;
			try {
				const data = await examApi.getSubjectList({
					page: this.page.current,
					limit: this.page.limit,
					search: { keyword: this.search.keyword || '' }
				});
				this.dataSource = data?.data || [];
				this.page.total = Number(data?.total || 0);
			} finally {
				this.loading = false;
			}
		},
		openSections(subjectid) {
			this.$router.push(`/desktop/teach/exam/section/${subjectid}`);
		}
	}
};
</script>