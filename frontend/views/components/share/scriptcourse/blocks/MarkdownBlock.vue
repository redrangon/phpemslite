<template>
	<div class="scBlock scMarkdown" v-html="block.html"></div>
</template>

<script>
export default {
	name: 'MarkdownBlock',
	props: {
		block: { type: Object, required: true },
	},
};
</script>

<style>
.scMarkdown > :first-child { margin-top: 0; }
.scMarkdown > :last-child { margin-bottom: 0; }
.scMarkdown h1 { font-size: 22px; margin: 20px 0 12px; }
.scMarkdown h2 { font-size: 19px; margin: 18px 0 10px; }
.scMarkdown h3 { font-size: 16px; margin: 16px 0 8px; }
.scMarkdown p { margin: 10px 0; }
.scMarkdown ul,
.scMarkdown ol { padding-left: 22px; margin: 10px 0; }
.scMarkdown li { margin: 4px 0; }
.scMarkdown a { color: var(--sc-primary); text-decoration: none; }
.scMarkdown a:hover { text-decoration: underline; }
.scMarkdown blockquote {
	margin: 12px 0;
	padding: 8px 14px;
	border-left: 3px solid var(--sc-primary);
	background: var(--sc-bg-soft);
	color: var(--sc-text-weak);
}
.scMarkdown code {
	padding: 1px 5px;
	border-radius: 4px;
	background: #f2f4f7;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 13px;
}
.scMarkdown pre {
	padding: 12px 14px;
	border-radius: var(--sc-radius);
	background: #f6f8fa;
	overflow-x: auto;
}
.scMarkdown pre code { padding: 0; background: transparent; }
.scMarkdown img { max-width: 100%; border-radius: var(--sc-radius); }
@media (max-width: 768px) {
	.scMarkdown h1 { font-size: 19px; }
	.scMarkdown h2 { font-size: 17px; }
	.scMarkdown h3 { font-size: 15px; }
}
</style>