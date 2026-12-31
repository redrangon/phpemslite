<template>
	<div class="cardLayout">
		<headerMenu></headerMenu>
		<div class="frontLayOut">
			<leftMenu></leftMenu>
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
import leftMenu from '@/views/components/desktop/menu/CoachLeft.vue';
import { useRouter } from 'vue-router';

const authStore = useAuthStore();
const router = useRouter();
if (!authStore.isLoggedIn) router.push('/desktop/home/auth/login');
</script>
<style src="@/assets/css/desktop/card.css"></style>