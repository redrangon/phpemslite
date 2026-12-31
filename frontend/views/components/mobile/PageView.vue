<!--
  移动端模块壳内部的子路由出口。

  结构约定（不要改回「两个并列 component + v-if」的写法）：
  transition > keep-alive > component，槽里始终只有一个 vnode。
  Vue 的 KeepAlive 在 `slots.default().length > 1` 时直接 return children、完全不缓存
  （runtime-core 里 `KeepAlive should contain exactly one component child` 那条分支），
  所以这里必须保持单子节点，缓存范围靠 `include` 名单控制。

  - cache：允许缓存的页面组件名（与各页面 defineOptions({ name }) / name 保持一致）
  - key 用 route.path（含路径参数、不含 query），让「同一页面 + 不同 query」复用同一实例；
    不要用 fullPath，否则每个 query/页码都会变成一份新缓存。
-->
<template>
	<router-view v-slot="{ Component, route }">
		<transition :name="transitionName" @before-leave="onBeforeLeave" @after-leave="onAfterLeave">
			<keep-alive :include="cache">
				<component :is="Component" :key="route.path" />
			</keep-alive>
		</transition>
	</router-view>
</template>

<script setup>
import { computed } from 'vue';
import { useRouterStore } from '@/stores/router.js';
import { freezeLeavingPage, unfreezeLeavedPage } from '@/framework/utils/mobile/scrollMemory.js';

defineOptions({
	name: 'MobilePageView'
});

defineProps({
	cache: {
		type: Array,
		default: () => []
	}
});

const routerStore = useRouterStore();
const transitionName = computed(() => routerStore.transitionName || '');

// 离场页在 before-leave 时钉住视口位置，避免共用滚动容器后「旧页先跳回顶部再滑走」
const onBeforeLeave = (el) => freezeLeavingPage(el);
// keep-alive 会复用同一个 DOM 节点，动画结束必须把钉住用的内联样式还原
const onAfterLeave = (el) => unfreezeLeavedPage(el);
</script>
