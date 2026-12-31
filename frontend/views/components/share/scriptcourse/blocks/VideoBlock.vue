<template>
	<div class="scBlock scMedia">
		<div v-if="block.title" class="scMediaTitle">{{ block.title }}</div>
		<video :src="block.src" :poster="block.poster || undefined" controls preload="metadata" playsinline
			class="scVideo"></video>
	</div>
</template>

<script>
export default {
	name: 'VideoBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scVideo { width: 100%; border-radius: var(--sc-radius); }
</style>