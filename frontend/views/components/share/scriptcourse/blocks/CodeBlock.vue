<template>
	<div class="scBlock scCode">
		<div class="scCodeBar">
			<span class="scCodeLang">{{ block.language || 'text' }}</span>
			<button type="button" class="scCodeCopy" @click="copy">{{ copied ? '已复制' : '复制' }}</button>
		</div>
		<pre class="scCodeBody"><code>{{ block.content }}</code></pre>
	</div>
</template>

<script>
export default {
	name: 'CodeBlock',
	props: {
		block: { type: Object, required: true },
	},
	data() {
		return { copied: false };
	},
	methods: {
		async copy() {
			try {
				if (navigator.clipboard && window.isSecureContext) {
					await navigator.clipboard.writeText(this.block.content || '');
				} else {
					const helper = document.createElement('textarea');
					helper.value = this.block.content || '';
					helper.style.position = 'fixed';
					helper.style.left = '-9999px';
					document.body.appendChild(helper);
					helper.select();
					document.execCommand('copy');
					helper.remove();
				}
				this.copied = true;
				window.setTimeout(() => { this.copied = false; }, 1600);
			} catch (e) {
				this.copied = false;
			}
		},
	},
};
</script>

<style>
.scCode {
	border: 1px solid var(--sc-border);
	border-radius: var(--sc-radius);
	overflow: hidden;
}
.scCodeBar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	padding: 6px 12px;
	background: #f6f8fa;
	border-bottom: 1px solid var(--sc-border);
	font-size: 12px;
	color: var(--sc-text-weak);
}
.scCodeLang { text-transform: uppercase; letter-spacing: 0.5px; }
.scCodeCopy {
	border: none;
	background: transparent;
	color: var(--sc-primary);
	cursor: pointer;
	font-size: 12px;
	padding: 0;
}
.scCodeBody {
	margin: 0;
	padding: 12px 14px;
	overflow-x: auto;
	background: #fff;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 13px;
	line-height: 1.7;
}
@media (max-width: 768px) {
	.scCodeBody { font-size: 12px; }
}
</style>