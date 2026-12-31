<template>
	<a class="scBlock scAttach" :href="block.src" target="_blank" rel="noopener noreferrer">
		<span class="scAttachIcon">↓</span>
		<span class="scAttachBody">
			<span class="scAttachTitle">{{ block.title }}</span>
			<span v-if="block.description" class="scAttachDesc">{{ block.description }}</span>
		</span>
	</a>
</template>

<script>
export default {
	name: 'AttachmentBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scAttach {
	display: flex;
	gap: 12px;
	align-items: center;
	padding: 12px 14px;
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	text-decoration: none;
	color: var(--sc-text);
	background: var(--sc-bg-soft);
}
.scAttach:hover { border-color: var(--sc-primary); }
.scAttachIcon {
	flex: none;
	width: 32px;
	height: 32px;
	border-radius: 50%;
	background: var(--sc-primary-soft);
	color: var(--sc-primary);
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 15px;
}
.scAttachBody { display: flex; flex-direction: column; min-width: 0; }
.scAttachTitle { font-weight: 600; font-size: 14px; }
.scAttachDesc { font-size: 12px; color: var(--sc-text-weak); }
</style>