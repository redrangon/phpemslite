<template>
	<div class="peWatermark" :style="layerStyle"></div>
</template>
<script>
/**
 * 自绘水印层（替代 lay-watermark）
 * 用法：放在一个 position:relative 的容器内，组件自身 absolute 铺满，pointer-events:none
 */
export default {
	name: 'peWatermark',
	props: {
		content: { type: String, default: '' },
		color: { type: String, default: 'rgba(0, 0, 0, 0.12)' },
		fontSize: { type: [String, Number], default: 16 },
		rotate: { type: [String, Number], default: 15 },
		gapX: { type: Number, default: 0 },
		gapY: { type: Number, default: 0 }
	},
	data() {
		return {
			dataUrl: ''
		};
	},
	computed: {
		layerStyle() {
			if (!this.dataUrl) return { display: 'none' };
			return {
				backgroundImage: `url(${this.dataUrl})`,
				backgroundRepeat: 'repeat'
			};
		}
	},
	watch: {
		content() {
			this.draw();
		},
		color() {
			this.draw();
		},
		fontSize() {
			this.draw();
		},
		rotate() {
			this.draw();
		}
	},
	mounted() {
		this.draw();
	},
	methods: {
		/**
		 * 后台 color picker 只能存 #rrggbb，直接当填充色会画成不透明实心块；
		 * 这里对 hex 自动补 alpha（rgba()/具名色尊重原值），水印才是淡底纹。
		 */
		resolveColor(color) {
			if (!color) return 'rgba(0, 0, 0, 0.12)';
			const hex = String(color).trim();
			const m = /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(hex);
			if (!m) return hex;
			let h = m[1];
			if (h.length === 3) {
				h = h
					.split('')
					.map((c) => c + c)
					.join('');
			}
			const r = parseInt(h.slice(0, 2), 16);
			const g = parseInt(h.slice(2, 4), 16);
			const b = parseInt(h.slice(4, 6), 16);
			return `rgba(${r}, ${g}, ${b}, 0.12)`;
		},
		draw() {
			if (!this.content) {
				this.dataUrl = '';
				return;
			}
			const size = Number(this.fontSize) || 16;
			const rad = (Number(this.rotate) || 0) * (Math.PI / 180);
			const textW = this.measure(this.content, size);
			const boxW = Math.max(textW + 80 + this.gapX, 160);
			const boxH = Math.max(size * 3 + this.gapY, 80);
			const canvas = document.createElement('canvas');
			const ratio = window.devicePixelRatio || 1;
			canvas.width = boxW * ratio;
			canvas.height = boxH * ratio;
			const ctx = canvas.getContext('2d');
			ctx.scale(ratio, ratio);
			ctx.font = `${size}px -apple-system, "Microsoft YaHei", sans-serif`;
			ctx.fillStyle = this.resolveColor(this.color);
			ctx.textAlign = 'center';
			ctx.textBaseline = 'middle';
			ctx.translate(boxW / 2, boxH / 2);
			ctx.rotate(-rad);
			ctx.fillText(this.content, 0, 0);
			this.dataUrl = canvas.toDataURL('image/png');
		},
		measure(text, size) {
			const canvas = document.createElement('canvas');
			const ctx = canvas.getContext('2d');
			ctx.font = `${size}px -apple-system, "Microsoft YaHei", sans-serif`;
			return ctx.measureText(text).width;
		}
	}
};
</script>
<style scoped>
.peWatermark {
	position: absolute;
	inset: 0;
	pointer-events: none;
	z-index: 0;
	background-position: 0 0;
}
</style>