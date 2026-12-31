<template>
	<div class="scBlock scCallout" :class="'is-' + variant">
		<div class="scCalloutIcon">{{ icon }}</div>
		<div class="scCalloutBody">
			<div v-if="block.title" class="scCalloutTitle">{{ block.title }}</div>
			<div class="scCalloutContent" v-html="block.html"></div>
		</div>
	</div>
</template>

<script>
const ICONS = { info: 'i', warning: '!', success: '✓', danger: '×' };

export default {
	name: 'CalloutBlock',
	props: {
		block: { type: Object, required: true },
	},
	computed: {
		variant() {
			return ICONS[this.block.variant] ? this.block.variant : 'info';
		},
		icon() {
			return ICONS[this.variant];
		},
	},
};
</script>

<style>
.scCallout {
	display: flex;
	gap: 12px;
	padding: 12px 14px;
	border-radius: var(--sc-radius);
	border: 1px solid var(--sc-border);
	background: var(--sc-bg-soft);
}
.scCalloutIcon {
	flex: none;
	width: 20px;
	height: 20px;
	border-radius: 50%;
	display: flex;
	align-items: center;
	justify-content: center;
	font-size: 12px;
	font-weight: 700;
	color: #fff;
	background: var(--sc-text-weak);
	margin-top: 3px;
}
.scCalloutBody { min-width: 0; flex: 1; }
.scCalloutTitle { font-weight: 600; margin-bottom: 2px; }
.scCalloutContent > :first-child { margin-top: 0; }
.scCalloutContent > :last-child { margin-bottom: 0; }
.scCallout.is-info { border-color: #d3e3f5; background: #f2f7fd; }
.scCallout.is-info .scCalloutIcon { background: #409eff; }
.scCallout.is-warning { border-color: #faecd8; background: #fdf6ec; }
.scCallout.is-warning .scCalloutIcon { background: #e6a23c; }
.scCallout.is-success { border-color: #e1f3d8; background: #f0f9eb; }
.scCallout.is-success .scCalloutIcon { background: #67c23a; }
.scCallout.is-danger { border-color: #fde2e2; background: #fef0f0; }
.scCallout.is-danger .scCalloutIcon { background: #f56c6c; }
</style>