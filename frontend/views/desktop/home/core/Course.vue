<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="我的课程" name="1" v-if="courses && courses.length > 0">
					<el-row :gutter="15">
						<el-col :sm="6" :xs="6" class="planindexbox" v-for="(course, cid) in courses" :key="cid">
							<div class="plan-card pointer" @click="setCourse(course.csid)">
								<div class="plan-thumb">
									<img :src="course.csthumb" />
								</div>
								<div class="plan-content">
									<h4 class="plan-title">{{ course.cstitle }}</h4>
									<div class="plan-status not-passed">
										<el-icon><CircleCheck /></el-icon>
										<span>{{ course.cmendtime }}</span>
									</div>
								</div>
							</div>
						</el-col>
					</el-row>
					<div class="pagerBox" v-if="page.total > page.limit">
						<el-pagination
							background
							layout="total, prev, pager, next, sizes, jumper"
							:total="page.total"
							:current-page="page.current"
							:page-size="page.limit"
							:page-sizes="[12, 20, 40, 80]"
							@current-change="pageChange"
							@size-change="sizeChange"
						></el-pagination>
					</div>
				</el-tab-pane>
				<el-tab-pane label="我的课程" name="1" v-else>
					<el-empty description="当前计划下无学习任务"></el-empty>
				</el-tab-pane>
			</el-tabs>
		</el-card>
	</div>
</template>
<script>
import userApi from '@/framework/api/user.js';
import courseApi from '@/framework/api/course.js';
import { useAuthStore } from '@/stores/auth.js';
import baseMixin from '@/framework/mixins/baseMixin.js';

export default {
	mixins: [baseMixin],
	setup() {
		const store = useAuthStore();
		return { store };
	},
	data() {
		return {
			tabCurrent: '1',
			courses: [],
			page: {
				current: 1,
				total: 0,
				limit: 5
			}
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await userApi.getMyCourse({
					page: this.page.current,
					limit: this.page.limit
				});
				this.courses = data.data;
				this.page.current = data.page;
				this.page.limit = data.limit;
				this.page.total = data.total;
			}, null, null);
		},
		pageChange: async function (current) {
			this.page.current = current;
			await this.getData();
		},
		sizeChange: async function (limit) {
			this.page.limit = limit;
			this.page.current = 1;
			await this.getData();
		},
		setCourse: function (csid) {
			this.execute(async () => {
				await courseApi.setCourseSession(csid);
				this.$router.push('/desktop/home/course/course');
			}, null, null);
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
	padding: 20px 0 6px;
}
</style>