<template>
	<div class="scBlock scQuiz" :class="{ 'is-done': !!result }">
		<div class="scQuizHead">
			<span class="scQuizBadge">{{ block.multiple ? '多选' : '单选' }}</span>
			<span class="scQuizQuestion">{{ block.question }}</span>
		</div>

		<div class="scQuizOptions">
			<button v-for="opt in block.optionItems" :key="opt.id" type="button" class="scQuizOption"
				:class="optionClass(opt)" :disabled="!!result" @click="pick(opt)">
				<span class="scQuizNo">{{ opt.no }}</span>
				<span class="scQuizText">{{ opt.text }}</span>
			</button>
		</div>

		<div class="scQuizActions">
			<button v-if="!result" type="button" class="scBtn primary" :disabled="!canSubmit || submitting"
				@click="submit">
				{{ submitting ? '提交中…' : '提交答案' }}
			</button>
			<button v-else type="button" class="scBtn" @click="$emit('retry', block.id)">重新作答</button>
			<span v-if="!result && block.multiple" class="scHint">可多选，选好后提交</span>
		</div>

		<div v-if="result" class="scQuizResult" :class="result.correct ? 'is-right' : 'is-wrong'">
			<div class="scQuizVerdict">{{ result.correct ? '回答正确' : '回答错误' }}</div>
			<div v-if="result.explanation" class="scQuizExplanation">{{ result.explanation }}</div>
		</div>
	</div>
</template>

<script>
export default {
	name: 'QuizBlock',
	props: {
		block: { type: Object, required: true },
		result: { type: Object, default: null },
		submitting: { type: Boolean, default: false },
	},
	emits: ['submit', 'retry'],
	data() {
		return { selected: [] };
	},
	computed: {
		canSubmit() {
			return this.selected.length > 0;
		},
		/**
		 * 有判题结果时高亮：正确项标绿、错选项标红。
		 * 学员端 optionItems 不带 correct 字段（答案已裁剪），正确项靠判题返回的 correctIds，
		 * 预览模式则由父组件从 optionItems 的 correct 推出来一起传进来。
		 */
		optionClass() {
			return (opt) => {
				const picked = this.selected.includes(opt.id);
				const classes = { 'is-picked': picked && !this.result };
				if (this.result) {
					const correctIds = this.result.correctIds || [];
					if (correctIds.includes(opt.id)) classes['is-right'] = true;
					else if (picked) classes['is-wrong'] = true;
				}
				return classes;
			};
		},
	},
	watch: {
		block(newBlock, oldBlock) {
			if (!oldBlock || newBlock.id !== oldBlock.id) {
				this.selected = [];
			}
		},
	},
	methods: {
		pick(opt) {
			if (this.result) return;
			if (this.block.multiple) {
				const i = this.selected.indexOf(opt.id);
				if (i >= 0) this.selected.splice(i, 1);
				else this.selected.push(opt.id);
			} else {
				this.selected = [opt.id];
			}
		},
		submit() {
			if (!this.canSubmit) return;
			const value = this.block.multiple ? [...this.selected] : this.selected[0];
			this.$emit('submit', { blockId: this.block.id, value });
		},
	},
};
</script>

<style>
.scQuiz {
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	padding: 14px 16px;
	background: #fff;
}
.scQuizOptions {
	display: flex;
	flex-direction: column;
	gap: 8px;
}
.scQuizOption {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	width: 100%;
	text-align: left;
	padding: 9px 12px;
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	background: #fff;
	cursor: pointer;
	font-size: 14px;
	color: var(--sc-text);
	transition: border-color 0.15s, background 0.15s;
}
.scQuizOption:hover:not(:disabled) { border-color: var(--sc-primary); }
.scQuizOption:disabled { cursor: default; }
.scQuizNo {
	flex: none;
	width: 20px;
	height: 20px;
	border-radius: 50%;
	border: 1px solid var(--sc-border);
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 12px;
	color: var(--sc-text-weak);
	margin-top: 1px;
}
.scQuizText { min-width: 0; }
.scQuizOption.is-picked {
	border-color: var(--sc-primary);
	background: var(--sc-primary-soft);
}
.scQuizOption.is-picked .scQuizNo {
	border-color: var(--sc-primary);
	background: var(--sc-primary);
	color: #fff;
}
.scQuizOption.is-right {
	border-color: #67c23a;
	background: #f0f9eb;
}
.scQuizOption.is-right .scQuizNo { border-color: #67c23a; color: #67c23a; }
.scQuizOption.is-wrong {
	border-color: #f56c6c;
	background: #fef0f0;
}
.scQuizOption.is-wrong .scQuizNo { border-color: #f56c6c; color: #f56c6c; }
.scQuizActions {
	margin-top: 12px;
	display: flex;
	align-items: center;
	gap: 10px;
	flex-wrap: wrap;
}
.scHint { font-size: 12px; color: var(--sc-text-weak); }
@media (max-width: 768px) {
	.scQuiz { padding: 12px; }
}
</style>