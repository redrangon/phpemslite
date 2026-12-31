<template>
	<!-- 纯跳转页：onMounted 依据考场类型重定向到答题/练习，保留占位根元素 -->
	<div class="examRedirect"></div>
</template>
<script setup>
import examApi from '@/framework/api/exam.js';
import { useRouter } from 'vue-router';
import {useAuthStore} from "@/stores/auth.js";
import {onMounted,ref} from "vue";

const store = useAuthStore();
const router = useRouter();
onMounted(async() => {
	if (store.basic.basicexam.model === 2) {
		await router.replace('/desktop/home/exam/exam');
	}
	else {
		await router.replace('/desktop/home/exam/exercise');
	}
})
</script>
<style scoped>
</style>