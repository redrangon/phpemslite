<template>
	<div class="cardLayout">
		<headerMenu></headerMenu>
		<div class="frontLayOut">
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
import { useRouter } from 'vue-router';
const user = useAuthStore();
const router = useRouter();
if (!user.isLoggedIn) router.push('/desktop/home/auth/login');
</script>
<style src="@/assets/css/desktop/card.css"></style>