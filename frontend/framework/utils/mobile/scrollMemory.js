/**
 * 移动端滚动位置记忆。
 *
 * 移动端真正的滚动容器是壳里的 `.page`（`#app > .page`，`overflow: hidden` 下唯一的滚动区），
 * 不是 window。keep-alive 命中时组件 DOM 会被挪进离屏容器再插回来，
 * 浏览器会在这一步把 scrollTop 归零，所以滚动位置必须自己记。
 *
 * 用法：移动端根布局 setup 里调用一次 installMobileScrollMemory(router)。
 */
import { nextTick } from 'vue';

const positions = new Map();
const MAX_ENTRIES = 60;
// 与 Index.vue 里 .slide-* 的 transition 时长（0.3s）留一点余量
const TRANSITION_SETTLE_MS = 360;
let installed = false;

function scroller() {
	return document.querySelector('#app > .page');
}

function remember(path, top) {
	if (!path) return;
	positions.set(path, top);
	if (positions.size > MAX_ENTRIES) {
		const first = positions.keys().next().value;
		positions.delete(first);
	}
}

/**
 * 过渡开始前把「离场页」钉在它当前的视口位置上。
 *
 * 为什么需要：移动端所有页面共用一个滚动容器（壳里的 `.page`）。切到新页时容器高度会
 * 变成新页高度，旧的 scrollTop 会被浏览器钳制（常常直接变 0）——如果离场页还跟着容器走，
 * 用户会看到旧页「先跳回顶部再滑走」。
 * 这里在 before-leave 时把离场页改成 position: fixed 并用当前视口矩形钉死，
 * 之后容器怎么滚动都与它无关，transform 动画照常生效。
 * 动画结束必须调 unfreezeLeavedPage 清掉内联样式——被 keep-alive 缓存的页面会复用同一个
 * 节点，残留 position:fixed 会让它下次出现时位置错乱、滚动容器高度算错。
 */
export function freezeLeavingPage(el) {
	if (!el || !el.dataset || el.dataset.scFrozen === '1') return;
	if (!scroller()) return;
	const rect = el.getBoundingClientRect();
	el.dataset.scFrozen = '1';
	el.dataset.scStyles = el.style.cssText;
	el.style.position = 'fixed';
	el.style.top = `${rect.top}px`;
	el.style.left = `${rect.left}px`;
	el.style.width = `${rect.width}px`;
	el.style.margin = '0';
	el.style.zIndex = '2';
}

/** 离场动画结束后还原被钉住节点的内联样式（keep-alive 复用同一 DOM 节点，必须还原） */
export function unfreezeLeavedPage(el) {
	if (!el || !el.dataset || el.dataset.scFrozen !== '1') return;
	el.style.cssText = el.dataset.scStyles || '';
	delete el.dataset.scStyles;
	delete el.dataset.scFrozen;
}

export function installMobileScrollMemory(router) {
	if (installed) return;
	installed = true;

	// 离开前记录（此时旧页面仍在文档里，scrollTop 还是有效值）
	router.beforeEach((to, from) => {
		const el = scroller();
		if (el && from && from.path) remember(from.path, el.scrollTop);
	});

	// 进入后还原：等 DOM 落位立即写一次（此时布局已经稳定，不会出现可见跳动），
	// 再在过渡结束（约 320ms）后补一次校正——防止图片/异步数据把高度撑高后把 scrollTop 钳回 0。
	router.afterEach((to) => {
		const target = positions.get(to.path) || 0;
		nextTick(() => {
			const el = scroller();
			if (!el) return;
			el.scrollTop = target;
			requestAnimationFrame(() => {
				const again = scroller();
				if (again && Math.abs(again.scrollTop - target) > 1) again.scrollTop = target;
			});
			setTimeout(() => {
				const later = scroller();
				// 只在「被钳在顶部、但我们本来要回到中间位置」时补写，避免打断用户在当前页的手动滚动
				if (later && target > 5 && later.scrollTop === 0) later.scrollTop = target;
			}, TRANSITION_SETTLE_MS);
		});
	});
}
