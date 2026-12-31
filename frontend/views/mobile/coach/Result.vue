<template>
	<div class="w-full coachResultPage">
		<van-nav-bar fixed placeholder left-arrow title="辅导成绩单" @click-left="back" />
		<div class="card-container m-cards">
			<div class="m-body">
				<div class="scoreCard m-card">
					<div class="scoreMain">
						<div class="scoreValue">{{ result.score }}</div>
						<div class="scoreLabel">总分 / 及格 {{ result.passMark || '—' }}</div>
					</div>
					<div class="scoreMeta">
						<div><span class="label">考试：</span>{{ result.exam || '阶段考试' }}</div>
						<div><span class="label">交卷：</span>{{ result.startText || '—' }}</div>
						<div><span class="label">用时：</span>{{ result.timeText || '—' }}</div>
						<div>
							<span class="label">状态：</span>
							<span :class="['statusText', result.isPass ? 'pass' : 'fail']">{{ result.statusText }}</span>
						</div>
					</div>
				</div>

				<div class="alertLine" v-if="!result.withAnswer">答案暂不可见：待阅卷完成，或需通过本阶段后才开放解析。</div>

				<div class="m-group m-card" v-if="typeRows.length">
					<div class="m-group-head">
						<span>试卷分析</span>
						<span class="m-group-meta">{{ typeRows.length }} 个题型</span>
					</div>
					<div class="typeList">
					<div v-for="row in typeRows" :key="row.typeId" class="typeRow m-card">
						<div class="typeHead">
							<span class="typeName">{{ row.typeName || '未分类' }}</span>
							<span class="typeScore">{{ row.gotScore }} 分</span>
						</div>
						<div class="typeMeta">
							<span>题数 {{ row.count }}</span>
							<span>答对 {{ row.rightCount === null ? '—' : row.rightCount }}</span>
							<span>正确率 {{ row.accuracy === null ? '—' : row.accuracy + '%' }}</span>
						</div>
					</div>
				</div>
				</div>

				<div class="m-group m-card" v-if="result.withAnswer">
					<div class="m-group-head">
						<span>答题解析</span>
						<span class="m-group-meta">{{ questions.length }} 题</span>
					</div>
					<div class="qList">
					<div v-for="(item, index) in questions" :key="item.questionid" class="qItem m-card pad">
						<div class="qHead">
							<span class="qIndex">{{ index + 1 }}</span>
							<span class="qType">{{ item.typeName }}</span>
							<span :class="['qState', item.isRight ? 'right' : 'wrong']">{{ item.isRight ? '正确' : '错误' }}</span>
							<span class="qScore">{{ item.score }} 分</span>
						</div>
						<div class="qTitle" v-html="item.question"></div>
						<div class="qAnswer">
							<div><span class="label">我的答案：</span>{{ item.userAnswer || '未作答' }}</div>
							<div><span class="label">正确答案：</span>{{ item.questionanswer || '—' }}</div>
						</div>
					</div>
					<van-empty v-if="!questions.length" description="暂无答题明细" />
				</div>
				</div>

				<div class="footActions">
					<van-button plain block @click="back">返回阶段</van-button>
					<van-button type="primary" block @click="$router.replace('/mobile/coach')">我的辅导</van-button>
				</div>
			</div>
		</div>
	</div>
</template>

<script>
import coachApi from '@/framework/api/coach.js';

export default {
	name: 'MobileCoachResult',
	data() {
		return {
			result: {},
			questions: [],
			typeRows: []
		};
	},
	async mounted() {
		const data = await coachApi.getHistoryResult(Number(this.$route.params.cehId || 0));
		this.result = data || {};
		this.questions = data.questions || [];
		this.typeRows = (data.typeRows || []).filter((row) => Number(row.count) > 0);
	},
	methods: {
		back() {
			const stageId = Number(this.result.stageId || 0);
			if (stageId) this.$router.push('/mobile/coach/stage/' + stageId);
			else this.$router.push('/mobile/coach');
		}
	}
};
</script>

<style scoped>
.coachResultPage {
	padding-bottom: 24px;
	position: relative;
	z-index: 1;
}
.scoreCard {
	padding: 14px;
	display: flex;
	gap: 14px;
}
.scoreMain {
	width: 100px;
	flex: 0 0 100px;
	background: #f7fafa;
	border-radius: 10px;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	padding: 12px 0;
}
.scoreValue {
	font-size: 30px;
	font-weight: 700;
	color: #667eea;
	line-height: 1.1;
}
.scoreLabel {
	margin-top: 4px;
	font-size: 12px;
	color: #969799;
}
.scoreMeta {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 6px;
	font-size: 14px;
	color: #646566;
}
.label {
	color: #969799;
}
.statusText.pass {
	color: #16b777;
	font-weight: 600;
}
.statusText.fail {
	color: #ee0a24;
	font-weight: 600;
}
.alertLine {
	margin: 0;
	padding: 10px 12px;
	border-radius: 10px;
	background: rgba(230, 162, 60, 0.12);
	color: #b88230;
	font-size: 12px;
	line-height: 1.5;
}
.typeList {
	display: flex;
	flex-direction: column;
	gap: 0;
}
.typeRow {
	padding: 10px 14px;
}
.typeHead {
	display: flex;
	align-items: center;
	justify-content: space-between;
	font-size: 14px;
	color: #323233;
}
.typeName {
	font-weight: 600;
}
.typeScore {
	color: #667eea;
	font-weight: 600;
}
.typeMeta {
	margin-top: 6px;
	display: flex;
	gap: 12px;
	font-size: 12px;
	color: #969799;
}
.qList {
	display: flex;
	flex-direction: column;
	gap: 0;
}
.qHead {
	display: flex;
	align-items: center;
	gap: 8px;
	font-size: 12px;
	color: #969799;
	margin-bottom: 6px;
}
.qIndex {
	width: 20px;
	height: 20px;
	border-radius: 50%;
	background: #667eea;
	color: #fff;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	font-size: 12px;
}
.qState.right {
	color: #16b777;
	font-weight: 600;
}
.qState.wrong {
	color: #ee0a24;
	font-weight: 600;
}
.qScore {
	margin-left: auto;
	color: #323233;
	font-weight: 600;
}
.qTitle {
	font-size: 16px;
	line-height: 1.7;
	color: #323233;
}
.qAnswer {
	margin-top: 8px;
	font-size: 14px;
	color: #646566;
	display: flex;
	flex-direction: column;
	gap: 4px;
}
.footActions {
	margin: 18px 14px 18px;
	display: flex;
	gap: 10px;
}
</style>
