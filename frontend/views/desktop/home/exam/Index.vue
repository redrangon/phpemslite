<template>
	<div class="cardLayout">
		<headerMenu></headerMenu>
		<div class="frontLayOut" v-if="!$route.meta.hideMenu">
			<leftMenu></leftMenu>
			<main class="frontLayBody">
				<router-view v-slot="{ Component, route }">
					<keep-alive v-if="route.meta.keepAlive">
						<component :is="Component" :key="route.fullPath"></component>
					</keep-alive>
					<component :is="Component" v-else></component>
				</router-view>
			</main>
		</div>
		<div class="frontLayOut" v-else>
			<router-view v-slot="{ Component, route }">
				<keep-alive v-if="route.meta.keepAlive">
					<component :is="Component" :key="route.fullPath"></component>
				</keep-alive>
				<component :is="Component" v-else></component>
			</router-view>
		</div>
	</div>
</template>
<script setup>
import { useAuthStore } from '@/stores/auth.js';
import headerMenu from '@/views/components/desktop/menu/Header.vue';
import leftMenu from '@/views/components/desktop/menu/ExamLeft.vue';
import { useRouter } from 'vue-router';
const user = useAuthStore();
const router = useRouter();
if (!user.isLoggedIn) router.push('/desktop/home/auth/login');
const store = useAuthStore();
if (!store.basic) router.replace('/desktop/home/core/exam');
</script>
<style src="@/assets/css/desktop/card.css"></style>