<template>
	<div class="w-full">
        <van-nav-bar fixed left-arrow placeholder title="全部试题" @click-left="$router.back()" />
        <div class="card-container qb">
	        <div class="qb-head">
		        <van-search v-model="keyword" show-action shape="round" placeholder="输入题干关键字" @search="resetSearch" @clear="resetSearch">
			        <template #action>
				        <van-button size="small" plain type="primary" class="qb-filter-btn" @click="openFilter">
					        筛选
					        <span v-if="chips.length" class="qb-filter-count">{{ chips.length }}</span>
				        </van-button>
			        </template>
		        </van-search>
		        <div v-if="chips.length" class="qb-chips">
			        <van-tag v-for="chip in chips" :key="chip.key" closeable size="medium" type="primary" plain class="qb-chip" @close="clearChip(chip.key)">
				        {{ chip.text }}
			        </van-tag>
		        </div>
	        </div>

	        <van-list v-model:loading="loading" :finished="finished" :finished-text="list.length ? '没有更多了' : ''" @load="getData">
		        <div v-for="item in list" :key="item.questionid" class="qb-card" @click="openDetail(item)">
			        <div class="qb-card-top">
				        <div class="qb-tags">
					        <van-tag plain type="primary">{{ typeName(item.questiontype) }}</van-tag>
					        <van-tag plain type="success">{{ levelName(item) }}</van-tag>
					        <van-tag v-if="Number(item.questionisparent) === 1" plain type="warning">题帽题</van-tag>
				        </div>
				        <span class="qb-id">#{{ item.questionid }}</span>
			        </div>
			        <div class="qb-text">{{ plainText(item.question) }}</div>
			        <div class="qb-more">查看答案与解析 →</div>
		        </div>
		        <van-empty v-if="!loading && !list.length" description="没有找到符合条件的试题" />
	        </van-list>
        </div>

	    <!-- 筛选 -->
	    <van-popup v-model:show="showFilter" position="bottom" round :style="{ maxHeight: '85%' }" @closed="onFilterClosed">
		    <div class="filter-wrap">
			    <div class="filter-head">
				    <span>筛选条件</span>
				    <van-icon name="cross" class="filter-close" @click="showFilter = false" />
			    </div>
			    <div class="filter-body">
				    <div class="filter-group">
					    <div class="filter-group-head">
						    <span>章节</span>
						    <button type="button" class="filter-all" @click="toggleAllSections">{{ allSectionsChecked ? '取消全选' : '全选' }}</button>
					    </div>
					    <van-checkbox-group v-model="draft.sections" direction="horizontal" class="filter-grid" @change="onSectionsChange">
						    <van-checkbox v-for="section in sections" :key="section.sectionid" :name="Number(section.sectionid)" shape="square">{{ section.section }}</van-checkbox>
					    </van-checkbox-group>
					    <div v-if="!sections.length" class="filter-empty">该考场暂无章节。</div>
				    </div>
				    <div v-for="group in pointGroups" :key="group.sectionid" class="filter-group">
					    <div class="filter-group-head">
						    <span>{{ group.section }} · 知识点</span>
						    <button type="button" class="filter-all" @click="toggleGroupPoints(group)">{{ groupAllChecked(group) ? '取消全选' : '全选' }}</button>
					    </div>
					    <van-checkbox-group v-model="draft.points" direction="horizontal" class="filter-grid">
						    <van-checkbox v-for="point in group.points" :key="point.pointid" :name="Number(point.pointid)" shape="square">{{ point.point }}</van-checkbox>
					    </van-checkbox-group>
				    </div>
				    <div v-if="sections.length && !pointGroups.length" class="filter-empty">该考场暂无知识点。</div>

				    <div class="filter-group">
					    <div class="filter-group-head"><span>题型</span></div>
					    <van-radio-group v-model="draft.questiontype" direction="horizontal" class="filter-grid">
						    <van-radio :name="0">不限</van-radio>
						    <van-radio v-for="(type, id) in questionTypes" :key="id" :name="Number(id)">{{ type.questype }}</van-radio>
					    </van-radio-group>
				    </div>
				    <div class="filter-group">
					    <div class="filter-group-head"><span>难度</span></div>
					    <van-radio-group v-model="draft.questionlevel" direction="horizontal" class="filter-grid">
						    <van-radio :name="0">不限</van-radio>
						    <van-radio :name="1">简单</van-radio>
						    <van-radio :name="2">中等</van-radio>
						    <van-radio :name="3">困难</van-radio>
					    </van-radio-group>
				    </div>
				    <div class="filter-group">
					    <div class="filter-group-head"><span>形式</span></div>
					    <van-radio-group v-model="draft.questionisparent" direction="horizontal" class="filter-grid">
						    <van-radio :name="0">不限</van-radio>
						    <van-radio :name="1">普通题</van-radio>
						    <van-radio :name="2">题帽题</van-radio>
					    </van-radio-group>
				    </div>
			    </div>
			    <div class="filter-foot">
				    <van-button block plain type="primary" @click="resetDraft">重置</van-button>
				    <van-button block type="primary" @click="applyFilter">确定</van-button>
			    </div>
		    </div>
	    </van-popup>

	    <!-- 试题详情 -->
	    <van-popup v-model:show="showDetail" position="bottom" round closeable :style="{ height: '85%' }">
		    <div class="detail-wrap">
			    <div class="detail-title">试题详情</div>
			    <div class="detail-body">
				    <van-loading v-if="detailLoading" class="detail-loading" vertical>加载中…</van-loading>
				    <template v-else>
					    <div v-if="detailMaterial" class="detail-material" v-html="detailMaterial"></div>
					    <div v-for="(item, index) in detailItems" :key="item.questionid" class="detail-item">
						    <div v-if="detailItems.length > 1" class="detail-child-title">第 {{ index + 1 }} 题 · {{ typeName(item.questiontype) }}</div>
						    <div v-else class="qb-tags">
							    <van-tag plain type="primary">{{ typeName(item.questiontype) }}</van-tag>
							    <van-tag plain type="success">{{ levelName(item) }}</van-tag>
							    <van-tag v-if="Number(item.questionisparent) === 1" plain type="warning">题帽题</van-tag>
						    </div>
						    <div class="qText" v-html="item.question"></div>
						    <div v-if="optionsOf(item).length" class="options">
							    <div v-for="option in optionsOf(item)" :key="option.letter" :class="['option', { correct: isCorrect(item, option.letter) }]">
								    <b>{{ option.letter }}.</b>
								    <span v-if="item.questionselecttype === 1" v-html="option.html"></span>
								    <span v-else>{{ option.text }}</span>
							    </div>
						    </div>
						    <div class="answer">
							    <b>{{ isObjective(item) ? '正确答案' : '参考答案' }}：</b>{{ answerText(item) }}
						    </div>
						    <div v-if="item.questiondescribe" class="describe" v-html="item.questiondescribe"></div>
					    </div>
				    </template>
			    </div>
		    </div>
	    </van-popup>
    </div>
</template>
<script>
	import examApi from '@/framework/api/exam.js';
	import baseMixin from '@/framework/mixins/baseMixin.js';
	import { showFailToast } from 'vant';
	import { describeError } from '@/framework/http';

	const emptyDraft = () => ({ sections: [], points: [], questiontype: 0, questionlevel: 0, questionisparent: 0 });

	export default {
	name: 'MobileExamQuestion',
		mixins: [baseMixin],
		data() {
			return {
				keyword: '',
				search: { questiontype: 0, questionlevel: 0, questionisparent: 0 },
				filters: { sections: [], points: [] },
				draft: emptyDraft(),
				sections: [],
				pointsMap: {},
				questionTypes: {},
				page: { current: 1, total: 0 },
				limit: 20,
				list: [],
				loading: false,
				busy: false,
				finished: false,
				showFilter: false,
				showDetail: false,
				detailLoading: false,
				detail: {},
				levels: { 1: '简单', 2: '中等', 3: '困难' },
				selectors: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('')
			};
		},
		computed: {
			chips() {
				const items = [];
				if (this.filters.sections.length) {
					items.push({ key: 'sections', text: '章节：' + this.filters.sections.map((id) => this.sectionName(id)).join('、') });
				}
				if (this.filters.points.length) {
					items.push({ key: 'points', text: '知识点：' + this.filters.points.map((id) => this.pointName(id)).join('、') });
				}
				if (this.search.questiontype) items.push({ key: 'questiontype', text: '题型：' + this.typeName(this.search.questiontype) });
				if (this.search.questionlevel) items.push({ key: 'questionlevel', text: '难度：' + (this.levels[this.search.questionlevel] || '-') });
				if (this.search.questionisparent) {
					items.push({ key: 'questionisparent', text: '形式：' + (this.search.questionisparent === 2 ? '题帽题' : '普通题') });
				}
				return items;
			},
			pointGroups() {
				const visible = this.draft.sections.length
					? this.sections.filter((section) => this.draft.sections.includes(Number(section.sectionid)))
					: this.sections;
				return visible.map((section) => ({
					sectionid: Number(section.sectionid),
					section: section.section,
					points: (this.pointsMap[section.sectionid] || []).map((point) => ({ pointid: Number(point.pointid), point: point.point }))
				})).filter((group) => group.points.length);
			},
			allSectionsChecked() {
				return this.sections.length > 0 && this.draft.sections.length === this.sections.length;
			},
			detailMaterial() {
				return Number(this.detail.questionisparent) === 1 ? this.detail.question : '';
			},
			detailItems() {
				if (Number(this.detail.questionisparent) === 1) return this.detail.data || [];
				return this.detail.questionid ? [this.detail] : [];
			}
		},
		async mounted() {
			this.questionTypes = await examApi.getQuestionTypes();
			await this.getSections();
		},
		methods: {
			getSections: async function () {
				try {
					const data = await examApi.getSectionPoint();
					this.sections = data.sections || [];
					this.pointsMap = data.points || {};
				} catch (e) {
					this.sections = [];
					this.pointsMap = {};
				}
			},
			getData: async function () {
				// van-list 触发时已把 loading 置为 true，这里不能再用 loading 做重入判断
				if (this.finished || this.busy) return;
				this.busy = true;
				this.loading = true;
				try {
					const data = await examApi.getQuestionList({
						page: this.page.current,
						limit: this.limit,
						search: this.buildSearch()
					});
					const rows = data.data || [];
					this.page.total = Number(data.total) || 0;
					this.list = this.list.concat(rows);
					this.page.current = Number(data.page || this.page.current) + 1;
					this.finished = !rows.length || this.list.length >= this.page.total;
				} catch (e) {
					// 失败就停住列表，避免 van-list 反复重试；用户改条件或下拉会重新开始
					this.finished = true;
					if (!e?.silent) showFailToast(describeError(e, '试题加载失败'));
				} finally {
					this.busy = false;
					this.loading = false;
				}
			},
			buildSearch: function () {
				const search = {
					keyword: this.keyword.trim(),
					questiontype: this.search.questiontype,
					questionlevel: this.search.questionlevel,
					questionisparent: this.search.questionisparent
				};
				if (this.filters.sections.length) search.sections = this.filters.sections.slice();
				if (this.filters.points.length) search.points = this.filters.points.slice();
				return search;
			},
			resetSearch: function () {
				this.list = [];
				this.finished = false;
				this.page.current = 1;
				this.page.total = 0;
				this.getData();
			},
			openFilter: function () {
				this.draft = {
					sections: this.filters.sections.slice(),
					points: this.filters.points.slice(),
					questiontype: this.search.questiontype,
					questionlevel: this.search.questionlevel,
					questionisparent: this.search.questionisparent
				};
				this.showFilter = true;
			},
			onFilterClosed: function () {
				this.draft = emptyDraft();
			},
			onSectionsChange: function () {
				const allowed = [];
				this.pointGroups.forEach((group) => group.points.forEach((point) => allowed.push(point.pointid)));
				this.draft.points = this.draft.points.filter((id) => allowed.includes(id));
			},
			toggleAllSections: function () {
				this.draft.sections = this.allSectionsChecked
					? []
					: this.sections.map((section) => Number(section.sectionid));
				this.onSectionsChange();
			},
			groupAllChecked: function (group) {
				if (!group.points.length) return false;
				return group.points.every((point) => this.draft.points.includes(point.pointid));
			},
			toggleGroupPoints: function (group) {
				const ids = group.points.map((point) => point.pointid);
				if (this.groupAllChecked(group)) {
					this.draft.points = this.draft.points.filter((id) => !ids.includes(id));
				} else {
					this.draft.points = Array.from(new Set(this.draft.points.concat(ids)));
				}
			},
			resetDraft: function () {
				this.draft = emptyDraft();
			},
			applyFilter: function () {
				this.filters = { sections: this.draft.sections.slice(), points: this.draft.points.slice() };
				this.search = {
					questiontype: this.draft.questiontype || 0,
					questionlevel: this.draft.questionlevel || 0,
					questionisparent: this.draft.questionisparent || 0
				};
				this.showFilter = false;
				this.resetSearch();
			},
			clearChip: function (key) {
				if (key === 'sections') this.filters.sections = [];
				else if (key === 'points') this.filters.points = [];
				else this.search[key] = 0;
				this.resetSearch();
			},
			sectionName: function (id) {
				const hit = this.sections.find((section) => Number(section.sectionid) === Number(id));
				return hit ? hit.section : String(id);
			},
			pointName: function (id) {
				const all = Object.values(this.pointsMap).flat();
				const hit = all.find((point) => Number(point.pointid) === Number(id));
				return hit ? hit.point : String(id);
			},
			typeName: function (typeId) {
				const hit = this.questionTypes[Number(typeId)];
				return hit ? hit.questype : '题型 ' + typeId;
			},
			levelName: function (question) {
				return question?.levelName || this.levels[question?.questionlevel] || '';
			},
			plainText: function (html) {
				if (!html) return '';
				const doc = new DOMParser().parseFromString(String(html), 'text/html');
				return (doc.body.textContent || '').replace(/\s+/g, ' ').trim();
			},
			strippedOption: function (value) {
				// 选项文本/HTML 里常自带「A.」前缀，模板已经单独渲染字母列，这里去掉重复的字母
				return String(value ?? '').replace(/^\s*[A-Za-z]\s*[.、．:：)）]\s*/, '');
			},
			optionsOf: function (question) {
				const items = [];
				const htmlList = Array.isArray(question?.questionhtml) ? question.questionhtml : [];
				htmlList.forEach((html, index) => {
					const raw = String(html ?? '').trim();
					const cleanHtml = this.strippedOption(raw);
					const text = this.strippedOption(this.plainText(raw));
					// 纯图片选项没有文本，不能因为 text 为空就丢掉
					if (!text && !cleanHtml) return;
					items.push({ letter: this.selectors[index] || '', html: cleanHtml, text });
				});
				if (items.length) return items;
				// 回退：questionhtml 缺失时解析 questionselect 文本里的 A./A、/A：前缀
				const raw = question?.questionselect ? String(question.questionselect).split('\n') : [];
				raw.forEach((line, index) => {
					const text = line.trim();
					if (!text) return;
					const matched = text.match(/^([A-Za-z])\s*[.、．:：)]\s*(.*)$/);
					items.push({
						letter: (matched ? matched[1] : this.selectors[index] || '').toUpperCase(),
						html: '',
						text: matched ? matched[2].trim() : text
					});
				});
				return items;
			},
			answerText: function (question) {
				const raw = String(question?.questionanswer ?? '').trim();
				if (!raw) return '—';
				// 题库里多选答案存在 DB/CB 这种非升序录入，纯字母答案统一按 ABCD 排序后再展示
				if (this.isObjective(question)) {
					const compact = raw.replace(/\s+/g, '');
					const letters = compact.toUpperCase().replace(/[^A-Z]/g, '');
					if (letters && letters.length === compact.length) {
						return letters.split('').filter((v, i, arr) => arr.indexOf(v) === i).sort().join('');
					}
				}
				return raw;
			},
			isCorrect: function (question, letter) {
				const answer = String(question?.questionanswer || '').toUpperCase().replace(/[^A-Z]/g, '');
				return letter !== '' && answer.includes(letter);
			},
			isObjective: function (question) {
				const type = this.questionTypes[Number(question?.questiontype)] || {};
				if (Number(type.questsort) === 1) return false;
				return [1, 2, 3, 4].includes(Number(type.questchoice));
			},
			openDetail: async function (row) {
				this.detail = {};
				this.detailLoading = true;
				this.showDetail = true;
				try {
					this.detail = await examApi.getQuestionDetail(row.questionid);
				} catch (e) {
					this.showDetail = false;
					if (!e?.silent) showFailToast(describeError(e, '试题详情加载失败'));
				} finally {
					this.detailLoading = false;
				}
			}
		}
	};
</script>
<style scoped>
.qb-head {
	position: relative;
	z-index: 10;
	background: #fff;
	padding-bottom: 6px;
}
.qb-filter-btn {
	display: inline-flex;
	align-items: center;
	gap: 4px;
}
.qb-filter-count {
	min-width: 16px;
	height: 16px;
	line-height: 16px;
	padding: 0 4px;
	border-radius: 8px;
	background: #02756e;
	color: #fff;
	font-size: 11px;
	text-align: center;
}
.qb-chips {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
	padding: 0 12px 4px;
}
.qb-card {
	margin: 10px 12px;
	padding: 12px;
	background: #fff;
	border-radius: 10px;
}
.qb-card-top {
	display: flex;
	align-items: center;
	justify-content: space-between;
}
.qb-tags {
	display: flex;
	flex-wrap: wrap;
	gap: 6px;
}
.qb-id {
	font-size: 12px;
	color: #969799;
}
.qb-text {
	margin-top: 8px;
	font-size: 16px;
	line-height: 1.7;
	color: #323233;
	word-break: break-word;
}
.qb-more {
	margin-top: 8px;
	font-size: 13px;
	color: #02756e;
}
.filter-wrap {
	display: flex;
	flex-direction: column;
	max-height: 85vh;
}
.filter-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 16px;
	font-size: 17px;
	font-weight: 600;
	border-bottom: 1px solid #f2f3f5;
}
.filter-close {
	font-size: 18px;
	color: #969799;
}
.filter-body {
	flex: 1;
	overflow-y: auto;
	padding: 4px 16px 8px;
}
.filter-group {
	padding: 12px 0;
	border-bottom: 1px dashed #f2f3f5;
}
.filter-group-head {
	display: flex;
	align-items: center;
	justify-content: space-between;
	font-size: 15px;
	font-weight: 600;
	margin-bottom: 8px;
}
.filter-all {
	border: 0;
	background: transparent;
	color: #02756e;
	font-size: 13px;
	padding: 0;
}
.filter-grid {
	display: flex;
	flex-wrap: wrap;
	gap: 10px 16px;
}
.filter-grid :deep(.van-checkbox),
.filter-grid :deep(.van-radio) {
	margin-right: 0;
}
.filter-empty {
	font-size: 13px;
	color: #969799;
	padding: 4px 0;
}
.filter-foot {
	display: flex;
	gap: 12px;
	padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
	border-top: 1px solid #f2f3f5;
}
.detail-wrap {
	display: flex;
	flex-direction: column;
	height: 100%;
}
.detail-title {
	font-size: 18px;
	font-weight: 600;
	text-align: center;
	padding: 16px 0 10px;
}
.detail-body {
	flex: 1;
	overflow-y: auto;
	padding: 0 16px 30px;
}
.detail-loading {
	padding: 40px 0;
}
.detail-material {
	font-size: 16px;
	line-height: 1.8;
	margin-bottom: 10px;
}
.detail-material :deep(img),
.qText :deep(img),
.describe :deep(img) {
	max-width: 100%;
}
.detail-item {
	border-top: 1px dashed #ebedf0;
	margin-top: 12px;
	padding-top: 12px;
}
.detail-item:first-child {
	border-top: 0;
	margin-top: 0;
	padding-top: 0;
}
.detail-child-title {
	font-size: 15px;
	font-weight: 600;
	color: #02756e;
	padding-bottom: 6px;
}
.qText {
	font-size: 16px;
	line-height: 1.8;
	word-break: break-word;
}
.options {
	padding-top: 8px;
}
.option {
	font-size: 16px;
	line-height: 1.9;
	padding: 2px 0;
}
.option.correct {
	color: #02756e;
	font-weight: 600;
}
.answer {
	margin-top: 12px;
	font-size: 16px;
	color: #02756e;
	font-weight: 600;
}
.describe {
	margin-top: 10px;
	font-size: 15px;
	line-height: 1.8;
	color: #646566;
}
</style>
