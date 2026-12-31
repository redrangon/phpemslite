<template>
	<el-card shadow="never" class="pagecontent">
		<el-form :inline="true" class="searchbar">
			<div class="searchFields">
				<el-form-item label="知识点关键字">
					<el-input v-model="search.knows" placeholder="请输入知识点关键字" clearable class="w200" />
				</el-form-item>
			</div>
			<div class="searchActions">
				<el-button type="primary" @click="searchData">搜索</el-button>
			</div>
		</el-form>
	</el-card>

	<el-card shadow="never" class="pagecontent">
		<div class="quoteBlock" v-if="section.section">
			{{ section.section }}
		</div>
		<div class="tableToolbar">
			<el-button type="primary" @click="showAdd">添加知识点</el-button>
		</div>
		<el-table :data="dataSource" row-key="pointid" class="w-full" @selection-change="onSelect">
			<el-table-column type="selection" width="48" fixed="left" />
			<el-table-column label="排序" width="90">
				<template #default="{ row }">
					<el-input v-model="row.pointsequence" size="small" placeholder="排序"
						@change="litePoint(row.pointid, row.pointsequence)" />
				</template>
			</el-table-column>
			<el-table-column prop="pointid" label="ID" width="70" />
			<el-table-column prop="point" label="知识点名称" min-width="200" show-overflow-tooltip />
			<el-table-column label="操作" width="220" fixed="right">
				<template #default="{ row }">
					<el-button type="primary" link @click="refreshPoint(row.pointid)">更新缓存</el-button>
					<el-button type="primary" link @click="showModify(row)">编辑</el-button>
					<el-button type="danger" link @click="delPoint(row.pointid)">删除</el-button>
				</template>
			</el-table-column>
		</el-table>
		<div class="tablefooter">
			<el-button type="primary" @click="refreshPoint()" :disabled="selectedKeys.length < 1">更新缓存</el-button>
			<el-button type="primary" @click="delPoint()" :disabled="selectedKeys.length < 1">删除选中数据</el-button>
			<el-pagination background layout="total, sizes, prev, pager, next, jumper" :total="page.total"
				v-model:current-page="page.current" v-model:page-size="page.limit"
				:page-sizes="[20, 50, 100]" @current-change="getData" @size-change="getData" />
		</div>
	</el-card>

	<el-dialog v-model="showAddPage" title="添加知识点" width="500px">
		<el-form :model="model" :rules="rules" label-width="110px" ref="addPageFrom">
			<el-form-item label="知识点名称" prop="point">
				<el-input v-model="model.point" placeholder="请输入知识点名称" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showAddPage = false">取消</el-button>
			<el-button type="primary" @click="submitAdd">确认</el-button>
		</template>
	</el-dialog>

	<el-dialog v-model="showModifyPage" title="修改知识点" width="500px">
		<el-form :model="modelModify" :rules="rules" label-width="110px" ref="modifyPageFrom">
			<el-form-item label="知识点名称" prop="point">
				<el-input v-model="modelModify.point" placeholder="请输入知识点名称" />
			</el-form-item>
		</el-form>
		<template #footer>
			<el-button @click="showModifyPage = false">取消</el-button>
			<el-button type="primary" @click="submitModify">确认</el-button>
		</template>
	</el-dialog>
</template>
<style scoped></style>
<script>
import examApi from '@/framework/api/admin/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";
export default {
	mixins: [baseMixin],
	data() {
		return {
			sectionid: 0,
			section: {},
			dataSource: [],
			search: { status: 1 },
			selectedKeys: [],
			page: {
				current: 1,
				limit: 20,
				total: 0
			},
			model: {},
			modelModify: {},
			showAddPage: false,
			showModifyPage: false,
			rules: {
				point: [{ required: true, message: '请输入知识点名称', trigger: 'blur' }]
			}
		}
	},
	async mounted() {
		this.sectionid = this.$route.params.sectionid;
		this.model.knowssectionid = this.sectionid;
		await this.getSection();
		await this.getData();
	},
	methods: {
		getSection: async function () {
			await this.execute(async () => {
				this.section = await examApi.getSection(this.sectionid);
			}, null, null);
		},
		getData: async function () {
			await this.execute(
				async () => {
					const data = await examApi.getPointList({
						sectionid: this.sectionid,
						search: this.search,
						page: this.page.current,
						limit: this.page.limit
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
			this.selectedKeys = rows.map(r => r.pointid);
		},
		showAdd: function () {
			this.model = { knowssectionid: this.sectionid };
			this.showAddPage = true;
		},
		submitAdd: function () {
			this.$refs.addPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showAddPage = false;
				await this.base(async () => {
					await examApi.addPoint({
						pointsectionid: this.sectionid,
						...this.model
					});
				});
				this.showAddPage = false;
			});
		},
		showModify: function (row) {
			this.modelModify = JSON.parse(JSON.stringify(row));
			this.showModifyPage = true;
		},
		submitModify: function () {
			this.$refs.modifyPageFrom.validate(async (valid) => {
				if (!valid) return;
				this.showModifyPage = false;
				await this.base(async () => {
					await examApi.modifyPoint({
						pointsectionid: this.sectionid,
						...this.modelModify
					});
				});
			});
		},
		litePoint: async function (id, lite) {
			await this.base(async () => {
				await examApi.modifyPoint({
					pointid: id,
					pointsequence: lite
				});
			});
		},
		delPoint: function (id) {
			this.confirmDelete(async () => {
				await examApi.delPoints(id ? [id] : this.selectedKeys);
				await this.getData();
			});
		},
		refreshPoint: function (id) {
			this.confirmOperate('更新缓存可能短暂卡顿，确定要更新吗？', async () => {
				await examApi.refreshPointCache(id ? [id] : this.selectedKeys);
			}, this.getData)
		}
	}
}
</script>