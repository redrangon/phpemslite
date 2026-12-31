<template>
	<div class="scBlock scDivider"><hr /></div>
</template>

<script>
export default {
	name: 'DividerBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scDivider hr {
	border: none;
	border-top: 1px solid var(--sc-border);
	margin: 4px 0;
}
</style>