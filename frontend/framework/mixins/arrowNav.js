/**
 * 左右方向键翻题 Mixin
 *
 * 用法：mixins: [arrowNav]，并在组件 methods 中实现
 *   arrowPrev() —— 上一题
 *   arrowNext() —— 下一题
 *
 * 触发条件（任一不满足就不处理，交还给浏览器 / 页面原有行为）：
 *   - 只认左右方向键，且未按 Ctrl / Alt / Shift / Meta
 *   - 焦点不在文本输入类控件里（input[text|number|search...]、textarea、select、contenteditable）；
 *     radio / checkbox / button 这类不算文本输入，答完题焦点停在选项上也能翻题
 *   - 没有打开中的 Element Plus 遮罩（el-dialog、ElMessageBox 等），避免在弹窗里误翻页
 *
 * 只在真正处理翻题时 preventDefault，避免影响页面左右滚动。
 */
const NON_TEXT_INPUT_TYPES = ['radio', 'checkbox', 'button', 'submit', 'reset', 'range', 'color', 'file'];

const isTextEntry = (el) => {
	if (!el) return false;
	if (el.isContentEditable) return true;
	const tag = el.tagName;
	if (tag === 'TEXTAREA' || tag === 'SELECT') return true;
	if (tag !== 'INPUT') return false;
	const type = (el.type || 'text').toLowerCase();
	return NON_TEXT_INPUT_TYPES.indexOf(type) < 0;
};

const hasOpenOverlay = () => {
	const overlays = document.querySelectorAll('.el-overlay, .el-message-box, .el-image-viewer__wrapper');
	for (let i = 0; i < overlays.length; i++) {
		const el = overlays[i];
		if (el.offsetParent !== null || window.getComputedStyle(el).display !== 'none') return true;
	}
	return false;
};

export default {
	mounted() {
		if (typeof window === 'undefined') return;
		window.addEventListener('keydown', this.onArrowNavKeydown);
	},
	beforeUnmount() {
		if (typeof window === 'undefined') return;
		window.removeEventListener('keydown', this.onArrowNavKeydown);
	},
	methods: {
		onArrowNavKeydown(e) {
			if (!e || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) return;
			if (e.isComposing || e.ctrlKey || e.altKey || e.shiftKey || e.metaKey) return;
			if (isTextEntry(e.target) || hasOpenOverlay()) return;
			const handler = e.key === 'ArrowLeft' ? this.arrowPrev : this.arrowNext;
			if (typeof handler !== 'function') return;
			e.preventDefault();
			handler.call(this);
		}
	}
};
