<template>
	<div class="page">
		<div class="page-container">
			<div class="bg-decoration">
				<div class="bg-circle bg-circle-1"></div>
				<div class="bg-circle bg-circle-2"></div>
				<div class="bg-pattern bg-pattern-1">
					<van-icon name="books" />
				</div>
				<div class="bg-pattern bg-pattern-2">
					<van-icon name="graduation-cap" />
				</div>
				<div class="bg-pattern bg-pattern-3">
					<van-icon name="star" />
				</div>
			</div>
			<page-view :cache="cachedPages" />
		</div>
	</div>
</template>
<script setup>
import {useAuthStore} from "@/stores/auth.js";
import {useRouter} from "vue-router";
import PageView from '@/views/components/mobile/PageView.vue';
defineOptions({
    name: 'MobileCourseFrame'
})
// 允许缓存的页面（与各页面 name 一致）；视频播放页 Play 不缓存。
const cachedPages = ['MobileCourseCategory', 'MobileCourseDetail', 'MobileCourseInfo'];
const user = useAuthStore();
const router = useRouter();
if(!user.isLoggedIn)router.push('/mobile/auth/login');
</script>