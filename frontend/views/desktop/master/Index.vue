<script setup>
</script>
<template>
	<router-view v-slot="{ Component }">
        <component :is="Component"/>
	</router-view>
</template>
<style>
@import "@/assets/css/desktop/master.css";
</style>
