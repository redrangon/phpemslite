// framework/utils/layout.js
// 移动端「内容可用宽度」的唯一口径。
//
// 之前各页把宽度写成 document.documentElement.clientWidth - 22 / - 46 这类常数，
// 一旦页面的内衬或面板样式调整（例如 coach 六页改成单纸面）数字就错位，
// 且没有任何兜底。这里改成实测：
//   1) 优先量 .page-container 的内容盒（去掉左右 padding）；
//   2) 再减去 .card-container 自身左右各 1px 边框；
//   3) 量不到（组件在 DOM 之外、SSR）才退回视口宽度减默认内边距。
//
// 注意：只测量、不写 DOM；调用方应在 mounted / 组件已挂载后使用。

const PANEL_BORDER = 2; // .card-container 左右各 1px
const MIN_WIDTH = 240;

export const contentWidth = (fallbackPadding = 20) => {
	if (typeof document === 'undefined') return MIN_WIDTH;

	const box = document.querySelector('.page-container');
	let width;

	if (box) {
		const style = window.getComputedStyle(box);
		const paddingLeft = parseFloat(style.paddingLeft) || 0;
		const paddingRight = parseFloat(style.paddingRight) || 0;
		width = box.getBoundingClientRect().width - paddingLeft - paddingRight;
	} else {
		width = document.documentElement.clientWidth - fallbackPadding;
	}

	return Math.max(MIN_WIDTH, Math.round(width - PANEL_BORDER));
};

// 16:9 高度，播放器初始化用
export const contentHeight16x9 = (width) => Math.round((width * 9) / 16);
