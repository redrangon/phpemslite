<template>
	<div class="scBlock scMedia">
		<div v-if="block.title" class="scMediaTitle">{{ block.title }}</div>
		<audio :src="block.src" controls preload="metadata" class="scAudio"></audio>
		<details v-if="block.transcript" class="scTranscript">
			<summary>文字稿</summary>
			<div class="scTranscriptBody">{{ block.transcript }}</div>
		</details>
	</div>
</template>

<script>
export default {
	name: 'AudioBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scAudio { width: 100%; max-width: 560px; border-radius: var(--sc-radius); }
.scTranscript {
	margin-top: 8px;
	font-size: 13px;
	color: var(--sc-text-weak);
}
.scTranscript summary { cursor: pointer; }
.scTranscriptBody {
	margin-top: 6px;
	padding: 10px 12px;
	background: var(--sc-bg-soft);
	border-radius: var(--sc-radius);
	white-space: pre-wrap;
}
</style>