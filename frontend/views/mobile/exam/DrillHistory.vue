<template>
	<div class="historyPage">
		<van-nav-bar fixed left-arrow placeholder title="复习记录" @click-left="$router.push('/mobile/exam/drill')" />

		<div class="card-container">
		<div class="tabsRow">
			<button type="button" class="tabItem" @click="$router.push('/mobile/exam/drill')">今日复习</button>
			<button type="button" class="tabItem on" @click="noop">复习记录</button>
		</div>

		<van-list
			v-model:loading="loading"
			v-model:error="listError"
			:finished="finished"
			finished-text="没有更多了"
			error-text="加载失败，点击重试"
			:immediate-check="true"
			@load="getData"
		>
			<div v-for="log in logs" :key="log.id" class="logItem">
				<div class="logHead">
					<span :class="['resTag', log.isCorrect ? 'ok' : 'bad']">{{ log.resultText }}</span>
					<span :class="['typeTag', log.tagClass]" v-if="log.typeName">{{ log.typeName }}</span>
					<span class="logTime">{{ log.timeText }}</span>
				</div>
				<div class="logContent">{{ log.content }}</div>
				<div class="logFoot">
					<span v-if="log.pointName">{{ log.pointName }}</span>
					<span>{{ log.stageText }}</span>
					<span v-if="log.nextTimeText">下次 {{ log.nextTimeText }}</span>
				</div>
			</div>

			<van-empty v-if="finished && !logs.length" description="暂无复习记录" />
		</van-list>
		</div>
	</div>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { showFailToast } from 'vant';

export default {
	name: 'MobileExamDrillHistory',
	mixins: [baseMixin],
	data() {
		return {
			logs: [],
			page: { current: 0, limit: 20, total: 0 },
			loading: false,
			finished: false,
			listError: false,
			busy: false
		};
	},
	methods: {
		noop: function () {},
		getData: async function () {
			if (this.finished || this.busy) {
				this.loading = false;
				return;
			}
			this.busy = true;
			this.listError = false;
			const nextPage = this.page.current + 1;
			try {
				const data = await examApi.getDrillHistory({ page: nextPage, limit: this.page.limit });
				const rows = data.data || [];
				this.page.total = Number(data.total) || 0;
				this.page.current = nextPage;
				this.logs = nextPage === 1 ? rows : this.logs.concat(rows);
				if (!rows.length || this.logs.length >= this.page.total) {
					this.finished = true;
				}
			} catch (e) {
				this.listError = true;
				if (!e?.silent) showFailToast(e?.message || '加载失败，请稍后再试');
			} finally {
				this.busy = false;
				this.loading = false;
			}
		}
	}
};
</script>

<style scoped>
.historyPage {
	min-height: 100vh;
	background: #f7f8fa;
	padding-bottom: 24px;
}

.tabsRow {
	display: flex;
	gap: 8px;
	padding: 10px;
}

.tabItem {
	border: 1px solid #ebedf0;
	background: #fff;
	color: #646566;
	font-size: 14px;
	padding: 6px 16px;
	border-radius: 16px;
}

.tabItem.on {
	background: #02756e;
	border-color: #02756e;
	color: #fff;
}

.logItem {
	background: #fff;
	border-radius: 10px;
	margin: 0 10px 10px;
	padding: 12px;
}

.logHead {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 12px;
	color: #969799;
}

.resTag {
	padding: 2px 8px;
	border-radius: 10px;
	font-size: 12px;
}

.resTag.ok {
	color: #02756e;
	background: rgba(2, 117, 110, 0.1);
}

.resTag.bad {
	color: #ee0a24;
	background: rgba(238, 10, 36, 0.1);
}

.typeTag {
	padding: 2px 8px;
	border-radius: 10px;
	background: rgba(2, 117, 110, 0.1);
	color: #02756e;
}

.typeTag.tag-multiple,
.typeTag.tag-judge {
	background: rgba(255, 149, 0, 0.12);
	color: #d48806;
}

.typeTag.tag-fill {
	background: rgba(87, 107, 149, 0.12);
	color: #576b95;
}

.logTime {
	margin-left: auto;
}

.logContent {
	font-size: 14px;
	line-height: 1.7;
	color: #323233;
	margin-top: 8px;
	word-break: break-word;
}

.logFoot {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	font-size: 12px;
	color: #969799;
	margin-top: 8px;
}
</style>
