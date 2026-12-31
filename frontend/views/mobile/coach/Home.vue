<template>
	<div class="w-full coachPage">
		<van-nav-bar fixed placeholder left-arrow title="辅导项目" @click-left="$router.back()">
			<template #right>
				<span class="navRight" @click="$router.push('/mobile/coach/history')">我的成绩</span>
			</template>
		</van-nav-bar>

		<div class="card-container m-cards">
			<van-tabs v-model:active="mode" @change="reload">
				<van-tab name="catalog" title="项目目录"></van-tab>
				<van-tab name="mine" title="我的辅导"></van-tab>
			</van-tabs>

			<div class="listWrap m-list">
				<div v-for="item in projects" :key="item.id" class="projCard m-card pad" @click="openProject(item)">
					<div class="coverBox">
						<img v-if="item.cover" :src="item.cover" :alt="item.name" />
						<span v-else class="coverInitial">{{ item.initial }}</span>
					</div>
					<div class="projMain">
						<div class="nameRow">
							<span class="projName">{{ item.name }}</span>
							<span :class="['stateTag', item.completed ? 'done' : item.enrolled ? 'ing' : 'none']">
								{{ item.completed ? '已完成' : item.enrolled ? item.stageStatusText : '未报名' }}
							</span>
						</div>
						<div class="projIntro">{{ item.intro || '暂无简介' }}</div>
						<div class="metaLine">
							<span>阶段 {{ item.stagePassed }}/{{ item.stageTotal }}</span>
							<span v-if="item.deadlineText">截止 {{ item.deadlineText }}</span>
						</div>
						<van-progress :percentage="item.stageProgress" :show-pivot="false" stroke-width="6" color="#667eea" />
						<div class="stageLine" v-if="item.enrolled && item.stageName">当前：{{ item.stageName }}</div>
					</div>
				</div>

				<van-empty v-if="!projects.length" :description="mode === 'mine' ? '还没有报名任何辅导项目' : '暂无上架的辅导项目'" />
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';

export default {
	name: 'MobileCoachHome',
	data() {
		return {
			mode: 'catalog',
			projects: []
		};
	},
	async mounted() {
		if (this.$route.query.tab === 'mine') this.mode = 'mine';
		await this.reload();
	},
	methods: {
		async reload() {
			const data = this.mode === 'mine' ? await coachApi.getMyProjects() : await coachApi.getCatalog();
			this.projects = data.projects || [];
		},
		openProject(item) {
			this.$router.push('/mobile/coach/project/' + item.id);
		}
	}
};
</script>

<style scoped>
.coachPage {
	position: relative;
	z-index: 1;
}
.navRight {
	font-size: 13px;
	color: #667eea;
}
/* 顶部标签条：纸面加深后与卡片同语汇（白底 + 8px 圆角 + 细描边） */
.m-cards .van-tabs {
	margin: 12px 12px 0;
	border-radius: 8px;
	overflow: hidden;
	border: 1px solid #eceef0;
	box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
}
/* 列表容器与白块由 .m-list / .m-card 提供，这里只保留卡片内部布局 */
.projCard {
	display: flex;
	gap: 12px;
}
.coverBox {
	width: 66px;
	height: 66px;
	flex: 0 0 66px;
	border-radius: 10px;
	overflow: hidden;
	background: linear-gradient(135deg, #667eea, #6663cd);
	display: flex;
	align-items: center;
	justify-content: center;
}
.coverBox img {
	width: 100%;
	height: 100%;
	object-fit: cover;
}
.coverInitial {
	color: #fff;
	font-size: 24px;
	font-weight: 600;
}
.projMain {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
}
.nameRow {
	display: flex;
	align-items: center;
	gap: 8px;
}
.projName {
	font-size: 16px;
	font-weight: 600;
	color: #323233;
	flex: 1;
	min-width: 0;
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
.stateTag.ing {
	color: #667eea;
	background: rgba(2, 117, 110, 0.1);
}
.stateTag.done {
	color: #16b777;
	background: rgba(103, 194, 58, 0.12);
}
.stateTag.none {
	color: #969799;
	background: #f2f3f5;
}
.projIntro {
	font-size: 14px;
	color: #969799;
	line-height: 1.5;
	overflow: hidden;
	display: -webkit-box;
	-webkit-line-clamp: 2;
	-webkit-box-orient: vertical;
}
.metaLine {
	display: flex;
	gap: 10px;
	font-size: 12px;
	color: #969799;
}
.stageLine {
	font-size: 14px;
	color: #667eea;
}
</style>
