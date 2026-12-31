<template>
	<div class="w-full coachHistoryPage">
		<van-nav-bar fixed placeholder left-arrow title="我的成绩" @click-left="$router.back()" />

		<van-dropdown-menu>
			<van-dropdown-item v-model="projectId" :options="projectOptions" @change="load" />
		</van-dropdown-menu>

		<div class="card-container m-cards">
			<div class="listWrap m-list">
				<div v-for="item in items" :key="item.id" class="recordCard m-card pad" @click="openResult(item)">
					<div class="recordHead">
						<span class="recordExam">{{ item.exam }}</span>
						<span :class="['stateTag', item.isPass ? 'pass' : 'fail']">{{ item.statusText }}</span>
					</div>
					<div class="recordStage">{{ item.stageName || '—' }}</div>
					<div class="recordMeta">
						<span class="recordScore">{{ item.score }} 分</span>
						<span>{{ item.startText }}</span>
						<span>{{ item.timeText }}</span>
					</div>
				</div>
				<van-empty v-if="!items.length" description="还没有考试记录" />
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';

export default {
	name: 'MobileCoachHistory',
	data() {
		return {
			projectId: 0,
			items: [],
			projectOptions: [{ text: '全部项目', value: 0 }]
		};
	},
	async mounted() {
		await this.loadProjects();
		await this.load();
	},
	methods: {
		async loadProjects() {
			try {
				const data = await coachApi.getMyProjects();
				const options = (data.projects || []).map((item) => ({ text: item.name, value: item.id }));
				this.projectOptions = [{ text: '全部项目', value: 0 }].concat(options);
			} catch (e) {
				this.projectOptions = [{ text: '全部项目', value: 0 }];
			}
		},
		async load() {
			const data = await coachApi.getMyHistory(this.projectId || 0);
			this.items = data.items || [];
		},
		openResult(item) {
			this.$router.push('/mobile/coach/result/' + item.id);
		}
	}
};
</script>

<style scoped>
.coachHistoryPage {
	position: relative;
	z-index: 1;
}
/* 顶部项目筛选与列表保持同一套卡片语言（12px 外边距 + 8px 圆角 + 细描边） */
.coachHistoryPage .van-dropdown-menu {
	margin: 12px 12px 0;
	border-radius: 8px;
	overflow: hidden;
	border: 1px solid #eceef0;
	box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
/* 列表容器与白块由 .m-list / .m-card 提供，这里只保留卡片内部布局 */
.recordCard {
	display: flex;
	flex-direction: column;
	gap: 6px;
}
.recordHead {
	display: flex;
	align-items: center;
	gap: 8px;
}
.recordExam {
	flex: 1;
	min-width: 0;
	font-size: 15px;
	font-weight: 600;
	color: #323233;
	overflow: hidden;
	white-space: nowrap;
	text-overflow: ellipsis;
}
.stateTag {
	font-size: 12px;
	padding: 1px 6px;
	border-radius: 10px;
	flex: 0 0 auto;
}
.stateTag.pass {
	color: #16b777;
	background: rgba(103, 194, 58, 0.12);
}
.stateTag.fail {
	color: #ee0a24;
	background: rgba(238, 10, 36, 0.08);
}
.recordStage {
	font-size: 13px;
	color: #646566;
}
.recordMeta {
	display: flex;
	gap: 12px;
	font-size: 12px;
	color: #969799;
}
.recordScore {
	font-weight: 600;
	color: #667eea;
}
</style>
