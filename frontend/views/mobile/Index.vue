<!-- src/App.vue -->
<!--
  移动端根出口：只负责「模块壳」（core / content / course / exam / coach 的 Index.vue）之间切换。
  这里不要给 <component> 加 :key="route.path"：
  壳的 key 一旦跟着最深层子路由变化，每次站内跳转都会把整个壳（连同壳里的 keep-alive 缓存）重建，
  子页面缓存必然失效。模块内部导航交给壳自己的 PageView 处理。
-->
<template>
	<router-view v-slot="{ Component }">
		<transition :name="transitionName">
			<component :is="Component" />
		</transition>
	</router-view>
</template>

<script setup>
import { usePageTransition } from '@/framework/utils/mobile/usePageTransition.js'
import { installMobileScrollMemory } from '@/framework/utils/mobile/scrollMemory.js'
import { useRouter } from 'vue-router'

const { transitionName } = usePageTransition()
installMobileScrollMemory(useRouter())
</script>

<style>
#app{
    width: 100vw;
    overflow: hidden;
}
/*
  过渡期间为什么要让「离场层」绝对定位：
  没有 mode 时进出两层是并发动画，若不脱离文档流，它们会在 .page-container 里纵向堆叠
  （实测：离场页 h=37747 排在 top=10，进场页被顶到 top=37757），结果是
  ① .page 的 scrollHeight 从 1017 暴涨到 37954，滚动位置被浏览器钳掉；
  ② 进场动画在视口外 3.7 万像素处播放，用户根本看不见，动画结束时布局塌缩、新页「啪」地出现 → 闪动。
  只让「离场层」绝对定位、进场层留在流里：容器高度恒等于新页高度，两层在视口内互相推入覆盖，无塌缩、无跳动。
  10px 必须与 style.css 里 .page-container 的 padding 保持一致（绝对定位的包含块是 padding box）。
  注意选择器只作用于 .page-container 的直接子层，模块壳（.page 自身是 absolute）不受影响。
*/
.page-container > .slide-left-leave-active,
.page-container > .slide-right-leave-active {
	position: absolute;
	top: 10px;
	left: 10px;
	right: 10px;
	width: auto;
}

/*
  过渡期间「fixed 子孙被重新定位」的补偿。
  原因：执行动画的页面根节点带了 transform，按 CSS 规范它会成为后代 position:fixed 的包含块，
  于是顶栏的 top/left/right:0 从「视口 (0,0) 516 宽」变成「页面根 padding box (10,10) 496 宽」，
  实测 nav-bar 静止 t0/l0/w516 → 过渡中 t10/l10/w496，肉眼就是「顶栏往下掉 10px、左右各缩 10px」，
  进、出两个方向各跳两次。补偿方式是用等量反向变换把顶栏拉回视口坐标，只在动画窗口内生效。
  10 / 20 必须与 style.css 里 .page-container 的 padding 同步。
*/
.page-container > .slide-left-enter-active .van-nav-bar--fixed,
.page-container > .slide-left-leave-active .van-nav-bar--fixed,
.page-container > .slide-right-enter-active .van-nav-bar--fixed,
.page-container > .slide-right-leave-active .van-nav-bar--fixed,
.page-container > .fade-enter-active .van-nav-bar--fixed,
.page-container > .fade-leave-active .van-nav-bar--fixed {
	transform: translate(-10px, -10px);
	width: calc(100% + 20px);
}

/*
  底部固定组件（van-tabbar，仅 core/Home 与 exam/Paper）的补偿。
  它的包含块下边界是「页面根 padding box 底边」，内容不足一屏时该值小于视口底
  （实测 core/Home 根高 912，tabbar 静止在 967，过渡中会蹿到内容底），
  所以只在动画窗口内把根节点撑到满屏：padding box 底边 = 10 + 100vh - 10 = 视口底，tabbar 自然落回原位。
  不用常驻 min-height：动画结束后立刻回到原有布局，页面本身的最小高度、滚动范围都不变。
  只对「含固定 tabbar 的层」生效（:has），避免给其它短页面撑高、把流内的 van-action-bar 顶下去。
*/
.page-container > .slide-left-enter-active:has(.van-tabbar--fixed),
.page-container > .slide-left-leave-active:has(.van-tabbar--fixed),
.page-container > .slide-right-enter-active:has(.van-tabbar--fixed),
.page-container > .slide-right-leave-active:has(.van-tabbar--fixed),
.page-container > .fade-enter-active:has(.van-tabbar--fixed),
.page-container > .fade-leave-active:has(.van-tabbar--fixed) {
	min-height: 100vh;
}

/* ========== 前进动画：slide-left ========== */
.slide-left-enter-active,
.slide-left-leave-active {
	transition: transform 0.3s ease;
}
.slide-left-enter-from {
	transform: translateX(100%);
}
.slide-left-enter-to {
	transform: translateX(0);
}
.slide-left-leave-to {
	transform: translateX(-100%);
}

/* ========== 返回动画：slide-right ========== */
.slide-right-enter-active,
.slide-right-leave-active {
	transition: transform 0.3s ease;
}
.slide-right-enter-from {
	transform: translateX(-100%);
}
.slide-right-enter-to {
	transform: translateX(0);
}
.slide-right-leave-to {
	transform: translateX(100%);
}
</style>