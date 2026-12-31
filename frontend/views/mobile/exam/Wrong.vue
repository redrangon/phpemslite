<template>
	<div class="wrongPage">
		<van-nav-bar fixed left-arrow placeholder :title="`${basic.basic || ''} 错题本`" @click-left="$router.back()">
			<template #right>
				<van-icon name="down" size="18" @click="exportDocx" />
			</template>
		</van-nav-bar>

		<div class="card-container">

		<div class="headCard">
			<div class="headTitle">我的错题本</div>
			<div class="headStats">
				<span>待重做 <b>{{ stats.pending }}</b></span>
				<span>已掌握 <b>{{ stats.mastered }}</b></span>
			</div>
			<p class="headTip">最近一次答对进入“已掌握”；强化训练按连续答对 5 次判定掌握。</p>
			<button type="button" class="exportLink" :disabled="exporting" @click="exportDocx">
				{{ exporting ? '正在导出…' : '导出 Word（最多 100 题）' }}
			</button>
		</div>

		<div class="statusTabs">
			<button
				v-for="tab in statusTabs"
				:key="tab.key"
				type="button"
				:class="['statusTab', { on: status === tab.key }]"
				@click="switchStatus(tab.key)"
			>
				{{ tab.label }}
			</button>
		</div>

		<div class="typeBar">
			<button
				v-for="tab in types"
				:key="tab.id"
				type="button"
				:class="['typeTab', { on: typeId === tab.id }]"
				@click="switchType(tab.id)"
			>
				{{ tab.name }}
			</button>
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
			<div v-for="item in wrongs" :key="item.answerid" class="wrongCard">
				<div class="cardTop">
					<div class="tags">
						<span :class="['typeTag', item.tagClass]">{{ item.typeName }}</span>
						<span class="pointTag" v-if="item.pointName">{{ item.pointName }}</span>
					</div>
					<span :class="['stateTag', item.mastered ? 'ok' : 'bad']">{{ item.statusText }}</span>
				</div>

				<div class="parentBox" v-if="item.parentContent">{{ stripOption(item.parentContent) }}</div>
				<div class="qContent">{{ stripOption(item.content) }}</div>

				<div class="optList" v-if="item.isChoice && item.options.length">
					<div v-for="opt in item.options" :key="opt.letter" :class="['optRow', { correct: opt.correct }]">
						<span class="optLetter">{{ opt.letter }}</span>
						<span class="optText">{{ opt.text }}</span>
					</div>
				</div>

				<div class="answerBox">
					<div class="answerLine">
						<span>你的答案</span>
						<b class="mine">{{ item.lastAnswerEmpty ? '未作答' : displayAnswer(item) }}</b>
					</div>
					<div class="answerLine" v-if="item.showCorrectAnswer">
						<span>正确答案</span>
						<b class="right">{{ item.answer || '—' }}</b>
					</div>
					<div class="answerLine tip" v-else>
						<span>判定</span>
						<b>{{ item.answerTip }}</b>
					</div>
				</div>

				<div class="explainBox" v-if="item.explain && !item.isMastery">
					<b>解析</b>
					<div class="explainText">{{ stripOption(item.explain) }}</div>
				</div>

				<div class="cardFoot">
					<span class="footMeta">作答 {{ item.attempts }} 次 · 错 {{ item.wrongCount }} 次</span>
					<button type="button" class="redoBtn" @click="redo(item.redo)">重做本题</button>
				</div>
			</div>

			<van-empty
				v-if="finished && !wrongs.length"
				:description="status === 'mastered' ? '当前没有已掌握的错题。' : '当前没有待重做的错题。'"
			/>
		</van-list>
		</div>
	</div>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import { showFailToast } from 'vant';

export default {
	name: 'MobileExamWrong',
	mixins: [baseMixin],
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	data() {
		return {
			statusTabs: [
				{ key: 'pending', label: '待重做' },
				{ key: 'mastered', label: '已掌握' }
			],
			status: 'pending',
			typeId: 0,
			types: [{ id: 0, name: '全部题型' }],
			wrongs: [],
			stats: { pending: 0, mastered: 0 },
			page: { current: 0, limit: 10, total: 0 },
			loading: false,
			finished: false,
			listError: false,
			busy: false,
			exporting: false,
			// keep-alive 场景：记录本次离开要去的路径，用于 activated 里判断是否需要刷新
			leftTo: ''
		};
	},
	async mounted() {
		if (this.basic && this.basic.basicexam && this.basic.basicexam.model === 2) {
			this.$router.replace('/mobile/exam/exam');
			return;
		}
		// van-list 挂载后会自己触发一次 load，这里不重复请求
	},
	// 本页被 keep-alive 缓存：记录离开去向，返回时按需刷新
	deactivated() {
		this.leftTo = this.$route?.path || '';
	},
	activated() {
		const from = this.leftTo || '';
		this.leftTo = '';
		// 首次进入由 van-list 自己 load；只有从「答题类页面」回来才重新拉取，
		// 因为那里可能刚把某题重做完，统计与状态会变。
		if (!from) return;
		if (!/^\/mobile\/exam\/(exercise|exam|paper|mock)/.test(from)) return;
		this.resetList();
	},
	methods: {
		getData: async function () {
			if (this.finished || this.busy) {
				this.loading = false;
				return;
			}
			this.busy = true;
			this.listError = false;
			const nextPage = this.page.current + 1;
			try {
				const data = await examApi.getWrongBook({
					status: this.status,
					typeId: this.typeId,
					page: nextPage,
					limit: this.page.limit
				});
				const rows = data.data || data.wrongs || [];
				this.types = data.types && data.types.length ? data.types : this.types;
				this.stats = data.stats || this.stats;
				this.page.total = Number(data.total) || 0;
				this.page.limit = Number(data.limit) || this.page.limit;
				this.page.current = nextPage;
				this.wrongs = nextPage === 1 ? rows : this.wrongs.concat(rows);
				if (!rows.length || this.wrongs.length >= this.page.total) {
					this.finished = true;
				}
			} catch (e) {
				this.listError = true;
				if (!e?.silent) showFailToast(e?.message || '加载失败，请稍后再试');
			} finally {
				this.busy = false;
				this.loading = false;
			}
		},
		resetList: function () {
			this.wrongs = [];
			this.page.current = 0;
			this.page.total = 0;
			this.finished = false;
			this.listError = false;
			this.loading = true;
			this.getData();
		},
		switchStatus: function (key) {
			if (this.status === key) return;
			this.status = key;
			this.resetList();
		},
		switchType: function (id) {
			if (this.typeId === id) return;
			this.typeId = id;
			this.resetList();
		},
		stripOption: function (text) {
			return String(text || '').replace(/^[A-Za-z]\s*[.．、:：)）]\s*(?=\S)/, '');
		},
		displayAnswer: function (item) {
			const raw = String(item.lastAnswer || '').trim();
			if (item.isMastery) {
				const key = raw.toUpperCase();
				if (key === 'A') return '掌握';
				if (key === 'B') return '未掌握';
				return raw || '—';
			}
			if (item.isChoice && /^[A-Za-z]+$/.test(raw)) {
				return [...new Set(raw.toUpperCase().split(''))].sort().join('');
			}
			return raw;
		},
		redo: function (redo) {
			if (!redo || !redo.pointId || !redo.questionId) return;
			// redo=1：告知练习页本次是「重做」，不要回填上次作答结果
			this.$router.push({ path: `/mobile/exam/exercise/${redo.pointId}`, query: { qid: redo.questionId, redo: 1 } });
		},
		exportDocx: async function () {
			if (this.exporting) return;
			this.exporting = true;
			try {
				const blob = await examApi.exportWrongBook({ status: this.status, typeId: this.typeId });
				const url = window.URL.createObjectURL(new Blob([blob]));
				const link = document.createElement('a');
				link.href = url;
				link.download = `错题本-${new Date().toISOString().slice(0, 10)}.docx`;
				document.body.appendChild(link);
				link.click();
				document.body.removeChild(link);
				window.URL.revokeObjectURL(url);
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '导出失败，请稍后再试');
			} finally {
				this.exporting = false;
			}
		}
	}
};
</script>

<style scoped>
.wrongPage {
	position: relative;
	z-index: 1;
	min-height: 100vh;
	background: #f7f8fa;
	padding-bottom: 24px;
}

/* 外层 page-container 已有 10px 内边距，卡片不再叠加上边距 */
.headCard {
	background: #fff;
	margin: 0 10px 10px;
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
	gap: 20px;
	margin-top: 8px;
	font-size: 14px;
	color: #646566;
}

.headStats b {
	color: #02756e;
	font-size: 16px;
	margin-left: 2px;
}

.headTip {
	font-size: 12px;
	color: #969799;
	line-height: 1.6;
	margin: 8px 0 10px;
}

.exportLink {
	border: none;
	background: none;
	padding: 0;
	font-size: 13px;
	color: #02756e;
	text-decoration: underline;
}

.statusTabs {
	display: flex;
	gap: 8px;
	padding: 0 10px 8px;
}

.statusTab {
	border: 1px solid #ebedf0;
	background: #fff;
	color: #646566;
	font-size: 14px;
	padding: 6px 16px;
	border-radius: 16px;
}

.statusTab.on {
	background: #02756e;
	border-color: #02756e;
	color: #fff;
}

.typeBar {
	display: flex;
	gap: 8px;
	overflow-x: auto;
	padding: 0 10px 10px;
	-webkit-overflow-scrolling: touch;
	scrollbar-width: none;
}

.typeBar::-webkit-scrollbar {
	display: none;
}

.typeTab {
	flex: none;
	border: none;
	background: #fff;
	color: #646566;
	font-size: 13px;
	padding: 6px 12px;
	border-radius: 14px;
}

.typeTab.on {
	background: rgba(2, 117, 110, 0.1);
	color: #02756e;
	font-weight: 600;
}

.wrongCard {
	background: #fff;
	border-radius: 10px;
	margin: 0 10px 10px;
	padding: 12px;
}

.cardTop {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 8px;
}

.tags {
	display: flex;
	align-items: center;
	gap: 8px;
	flex-wrap: wrap;
	min-width: 0;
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

.pointTag {
	font-size: 12px;
	color: #969799;
	overflow: hidden;
	text-overflow: ellipsis;
	white-space: nowrap;
	max-width: 180px;
}

.stateTag {
	flex: none;
	font-size: 12px;
	padding: 2px 8px;
	border-radius: 10px;
}

.stateTag.ok {
	color: #02756e;
	background: rgba(2, 117, 110, 0.1);
}

.stateTag.bad {
	color: #ee0a24;
	background: rgba(238, 10, 36, 0.1);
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
	padding: 8px 10px;
	font-size: 14px;
	line-height: 1.6;
}

.optRow.correct {
	border-color: #02756e;
	background: rgba(2, 117, 110, 0.06);
}

.optLetter {
	flex: none;
	font-weight: 600;
	color: #969799;
	min-width: 16px;
}

.optRow.correct .optLetter {
	color: #02756e;
}

.optText {
	flex: 1;
	word-break: break-word;
}

.answerBox {
	margin-top: 10px;
	display: flex;
	flex-direction: column;
	gap: 4px;
	font-size: 14px;
	color: #646566;
}

.answerLine {
	display: flex;
	gap: 10px;
	align-items: baseline;
}

.answerLine span {
	flex: none;
	color: #969799;
	font-size: 13px;
}

.answerLine b.mine {
	color: #ee0a24;
	word-break: break-word;
}

.answerLine b.right {
	color: #02756e;
	word-break: break-word;
}

.answerLine.tip b {
	color: #969799;
	font-weight: 400;
	line-height: 1.6;
}

.explainBox {
	margin-top: 10px;
	background: #f7f8fa;
	border-radius: 6px;
	padding: 8px 10px;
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

.cardFoot {
	display: flex;
	align-items: center;
	justify-content: space-between;
	margin-top: 12px;
	padding-top: 10px;
	border-top: 1px dashed #ebedf0;
}

.footMeta {
	font-size: 12px;
	color: #969799;
}

.redoBtn {
	border: 1px solid #02756e;
	background: #fff;
	color: #02756e;
	font-size: 13px;
	padding: 5px 12px;
	border-radius: 14px;
}
</style>
