<template>
	<!--
		已停用：路由 /:catchAll(.*) 现在直接 redirect 到 /error/404（见 router/index.js），
		由 Error.vue 统一渲染。这个文件保留仅作历史参照，不再被任何路由引用、不进构建产物。
		确认无用后可直接删除。
	-->
	<div class="not-found">
	  <p>页面不存在</p>
	  <router-link to="/">返回首页</router-link>
	</div>
</template>

<script setup>
// 404页面
</script>

<style scoped>
.not-found {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100vh;
}
</style>
