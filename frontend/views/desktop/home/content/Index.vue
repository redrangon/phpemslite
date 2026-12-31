<template>
	<div class="cardLayout">
		<headerMenu></headerMenu>
		<div class="frontLayOut">
			<router-view v-slot="{ Component }">
				<keep-alive :include="aliveComponents">
					<component :is="Component"></component>
				</keep-alive>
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
const aliveComponents = ['examHistory'];
if (!user.isLoggedIn) router.push('/desktop/home/auth/login');
const store = useAuthStore();
if (!store.basic) router.replace('/desktop/home/core/exam');
</script>
<style src="@/assets/css/desktop/card.css"></style>