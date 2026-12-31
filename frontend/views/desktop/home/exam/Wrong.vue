<template>
	<main class="frontLayBody">
		<frontBread tail="错题本" back />
		<el-card shadow="never" class="pagecontent pagecard-white">
			<template #header>
				<div class="cardHeader">
					<span class="cardTitle">{{ basic.basic }} · 错题本</span>
					<div class="headerTools">
						<el-button size="small" :loading="exporting" @click="exportDocx">
							<el-icon style="margin-right:4px;"><Download /></el-icon>
							导出 Word
						</el-button>
					</div>
				</div>
			</template>

			<div class="wrongFilter">
				<el-radio-group v-model="status" size="small" @change="reload">
					<el-radio-button label="pending">待重做（{{ stats.pending }}）</el-radio-button>
					<el-radio-button label="mastered">已掌握（{{ stats.mastered }}）</el-radio-button>
				</el-radio-group>
				<el-select v-model="typeId" size="small" style="width:160px;" @change="reload">
					<el-option v-for="item in types" :key="item.id" :label="item.name" :value="item.id"></el-option>
				</el-select>
			</div>

			<div class="wrongList" v-if="wrongs.length > 0">
				<div v-for="(item, index) in wrongs" :key="item.answerid" class="qItem">
					<div class="qTitle">
						<span>
							第{{ (page.current - 1) * page.limit + index + 1 }}题
							【{{ item.typeName }}】
							<span class="pointName" v-if="item.pointName">{{ item.pointName }}</span>
							<span class="wrongTimes" v-if="item.wrongCount > 0">累计答错 {{ item.wrongCount }} 次</span>
						</span>
						<span class="titleRight">
							<el-tag :type="item.mastered ? 'success' : 'danger'" size="small">{{ item.statusText }}</el-tag>
							<el-button type="primary" size="small" @click="redo(item.redo)">重做本题</el-button>
						</span>
					</div>

					<div class="parentBox" v-if="item.parentContent" v-html="item.parentContent"></div>
					<div class="questionBody" v-html="item.content"></div>

					<div class="optList" v-if="item.options && item.options.length">
						<div v-for="opt in item.options" :key="opt.letter" :class="['optRow', { correct: opt.correct, mine: isMine(item, opt.letter) }]">
							<span class="optLetter">{{ opt.letter }}</span>
							<span class="optText">{{ opt.text }}</span>
							<span class="optTag" v-if="opt.correct">正确答案</span>
							<span class="optTag mineTag" v-else-if="isMine(item, opt.letter)">我的选择</span>
						</div>
					</div>

					<div class="metaLine">
						<span>我的答案：{{ item.lastAnswer || '未作答' }}</span>
						<span v-if="!item.isMastery">正确答案：{{ item.answer || '暂无' }}</span>
					</div>

					<div class="explainBox" v-if="item.explain">
						<div class="quoteLabel">试题解析</div>
						<div class="explainText" v-html="item.explain"></div>
					</div>
				</div>
			</div>
			<el-empty v-else :description="status === 'pending' ? '暂无待重做的错题' : '暂无已掌握的错题'"></el-empty>

			<div class="tablefooter" v-if="page.total > page.limit">
				<el-pagination
					v-model:current-page="page.current"
					:page-size="page.limit"
					:total="page.total"
					layout="total, prev, pager, next"
					background
					prev-text="上一页"
					next-text="下一页"
					@current-change="changePage"
				></el-pagination>
			</div>
		</el-card>
	</main>
</template>

<script>
import examApi from '@/framework/api/exam.js';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { ref } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { ElMessage } from 'element-plus';

export default {
	mixins: [baseMixin],
	setup() {
		const basic = ref({});
		basic.value = useAuthStore().basic;
		return { basic };
	},
	components: { frontBread },
	data() {
		return {
			status: 'pending',
			typeId: 0,
			types: [],
			wrongs: [],
			stats: { pending: 0, mastered: 0 },
			page: { current: 1, limit: 10, total: 0 },
			exporting: false
		};
	},
	async mounted() {
		if (this.basic && this.basic.basicexam && this.basic.basicexam.model === 2) {
			this.$router.replace('/desktop/home/exam/exam');
			return;
		}
		await this.getData();
	},
	methods: {
		getData: async function () {
			await this.execute(async () => {
				const data = await examApi.getWrongBook({
					status: this.status,
					typeId: this.typeId,
					page: this.page.current,
					limit: this.page.limit
				});
				this.types = data.types || [];
				this.wrongs = data.wrongs || [];
				this.stats = data.stats || { pending: 0, mastered: 0 };
				this.page.total = Number(data.total) || 0;
				this.page.limit = Number(data.limit) || 10;
			}, null, null);
		},
		reload: function () {
			this.page.current = 1;
			this.getData();
		},
		changePage: function () {
			this.getData();
		},
		isMine: function (item, letter) {
			return (item.lastAnswer || '').toUpperCase().indexOf(letter) > -1;
		},
		redo: function (redo) {
			if (!redo || !redo.pointId) return;
			// redo=1：告知练习页本次是「重做」，不要回填上次作答结果
			this.$router.push({
				path: `/desktop/home/exam/exercise/${redo.pointId}`,
				query: { qid: redo.questionId, redo: 1 }
			});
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
				if (!e?.silent) ElMessage.error(e?.message || '导出失败，请稍后再试');
			} finally {
				this.exporting = false;
			}
		}
	}
};
</script>

<style scoped>
.cardHeader {
	display: flex;
	align-items: center;
	justify-content: space-between;
}

.wrongFilter {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 12px;
}

.qItem {
	border-bottom: 1px dashed #ebeef5;
	padding-bottom: 16px;
	margin-bottom: 16px;
}

.qItem:last-child {
	border-bottom: none;
}

.qTitle {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 10px;
	font-size: 15px;
	line-height: 2.25;
	background: #f5f5f5;
	border-radius: 5px;
	padding: 10px 15px;
	margin-bottom: 12px;
}

.titleRight {
	display: flex;
	align-items: center;
	gap: 10px;
	flex: none;
}

.pointName {
	color: #909399;
	margin-left: 6px;
}

.wrongTimes {
	color: #f56c6c;
	margin-left: 6px;
}

.parentBox {
	font-size: 15px;
	line-height: 2;
	color: #606266;
	background: #fafafa;
	border-radius: 4px;
	padding: 8px 10px;
	margin-bottom: 8px;
}

.questionBody {
	font-size: 16px;
	line-height: 2;
	padding: 4px 5px 10px;
	word-break: break-word;
}

.optList {
	display: flex;
	flex-direction: column;
	gap: 8px;
	margin-bottom: 10px;
}

.optRow {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	border: 1px solid #ebeef5;
	border-radius: 6px;
	padding: 10px 12px;
	font-size: 15px;
	line-height: 1.7;
}

.optRow.correct {
	border-color: #1e9fff;
	background: rgba(2, 117, 110, 0.06);
}

.optRow.mine {
	border-color: #f56c6c;
	background: rgba(245, 108, 108, 0.05);
}

.optLetter {
	flex: none;
	width: 20px;
	color: #909399;
}

.optText {
	flex: 1;
	word-break: break-word;
}

.optTag {
	flex: none;
	font-size: 12px;
	color: #1e9fff;
}

.optTag.mineTag {
	color: #f56c6c;
}

.metaLine {
	display: flex;
	gap: 24px;
	font-size: 14px;
	color: #606266;
	padding: 4px 5px;
}

.quoteLabel {
	font-size: 14px;
	color: #909399;
	line-height: 2.2;
	padding-left: 8px;
	border-left: 3px solid var(--el-color-primary-light-5);
	margin: 6px 0;
}

.explainBox {
	margin-top: 10px;
}

.explainText {
	font-size: 15px;
	line-height: 1.9;
	word-break: break-word;
}

.tablefooter {
	display: flex;
	justify-content: flex-end;
	padding-top: 12px;
}
</style>