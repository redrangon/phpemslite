<template>
	<div class="drillPage">
		<van-nav-bar fixed left-arrow placeholder title="强化训练" @click-left="goBack">
			<template #right>
				<van-icon name="records" size="18" @click="$router.push('/mobile/exam/drill/history')" />
			</template>
		</van-nav-bar>


		<div class="card-container">
		<div class="headCard">
			<div class="headTitle">今日复习</div>
			<div class="headStats">
				<div class="statItem">
					<b>{{ stats.due }}</b>
					<span>今日待复习</span>
				</div>
				<div class="statItem">
					<b>{{ stats.total }}</b>
					<span>复习题总量</span>
				</div>
				<div class="statItem">
					<b>{{ stats.mastered }}</b>
					<span>已掌握</span>
				</div>
			</div>
			<div class="progressBar">
				<div class="progressInner" :style="{ width: progress + '%' }"></div>
			</div>
			<p class="headTip">
				艾宾浩斯复习：每条错题按 1 / 2 / 4 / 7 / 15 / 30 天的间隔回访，连续答对 {{ masteredStage }} 次视为掌握。
			</p>
		</div>

		<div class="tabsRow">
			<button type="button" class="tabItem on" @click="noop">今日复习</button>
			<button type="button" class="tabItem" @click="$router.push('/mobile/exam/drill/history')">复习记录</button>
		</div>

		<div class="swipeArea" v-if="current" @touchstart="onTouchStart" @touchend="onTouchEnd">
			<div class="qCard" :key="current.id">
				<div class="qHead">
					<span class="qIndex">第 {{ index + 1 }} / {{ list.length }} 题</span>
					<span :class="['typeTag', current.tagClass]">{{ current.typeName }}</span>
					<span class="levelTag">{{ current.levelName }}</span>
				</div>
				<div class="qMeta">
					<span v-if="current.pointName">{{ current.pointName }}</span>
					<span>阶段 {{ current.stage }}</span>
					<span>连续答对 {{ current.streak }}</span>
					<span>累计答错 {{ current.wrongCount }}</span>
				</div>

				<div class="parentBox" v-if="current.parentContent">{{ current.parentContent }}</div>
				<div class="qContent">{{ current.content }}</div>

				<div class="optList" v-if="current.answerMode === 'choice'">
					<div
						v-for="opt in current.options"
						:key="opt.letter"
						:class="['optRow', optStateClass(opt)]"
						@click="chooseOption(opt)"
					>
						<span class="optLetter">{{ opt.letter }}</span>
						<span class="optText">{{ opt.text }}</span>
					</div>
				</div>

				<div class="textAnswer" v-else-if="current.answerMode === 'text'">
					<van-field v-model="userAnswer" :disabled="submitted" placeholder="请输入答案" type="textarea" rows="2" autosize />
				</div>

				<div class="masteryBox" v-else>
					<div class="masteryTip">本题为主观题，请自评掌握情况</div>
					<div class="masteryBtns">
						<button type="button" :class="['masteryBtn', { on: userAnswer === 'A' }]" :disabled="submitted" @click="chooseMastery('A')">掌握</button>
						<button type="button" :class="['masteryBtn', 'bad', { on: userAnswer === 'B' }]" :disabled="submitted" @click="chooseMastery('B')">未掌握</button>
					</div>
				</div>

				<van-button
					v-if="!submitted && needsManualSubmit"
					type="primary"
					block
					class="submitBtn"
					:loading="submitting"
					@click="submitAnswer"
				>
					提交答案
				</van-button>

				<div class="resultBox" v-if="submitted && result">
					<div :class="['resultBanner', result.correct ? 'ok' : 'bad']">
						{{ result.correct ? '回答正确' : '回答错误' }}
					</div>
					<div class="resultLine" v-if="result.answerMode !== 'mastery'">
						<span>正确答案</span>
						<b>{{ result.answer || '—' }}</b>
					</div>
					<div class="resultLine">
						<span>下次复习</span>
						<b>{{ result.nextTimeText || '—' }}</b>
					</div>
					<div class="stageLine">
						<span>阶段 {{ result.stage }}</span>
						<span>连续答对 {{ result.streak }}</span>
						<span v-if="result.mastered">已掌握</span>
					</div>
					<div class="explainBox" v-if="result.explain">
						<b>解析</b>
						<div class="explainText">{{ result.explain }}</div>
					</div>
				</div>
			</div>
		</div>

		<div class="emptyBox" v-else-if="loaded">
			<van-empty description="今天没有到期的复习题">
				<p class="emptyTip">每天按排期自动生成复习任务，先去错题本把错题重做一遍吧。</p>
				<van-button class="emptyBtn" round type="primary" size="small" @click="$router.push('/mobile/exam/wrong')">去错题本</van-button>
			</van-empty>
		</div>
		</div>

		<van-action-bar placeholder v-if="current">
			<van-action-bar-button type="default" text="上一题" :disabled="index === 0" @click="prevQuestion"></van-action-bar-button>
			<van-action-bar-icon :icon="current.favorited ? 'star' : 'star-o'" :color="current.favorited ? '#ff976a' : '#323233'" text="收藏" @click="toggleFavor"></van-action-bar-icon>
			<van-action-bar-icon icon="apps-o" text="题号" @click="showSheet = true"></van-action-bar-icon>
			<van-action-bar-icon icon="warning-o" text="反馈" @click="openFeedback"></van-action-bar-icon>
			<van-action-bar-button type="primary" :text="index + 1 < list.length ? '下一题' : '完成复习'" :loading="submitting" @click="nextQuestion"></van-action-bar-button>
		</van-action-bar>

		<van-popup v-model:show="showSheet" position="bottom" round>
			<div class="sheetBox">
				<div class="sheetTitle">题号导航</div>
				<div class="sheetGrid">
					<button
						v-for="(item, i) in list"
						:key="item.id"
						type="button"
						:class="['sheetItem', { on: i === index }]"
						@click="jumpTo(i)"
					>
						{{ i + 1 }}
					</button>
				</div>
			</div>
		</van-popup>

		<van-popup v-model:show="showFeedback" position="bottom" round>
			<div class="feedbackBox">
				<div class="sheetTitle">错题反馈</div>
				<div class="feedbackTypes">
					<button
						v-for="type in feedbackTypes"
						:key="type"
						type="button"
						:class="['fbType', { on: fbType === type }]"
						@click="fbType = type"
					>
						{{ type }}
					</button>
				</div>
				<van-field v-model="fbContent" type="textarea" rows="3" autosize maxlength="200" show-word-limit placeholder="请描述具体问题" />
				<van-button type="primary" block :loading="fbSubmitting" @click="submitFeedback">提交反馈</van-button>
			</div>
		</van-popup>
	</div>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { showFailToast, showSuccessToast } from 'vant';

export default {
	name: 'MobileExamDrill',
	mixins: [baseMixin],
	data() {
		return {
			list: [],
			index: 0,
			userAnswer: '',
			result: null,
			stats: { due: 0, total: 0, mastered: 0 },
			masteredStage: 5,
			submitting: false,
			loaded: false,
			showSheet: false,
			showFeedback: false,
			feedbackTypes: ['题干错误', '选项错误', '答案错误', '解析错误', '其他'],
			fbType: '题干错误',
			fbContent: '',
			fbSubmitting: false,
			touchStartX: 0,
			touchStartY: 0
		};
	},
	computed: {
		current() {
			return this.list[this.index] || null;
		},
		submitted() {
			return !!this.result;
		},
		needsManualSubmit() {
			if (!this.current) return false;
			const mode = this.current.answerMode;
			return mode === 'text' || mode === 'mastery' || this.current.isMulti;
		},
		progress() {
			const total = Number(this.stats.total) || 0;
			if (!total) return 0;
			const done = Math.max(0, total - Number(this.stats.due));
			return Math.min(100, Math.round((done / total) * 100));
		}
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		noop: function () {},
		goBack: function () {
			this.$router.push('/mobile/exam/basic');
		},
		getData: async function () {
			try {
				const data = await examApi.getDrill({});
				this.list = data.questions || [];
				this.stats = data.stats || this.stats;
				this.masteredStage = Number(data.masteredStage) || 5;
				this.index = 0;
				this.applyCurrent();
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '加载失败，请稍后再试');
			} finally {
				this.loaded = true;
			}
		},
		applyCurrent: function () {
			this.userAnswer = '';
			this.result = null;
		},
		optStateClass: function (opt) {
			if (!this.submitted) {
				return this.userAnswer.includes(opt.letter) ? 'selected' : '';
			}
			if (opt.correct) return 'correct';
			if (this.userAnswer.includes(opt.letter)) return 'wrong';
			return 'muted';
		},
		chooseOption: function (opt) {
			if (this.submitted) return;
			if (this.current.isMulti) {
				const letters = this.userAnswer.split('');
				const idx = letters.indexOf(opt.letter);
				if (idx >= 0) letters.splice(idx, 1);
				else letters.push(opt.letter);
				this.userAnswer = letters.sort().join('');
				return;
			}
			this.userAnswer = opt.letter;
			this.submitAnswer();
		},
		chooseMastery: function (key) {
			if (this.submitted) return;
			this.userAnswer = key;
		},
		submitAnswer: async function () {
			if (this.submitting || !this.current) return;
			const answer = typeof this.userAnswer === 'string' ? this.userAnswer.trim() : '';
			if (!answer) {
				showFailToast('请先作答');
				return;
			}
			const targetId = this.current.id;
			this.submitting = true;
			try {
				const data = await examApi.submitDrill({ questionid: targetId, answer });
				this.stats = data.stats || this.stats;
				this.result = {
					correct: data.correct,
					answerMode: data.answerMode,
					answer: data.answer,
					explain: data.explain,
					stage: data.stage,
					streak: data.streak,
					mastered: data.mastered,
					nextTimeText: data.nextTimeText
				};
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '提交失败，请稍后再试');
			} finally {
				this.submitting = false;
			}
		},
		prevQuestion: function () {
			if (this.index === 0) return;
			this.index -= 1;
			this.applyCurrent();
		},
		nextQuestion: async function () {
			if (this.index + 1 < this.list.length) {
				this.index += 1;
				this.applyCurrent();
				return;
			}
			await this.getData();
			if (!this.list.length) showSuccessToast('本轮复习完成');
		},
		jumpTo: function (i) {
			this.index = i;
			this.applyCurrent();
			this.showSheet = false;
		},
		onTouchStart: function (e) {
			const touch = e.changedTouches[0];
			this.touchStartX = touch.clientX;
			this.touchStartY = touch.clientY;
		},
		onTouchEnd: function (e) {
			const touch = e.changedTouches[0];
			const dx = touch.clientX - this.touchStartX;
			const dy = touch.clientY - this.touchStartY;
			if (Math.abs(dx) < 60 || Math.abs(dx) < Math.abs(dy)) return;
			if (dx < 0 && this.index + 1 < this.list.length) {
				this.index += 1;
				this.applyCurrent();
			} else if (dx > 0 && this.index > 0) {
				this.index -= 1;
				this.applyCurrent();
			}
		},
		toggleFavor: async function () {
			if (!this.current) return;
			const target = this.current;
			try {
				if (target.favorited) {
					await examApi.unFavorQuestion(target.id);
					target.favorited = false;
					showSuccessToast('已取消收藏');
				} else {
					await examApi.favorQuestion(target.id);
					target.favorited = true;
					showSuccessToast('已收藏');
				}
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '操作失败，请稍后再试');
			}
		},
		openFeedback: function () {
			this.fbContent = '';
			this.showFeedback = true;
		},
		submitFeedback: async function () {
			if (!this.current) return;
			const content = String(this.fbContent || '').trim();
			if (!content) {
				showFailToast('请填写反馈内容');
				return;
			}
			this.fbSubmitting = true;
			try {
				await examApi.addFeed({
					fbtype: this.fbType,
					fbcontent: content,
					fbquestionid: this.current.id
				});
				showSuccessToast('反馈已提交');
				this.showFeedback = false;
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '提交失败，请稍后再试');
			} finally {
				this.fbSubmitting = false;
			}
		}
	}
};
</script>

<style scoped>
.drillPage {
	min-height: 100vh;
	background: #f7f8fa;
	padding-bottom: 24px;
	/* 布局里的 .bg-decoration 是 position:absolute + z-index:0，会盖住静态内容 */
	position: relative;
	z-index: 1;
}

.headCard {
	background: #fff;
	margin: 10px;
	border-radius: 10px;
	padding: 14px;
}

.headTitle {
	font-size: 17px;
	font-weight: 600;
	color: #323233;
}

.headStats {
	display: flex;
	justify-content: space-between;
	margin-top: 10px;
}

.statItem {
	display: flex;
	flex-direction: column;
	align-items: center;
	flex: 1;
}

.statItem b {
	font-size: 18px;
	color: #02756e;
}

.statItem span {
	font-size: 12px;
	color: #969799;
	margin-top: 2px;
}

.progressBar {
	height: 6px;
	border-radius: 3px;
	background: #ebedf0;
	margin-top: 12px;
	overflow: hidden;
}

.progressInner {
	height: 100%;
	background: #02756e;
	border-radius: 3px;
	transition: width 0.3s;
}

.headTip {
	font-size: 12px;
	color: #969799;
	line-height: 1.6;
	margin: 8px 0 0;
}

.tabsRow {
	display: flex;
	gap: 8px;
	padding: 0 10px 8px;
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

.qCard {
	background: #fff;
	border-radius: 10px;
	margin: 0 10px 10px;
	padding: 12px;
}

.qHead {
	display: flex;
	align-items: center;
	gap: 8px;
	flex-wrap: wrap;
}

.qIndex {
	font-size: 13px;
	color: #969799;
}

.typeTag {
	font-size: 12px;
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

.levelTag {
	font-size: 12px;
	color: #969799;
}

.qMeta {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	font-size: 12px;
	color: #969799;
	margin-top: 8px;
}

.parentBox {
	background: #f7f8fa;
	border-radius: 6px;
	padding: 8px 10px;
	margin-top: 10px;
	font-size: 14px;
	line-height: 1.7;
	color: #646566;
	white-space: pre-wrap;
	word-break: break-word;
}

.qContent {
	font-size: 15px;
	line-height: 1.8;
	color: #323233;
	margin: 10px 0;
	white-space: pre-wrap;
	word-break: break-word;
}

.optList {
	display: flex;
	flex-direction: column;
	gap: 6px;
}

.optRow {
	display: flex;
	align-items: baseline;
	gap: 8px;
	border: 1px solid #ebedf0;
	border-radius: 6px;
	padding: 9px 10px;
	font-size: 14px;
	line-height: 1.6;
}

.optRow.selected {
	border-color: #02756e;
	background: rgba(2, 117, 110, 0.06);
}

.optRow.correct {
	border-color: #02756e;
	background: rgba(2, 117, 110, 0.1);
	color: #02756e;
}

.optRow.wrong {
	border-color: #ee0a24;
	background: rgba(238, 10, 36, 0.08);
	color: #ee0a24;
}

.optRow.muted {
	opacity: 0.6;
}

.optLetter {
	flex: none;
	font-weight: 600;
	min-width: 16px;
}

.optText {
	flex: 1;
	word-break: break-word;
}

.textAnswer {
	border: 1px solid #ebedf0;
	border-radius: 6px;
	overflow: hidden;
}

.masteryBox {
	border: 1px solid #ebedf0;
	border-radius: 6px;
	padding: 10px;
}

.masteryTip {
	font-size: 13px;
	color: #969799;
	margin-bottom: 8px;
}

.masteryBtns {
	display: flex;
	gap: 10px;
}

.masteryBtn {
	flex: 1;
	border: 1px solid #02756e;
	color: #02756e;
	background: #fff;
	border-radius: 18px;
	padding: 7px 0;
	font-size: 14px;
}

.masteryBtn.bad {
	border-color: #ee0a24;
	color: #ee0a24;
}

.masteryBtn.on {
	background: #02756e;
	color: #fff;
}

.masteryBtn.bad.on {
	background: #ee0a24;
	color: #fff;
}

.submitBtn {
	margin-top: 12px;
}

.resultBox {
	margin-top: 12px;
}

.resultBanner {
	border-radius: 6px;
	padding: 9px 12px;
	font-size: 14px;
	color: #fff;
	margin-bottom: 8px;
}

.resultBanner.ok {
	background: #02756e;
}

.resultBanner.bad {
	background: #ee0a24;
}

.resultLine {
	display: flex;
	gap: 10px;
	font-size: 14px;
	color: #646566;
	margin-bottom: 4px;
}

.resultLine span {
	color: #969799;
	font-size: 13px;
}

.resultLine b {
	color: #02756e;
}

.stageLine {
	display: flex;
	gap: 12px;
	font-size: 13px;
	color: #969799;
	margin-top: 6px;
}

.explainBox {
	background: #f7f8fa;
	border-radius: 6px;
	padding: 8px 10px;
	margin-top: 10px;
	font-size: 14px;
	color: #646566;
	line-height: 1.7;
}

.explainBox b {
	display: block;
	color: #323233;
	margin-bottom: 4px;
}

.explainText {
	white-space: pre-wrap;
	word-break: break-word;
}

.emptyBox {
	padding-top: 20px;
}

.emptyTip {
	font-size: 12px;
	color: #969799;
	line-height: 1.6;
	margin: 0 auto 12px;
	max-width: 260px;
}

/* 空态按钮：居中、加宽左右内边距 */
.emptyBtn {
	display: block;
	margin: 0 auto;
	min-width: 132px;
	padding: 0 28px;
}

.sheetBox,
.feedbackBox {
	padding: 16px 14px 20px;
}

.sheetTitle {
	font-size: 16px;
	font-weight: 600;
	color: #323233;
	margin-bottom: 12px;
}

.sheetGrid {
	display: flex;
	flex-wrap: wrap;
	gap: 10px;
	max-height: 50vh;
	overflow-y: auto;
}

.sheetItem {
	width: 42px;
	height: 42px;
	border-radius: 50%;
	border: 1px solid #ebedf0;
	background: #fff;
	color: #646566;
	font-size: 14px;
}

.sheetItem.on {
	background: #02756e;
	border-color: #02756e;
	color: #fff;
}

.feedbackTypes {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	margin-bottom: 10px;
}

.fbType {
	border: 1px solid #ebedf0;
	background: #fff;
	color: #646566;
	font-size: 13px;
	padding: 5px 12px;
	border-radius: 14px;
}

.fbType.on {
	background: rgba(2, 117, 110, 0.1);
	border-color: #02756e;
	color: #02756e;
}
</style>
