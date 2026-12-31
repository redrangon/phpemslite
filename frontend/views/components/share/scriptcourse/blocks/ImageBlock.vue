<template>
	<figure class="scBlock scFigure">
		<img v-if="!failed" :src="block.src" :alt="block.alt" loading="lazy" class="scFigureImg" @error="failed = true" />
		<div v-else class="scFigureFail">
			<span class="scFigureFailTitle">图片暂时无法加载</span>
			<span class="scFigureFailAlt">{{ block.alt }}</span>
		</div>
		<figcaption v-if="block.caption" class="scFigureCap">{{ block.caption }}</figcaption>
	</figure>
</template>

<script>
export default {
	name: 'ImageBlock',
	props: {
		block: { type: Object, required: true },
	},
	data() {
		return { failed: false };
	},
	watch: {
		block() {
			this.failed = false;
		},
	},
};
</script>

<style>
.scFigure { margin: 0; }
.scFigureImg {
	display: block;
	max-width: 100%;
	border-radius: var(--sc-radius);
	border: 1px solid var(--sc-border);
}
.scFigureFail {
	display: flex;
	flex-direction: column;
	gap: 4px;
	padding: 18px 16px;
	border: 1px dashed var(--sc-border);
	border-radius: var(--sc-radius);
	background: var(--sc-bg-soft);
}
.scFigureFailTitle { font-size: 13px; color: var(--sc-text-weak); }
.scFigureFailAlt { font-size: 13px; color: var(--sc-text); }
.scFigureCap {
	margin-top: 6px;
	font-size: 12px;
	color: var(--sc-text-weak);
	text-align: center;
}
</style>