<template>
	<main class="frontLayBody">
		<frontBread tail="章节练习" back />
		<div class="pagecontent">
			<el-card shadow="never" class="blockCard">
				<template #header>
					<div class="cardHeader">
						<span class="cardTitle">{{ basic.basic }}</span>
						<el-button size="small" type="danger" plain :loading="clearing" @click="clearAllRecords">清空练习记录</el-button>
					</div>
				</template>
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="章节练习" name="1">
					<template v-if="sections && sections.length > 0">
						<div v-for="(section, sid) in sections" :key="sid">
							<div class="sectiontitle" @click="toggleSection(sid)">
								<el-icon :class="['expand-icon', expandedSections[sid] ? 'expanded' : 'collapsed']"><ArrowRight /></el-icon>
								<span>{{ section.section }}</span>
							</div>
							<div v-show="expandedSections[sid]">
								<div v-for="(point, pid) in section.points" :key="pid" class="sectionitem">
									<span class="pointName">{{ point.point }}</span>
									<span class="pointMeta">
										（共 {{ point.pointallnumber }} 题<span v-if="point.progress > 0">，上次做到第 {{ point.progress }} 题</span>）
									</span>
									<el-button type="primary" size="small" @click="toPaper(point.pointid)">开始练习</el-button>
								</div>
							</div>
						</div>
					</template>
					<el-empty v-else description="当前暂无可练习的章节"></el-empty>
				</el-tab-pane>
			</el-tabs>
		</el-card>
		</div>
	</main>
</template>
<script>
import examApi from '@/framework/api/exam.js';
import { ref } from 'vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { useAuthStore } from '@/stores/auth.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElMessage, ElMessageBox } from 'element-plus';

export default {
	components: { frontBread },
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	mixins: [baseMixin],
	data() {
		return {
			tabCurrent: '1',
			sections: [],
			expandedSections: {},
			clearing: false
		};
	},
	async mounted() {
		if (this.basic.basicexam?.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
			return;
		}
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				this.sections = await examApi.getExerciseList();
				this.sections.forEach((section, sid) => {
					this.expandedSections[sid] = true;
				});
			}, null, null);
		},
		toggleSection: function (sid) {
			this.expandedSections[sid] = !this.expandedSections[sid];
		},
		toPaper: function (point) {
			this.$router.push('/desktop/home/exam/exercise/' + point);
		},
		clearAllRecords: async function () {
			try {
				await ElMessageBox.confirm('将清空本考场全部练习记录（含强化训练排期），正式考试成绩与收藏不受影响。确定继续吗？', '清空练习记录', {
					type: 'warning',
					confirmButtonText: '确定清空',
					cancelButtonText: '取消'
				});
			} catch (e) {
				return;
			}
			this.clearing = true;
			try {
				const data = await examApi.clearExerciseRecords();
				ElMessage.success(data.message || '已清空练习记录');
				await this.getData();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '清空失败，请稍后再试');
			} finally {
				this.clearing = false;
			}
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.cardTitle {
	font-size: var(--pe-fs-lg);
	font-weight: 500;
	color: var(--el-text-color-primary);
}
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
}
.sectiontitle {
	font-size: 16px;
	line-height: 3;
	border-bottom: 1px solid #f2f2f2;
	margin-bottom: 10px;
	width: 100%;
	font-weight: 600;
	cursor: pointer;
	display: flex;
	align-items: center;
	user-select: none;
}
.sectiontitle:hover {
	color: var(--el-color-primary);
}
.expand-icon {
	margin-right: 8px;
	font-size: 16px;
	transition: transform 0.3s ease-in-out;
}
.expand-icon.expanded {
	transform: rotate(90deg);
}
.expand-icon.collapsed {
	transform: rotate(0deg);
}
.sectionitem {
	display: flex;
	align-items: center;
	gap: 10px;
	line-height: 30px;
	padding: 8px 20px 8px 28px;
	border-bottom: 1px solid #f7f7f7;
	font-size: var(--pe-fs-base);
}
.pointName {
	flex: 0 1 auto;
}
.pointMeta {
	color: #999999;
	flex: 1;
}
</style>