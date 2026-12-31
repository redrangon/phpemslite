import { defineAsyncComponent, h } from 'vue';

/**
 * 课件级异步组件工厂
 *
 * 用途：课程/辅导的课件区按 coursemodule 互斥渲染，但 PDF（@vue-office/pdf，约 2.9MB）、
 * 视频（video.js，约 0.7MB）、脚本播放器此前都是静态 import，导致无论当前课件是什么类型
 * 都要先把这几个大库下载下来。用本工厂包一层后，只有真正切到该类型课件时才会拉取对应 chunk。
 *
 * 注意：
 * - 占位提示只依赖渲染函数，不引入任何 UI 库，避免把 Element Plus / Vant 拖进异步 chunk。
 * - 加载失败会重试 2 次（弱网抖动），仍失败则抛出，由 defineAsyncComponent 走 error 分支。
 */
const Placeholder = {
	name: 'AsyncCoursewareLoading',
	render() {
		return h(
			'div',
			{
				style: {
					padding: '24px',
					textAlign: 'center',
					color: '#909399',
					fontSize: '14px'
				}
			},
			'课件加载中…'
		);
	}
};

const cache = new WeakMap();

export function makeAsyncCourseware(loader) {
	if (cache.has(loader)) {
		return cache.get(loader);
	}
	const component = defineAsyncComponent({
		loader,
		loadingComponent: Placeholder,
		delay: 150,
		timeout: 60000,
		onError(error, retry, fail, attempts) {
			if (attempts <= 2) {
				retry();
				return;
			}
			// eslint-disable-next-line no-console
			console.error('[async courseware] 加载失败', error);
			fail();
		}
	});
	cache.set(loader, component);
	return component;
}

export default makeAsyncCourseware;
