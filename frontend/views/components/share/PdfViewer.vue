<template>
	<div class="pdfViewer">
		<div class="pdfToolbar">
			<button type="button" class="pdfBtn" :disabled="pageNum <= 1" @click="goPage(-1)">上一页</button>
			<span class="pdfPageBox">
				<input
					v-model.number="pageNum"
					class="pdfPageInput"
					type="text"
					inputmode="numeric"
					@change="goPageInput"
					@keyup.enter="goPageInput"
				/>
				<span class="pdfPageTotal">/ {{ numPages || '-' }}</span>
			</span>
			<button type="button" class="pdfBtn" :disabled="pageNum >= numPages" @click="goPage(1)">
				下一页
			</button>
			<span class="pdfSpacer"></span>
			<button type="button" class="pdfBtn" title="缩小" @click="zoom(-0.2)">－</button>
			<button type="button" class="pdfBtn" title="放大" @click="zoom(0.2)">＋</button>
			<button type="button" class="pdfBtn" :class="{ active: fitWidth }" @click="toFitWidth">
				适应宽度
			</button>
		</div>

		<div ref="stage" class="pdfStage">
			<div v-if="error" class="pdfHint pdfHintError">
				<p>{{ error }}</p>
				<a :href="src" target="_blank" rel="noopener">在新窗口打开</a>
			</div>
			<div v-else-if="loading" class="pdfHint">课件加载中…</div>
			<canvas ref="canvas" class="pdfCanvas"></canvas>
		</div>
	</div>
</template>

<script>
/**
 * 课程 PDF 预览（pdfjs-dist 4.x）
 *
 * 为什么不用 @vue-office/pdf：
 * - 它把 pdf.js 3.1.81 的显示层与 worker 内联成字符串打进主包（gzip 741KB），无法升级、无法本地化资源；
 * - 3.1.81 受 CVE-2024-4367（字体注入可执行 JS）影响，修复版本从 4.2.67 起；
 * - cmaps 默认指向 unpkg CDN，内网/断网环境中文 PDF 会缺字或直接报错。
 *
 * 本组件的约定：
 * - 静态资源（worker / cmaps / standard_fonts）放在 public/assets/pdfjs/，由 scripts/copy-pdfjs-assets.mjs 同步；
 * - 支持两种来源：同源私有 key（走会话 cookie，withCredentials 保持默认）与 OSS 直连（跨域，需 bucket 配 CORS 且 ExposeHeaders 含 Content-Range）；
 * - 只做展示：不渲染文本层、不做表单与 XFA（课件场景用不到，省内存与体积）。
 */
import * as pdfjsLib from 'pdfjs-dist';

// 生产环境本文件被打进 public/assets 下的 chunk，相对定位即可跟着子目录部署走；
// dev 环境 import.meta.url 指向源码路径，故显式指向工程下的静态资源目录。
// 用变量中转一次，避免 vite 把 new URL(literal, import.meta.url) 当构建期资源去解析（会出告警）。
const chunkUrl = import.meta.url;
const PDFJS_BASE = import.meta.env.DEV ? '/public/assets/pdfjs/' : new URL('./pdfjs/', chunkUrl).href;

let workerReady = false;

// 少数内置浏览器/后台标签会把 requestAnimationFrame 冻住（document.visible 但回调永不触发），
// pdf.js 画布渲染在等 rAF 调度时会永久挂起，表现就是「课件加载中…」一直不消失、canvas 全白
// （页面数据、总页数、工具条都正常，只有像素不出来）。这里开渲染前先探活一次：
// 真冻死就用 setTimeout 兜底替换，正常浏览器探活命中，什么也不改。
let rafChecked = false;
function ensureAnimationFrame() {
	if (rafChecked) return Promise.resolve();
	rafChecked = true;
	return new Promise((resolve) => {
		let fired = false;
		requestAnimationFrame(() => {
			fired = true;
			resolve();
		});
		const started = Date.now();
		const tick = () => {
			if (fired) return;
			if (Date.now() - started > 400) {
				window.requestAnimationFrame = (cb) => setTimeout(() => cb(performance.now()), 16);
				resolve();
				return;
			}
			setTimeout(tick, 50);
		};
		setTimeout(tick, 50);
	});
}

export default {
	name: 'PdfViewer',
	props: {
		// PDF 地址：同源 attach 下载地址或 OSS 直链
		src: { type: String, required: true },
		// 私有鉴权场景可传额外的请求头（当前同源 cookie 模式不需要）
		headers: { type: Object, default: null },
		withCredentials: { type: Boolean, default: false }
	},
	data() {
		return {
			loading: true,
			error: '',
			pageNum: 1,
			numPages: 0,
			scale: 1,
			fitWidth: true,
			rendering: false
		};
	},
	watch: {
		src() {
			this.reload();
		}
	},
	async mounted() {
		if (!workerReady) {
			// worker 落成 .js：服务器对 .mjs 常常没有 MIME 注册，module worker 会被浏览器拒绝
			pdfjsLib.GlobalWorkerOptions.workerSrc = `${PDFJS_BASE}pdf.worker.min.js`;
			workerReady = true;
		}
		window.addEventListener('resize', this.onResize);
		await ensureAnimationFrame();
		await this.reload();
	},
	beforeUnmount() {
		window.removeEventListener('resize', this.onResize);
		this.teardown();
	},
	methods: {
		async reload() {
			this.teardown();
			if (!this.src) {
				this.loading = false;
				this.error = '缺少 PDF 地址';
				return;
			}
			this.loading = true;
			this.error = '';
			this.pageNum = 1;
			try {
				this.pdfDoc = await this.openDocument(false);
			} catch {
				// 跨域未配 CORS 时 Range 请求会失败，退化为整包下载再试一次
				try {
					this.pdfDoc = await this.openDocument(true);
				} catch (e) {
					this.loading = false;
					this.error = this.describeError(e);
					return;
				}
			}
			this.numPages = this.pdfDoc.numPages;
			await this.renderPage();
		},
		openDocument(disableRange) {
			const options = {
				url: this.src,
				cMapUrl: `${PDFJS_BASE}cmaps/`,
				cMapPacked: true,
				standardFontDataUrl: `${PDFJS_BASE}standard_fonts/`,
				// 关掉 eval，去掉字体注入类风险的残余面（渲染略慢，课件场景可接受）
				isEvalSupported: false,
				withCredentials: this.withCredentials
			};
			if (this.headers) {
				options.httpHeaders = this.headers;
			}
			if (disableRange) {
				options.disableRange = true;
				options.disableStream = true;
			}
			return pdfjsLib.getDocument(options).promise;
		},
		async renderPage() {
			if (!this.pdfDoc || this.rendering) return;
			if (this.pageNum < 1 || this.pageNum > this.numPages) return;
			this.rendering = true;
			try {
				const page = await this.pdfDoc.getPage(this.pageNum);
				const baseViewport = page.getViewport({ scale: 1 });
				const scale = this.fitWidth ? this.fitScale(baseViewport.width) : this.scale;
				const viewport = page.getViewport({ scale });
				const canvas = this.$refs.canvas;
				const dpr = window.devicePixelRatio || 1;
				canvas.width = Math.floor(viewport.width * dpr);
				canvas.height = Math.floor(viewport.height * dpr);
				canvas.style.width = `${Math.floor(viewport.width)}px`;
				canvas.style.height = `${Math.floor(viewport.height)}px`;
				this.renderTask = page.render({
					canvasContext: canvas.getContext('2d'),
					viewport,
					transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null
				});
				await this.renderTask.promise;
				if (!this.fitWidth) {
					this.scale = scale;
				}
				this.loading = false;
			} catch (e) {
				// RenderingCancelledException 属正常取消（翻页/缩放打断），不提示
				if (e?.name !== 'RenderingCancelledException') {
					this.loading = false;
					this.error = this.describeError(e);
				}
			} finally {
				this.renderTask = null;
				this.rendering = false;
			}
		},
		fitScale(pageWidth) {
			const box = this.$refs.stage;
			if (!box) return 1;
			// clientWidth 含 padding，按实际内衬扣掉（窄屏媒体查询会改 padding，不写死 16）
			const style = window.getComputedStyle(box);
			const padding = (parseFloat(style.paddingLeft) || 0) + (parseFloat(style.paddingRight) || 0);
			const available = box.clientWidth - padding;
			if (!pageWidth || available <= 0) return 1;
			return Math.max(0.2, Math.min(3, available / pageWidth));
		},
		onResize() {
			if (this.fitWidth && !this.loading) {
				this.renderPage();
			}
		},
		zoom(delta) {
			this.fitWidth = false;
			this.scale = Math.min(3, Math.max(0.2, (this.scale || 1) + delta));
			this.renderPage();
		},
		toFitWidth() {
			this.fitWidth = true;
			this.renderPage();
		},
		async goPage(step) {
			const next = this.pageNum + step;
			if (next < 1 || next > this.numPages) return;
			this.pageNum = next;
			await this.renderPage();
		},
		async goPageInput() {
			const n = Number(this.pageNum);
			this.pageNum = Number.isFinite(n)
				? Math.min(this.numPages || 1, Math.max(1, Math.floor(n)))
				: 1;
			await this.renderPage();
		},
		teardown() {
			if (this.renderTask) {
				try {
					this.renderTask.cancel();
				} catch {
					/* 已结束的 renderTask 取消失败可忽略 */
				}
				this.renderTask = null;
			}
			if (this.pdfDoc) {
				try {
					this.pdfDoc.destroy();
				} catch {
					/* 同上 */
				}
				this.pdfDoc = null;
			}
		},
		describeError(e) {
			const msg = e?.message || String(e || '');
			if (/CORS|Failed to fetch|NetworkError/i.test(msg)) {
				return 'PDF 加载失败：可能是跨域未配置 CORS，或文件地址不可访问';
			}
			return msg ? `PDF 加载失败：${msg}` : 'PDF 加载失败';
		}
	}
};
</script>

<style scoped>
.pdfViewer {
	display: flex;
	flex-direction: column;
	background: #f5f7fa;
	/* 强调色跟宿主主题走：移动端 --van-primary-color，桌面端回落到后台主色 */
	--pdf-accent: var(--van-primary-color, #02756e);
	border-radius: 4px;
	overflow: hidden;
}

.pdfToolbar {
	display: flex;
	align-items: center;
	gap: 6px;
	padding: 8px 10px;
	background: #fff;
	border-bottom: 1px solid #ebeef5;
	font-size: 13px;
	flex-wrap: wrap;
}

.pdfBtn {
	height: 32px;
	padding: 0 10px;
	border: 1px solid #dcdfe6;
	border-radius: 3px;
	background: #fff;
	color: #606266;
	font-size: 13px;
	cursor: pointer;
}

.pdfBtn:hover:not(:disabled) {
	border-color: var(--pdf-accent);
	color: var(--pdf-accent);
}

.pdfBtn:disabled {
	color: #c0c4cc;
	cursor: not-allowed;
}

.pdfBtn.active {
	border-color: var(--pdf-accent);
	color: var(--pdf-accent);
	background: rgba(2, 117, 110, 0.08);
}

.pdfPageBox {
	display: inline-flex;
	align-items: center;
	gap: 4px;
	color: #909399;
}

.pdfPageInput {
	width: 42px;
	height: 32px;
	box-sizing: border-box;
	border: 1px solid #dcdfe6;
	border-radius: 3px;
	text-align: center;
	font-size: 13px;
	color: #303133;
}

.pdfSpacer {
	flex: 1;
}

.pdfStage {
	position: relative;
	min-height: 240px;
	padding: 8px;
	overflow: auto;
	text-align: center;
}

.pdfCanvas {
	display: block;
	margin: 0 auto;
	background: #fff;
	box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
}

.pdfHint {
	position: absolute;
	left: 0;
	right: 0;
	top: 40%;
	color: #909399;
	font-size: 14px;
}

.pdfHintError {
	color: #f56c6c;
}

.pdfHintError a {
	color: var(--pdf-accent);
	margin-top: 6px;
	display: inline-block;
}

/* 窄屏（手机 320–480px）：工具条收紧，避免一行塞不下换行后过高 */
@media (max-width: 480px) {
	.pdfToolbar {
		gap: 4px;
		padding: 6px 8px;
		font-size: 12px;
	}
	.pdfBtn {
		padding: 0 8px;
		font-size: 12px;
	}
	.pdfPageInput {
		width: 38px;
		font-size: 12px;
	}
	.pdfStage {
		min-height: 200px;
		padding: 6px;
	}
}
</style>
