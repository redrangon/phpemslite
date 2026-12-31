<template>
	<div class="cardLayout">
		<headerMenu></headerMenu>
		<div class="frontLayOut">
			<leftMenu></leftMenu>
			<main class="frontLayBody">
				<frontBread></frontBread>
				<router-view></router-view>
			</main>
		</div>
	</div>
</template>
<script setup>
import { useAuthStore } from '@/stores/auth.js';
import headerMenu from '@/views/components/desktop/menu/Header.vue';
import leftMenu from '@/views/components/desktop/menu/Left.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { useRouter } from 'vue-router';
const user = useAuthStore();
const router = useRouter();
if (!user.isLoggedIn) router.push('/desktop/home/auth/login');
</script>
<style src="@/assets/css/desktop/card.css"></style>