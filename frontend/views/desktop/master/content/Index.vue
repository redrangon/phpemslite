<template>
	<el-container class="masterLayOut">
		<leftMenu></leftMenu>
		<el-container>
			<el-header class="masterHeader" height="60px">
				<topMenu></topMenu>
			</el-header>
			<el-main>
				<bread-crumb></bread-crumb>
				<router-view v-slot="{ Component, route }">
					<keep-alive v-if="route.meta.keepAlive">
						<component :is="Component" :key="route.meta.name"/>
					</keep-alive>
					<component :is="Component" v-else/>
				</router-view>
			</el-main>
		</el-container>
	</el-container>
</template>
<script setup>
import {ref, provide, inject} from "vue";
import leftMenu from '@/views/components/master/menu/Left.vue';
import topMenu from '@/views/components/master/menu/Top.vue';
import breadCrumb from "@/views/components/master/menu/Bread.vue";
const module = ref("content")
const menu = ref("1")
provide("module",module);
provide("menu",menu);
</script>

