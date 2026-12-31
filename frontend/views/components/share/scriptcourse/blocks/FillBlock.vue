<template>
	<div class="scBlock scFill" :class="{ 'is-done': !!result }">
		<div class="scQuizHead">
			<span class="scQuizBadge">填空</span>
			<span class="scQuizQuestion">{{ block.question }}</span>
		</div>

		<div class="scFillRow">
			<input v-model="value" type="text" class="scFillInput" :disabled="!!result || submitting"
				:placeholder="block.placeholder || '请输入答案'" @keyup.enter="submit" />
			<button v-if="!result" type="button" class="scBtn primary" :disabled="!canSubmit || submitting"
				@click="submit">
				{{ submitting ? '提交中…' : '提交' }}
			</button>
			<button v-else type="button" class="scBtn" @click="$emit('retry', block.id)">重新作答</button>
		</div>

		<div v-if="result" class="scQuizResult" :class="result.correct ? 'is-right' : 'is-wrong'">
			<div class="scQuizVerdict">{{ result.correct ? '回答正确' : '回答错误' }}</div>
			<div v-if="result.explanation" class="scQuizExplanation">{{ result.explanation }}</div>
		</div>
	</div>
</template>

<script>
export default {
	name: 'FillBlock',
	props: {
		block: { type: Object, required: true },
		result: { type: Object, default: null },
		submitting: { type: Boolean, default: false },
	},
	emits: ['submit', 'retry'],
	data() {
		return { value: '' };
	},
	computed: {
		canSubmit() {
			return String(this.value || '').trim() !== '';
		},
	},
	watch: {
		block() {
			this.value = '';
		},
	},
	methods: {
		submit() {
			if (!this.canSubmit || this.submitting) return;
			this.$emit('submit', { blockId: this.block.id, value: String(this.value).trim() });
		},
	},
};
</script>

<style>
.scFill {
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	padding: 14px 16px;
	background: #fff;
}
.scFillRow {
	display: flex;
	gap: 10px;
	align-items: center;
	flex-wrap: wrap;
}
.scFillInput {
	flex: 1;
	min-width: 180px;
	padding: 8px 12px;
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	font-size: 14px;
	outline: none;
}
.scFillInput:focus { border-color: var(--sc-primary); }
.scFillInput:disabled { background: var(--sc-bg-soft); }
@media (max-width: 768px) {
	.scFill { padding: 12px; }
}
</style>