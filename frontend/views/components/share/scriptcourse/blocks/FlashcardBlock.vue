<template>
	<div class="scBlock scFlashcard">
		<div class="scFlashInner" :class="{ 'is-flipped': flipped }" role="button" tabindex="0"
			:aria-pressed="flipped ? 'true' : 'false'" @click="toggle" @keydown.enter.prevent="toggle"
			@keydown.space.prevent="toggle">
			<div class="scFlashFace scFlashFront">
				<span class="scFlashLabel">正面</span>
				<span class="scFlashText">{{ block.front }}</span>
				<span v-if="block.hint" class="scFlashHint">提示：{{ block.hint }}</span>
				<span class="scFlashTip">点击翻面</span>
			</div>
			<div class="scFlashFace scFlashBack">
				<span class="scFlashLabel">背面</span>
				<span class="scFlashText">{{ block.back }}</span>
				<span class="scFlashTip">点击翻回</span>
			</div>
		</div>
	</div>
</template>

<script>
export default {
	name: 'FlashcardBlock',
	props: {
		block: { type: Object, required: true },
	},
	data() {
		return { flipped: false };
	},
	watch: {
		block() {
			this.flipped = false;
		},
	},
	methods: {
		toggle() {
			this.flipped = !this.flipped;
		},
	},
};
</script>

<style>
.scFlashcard { perspective: 1200px; }
.scFlashInner {
	display: grid;
	grid-template-areas: "face";
	width: 100%;
	cursor: pointer;
	user-select: none;
}
.scFlashInner:focus-visible {
	outline: 2px solid var(--sc-primary);
	outline-offset: 2px;
	border-radius: var(--sc-radius);
}
.scFlashFace {
	grid-area: face;
	display: flex;
	flex-direction: column;
	gap: 6px;
	min-height: 150px;
	padding: 16px 18px;
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	background: var(--sc-bg-soft);
	text-align: left;
	transition: opacity 0.22s ease;
}
.scFlashInner .scFlashBack { visibility: hidden; opacity: 0; }
.scFlashInner.is-flipped .scFlashFront { visibility: hidden; opacity: 0; }
.scFlashInner.is-flipped .scFlashBack { visibility: visible; opacity: 1; }
.scFlashBack {
	background: var(--sc-primary-soft);
	border-color: #bfe0dc;
}
.scFlashLabel { font-size: 11px; color: var(--sc-text-weak); }
.scFlashText { font-size: 15px; white-space: pre-wrap; }
.scFlashHint { font-size: 12px; color: #e6a23c; }
.scFlashTip {
	margin-top: auto;
	font-size: 11px;
	color: var(--sc-text-weak);
}
@media (max-width: 768px) {
	.scFlashFace { min-height: 170px; }
}
</style>