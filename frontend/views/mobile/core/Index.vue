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
import {useRouter,useRoute} from "vue-router";
import PageView from '@/views/components/mobile/PageView.vue';
defineOptions({
    name: 'MobileCoreFrame'
})
// 底部四个主 Tab 页面缓存，切 Tab 不再回到顶部/重新取数；二级页（订单、资料、支付等）不缓存。
const cachedPages = ['MobileCorePage', 'MobileCoreCourse', 'MobileCoreExam', 'MobileCoreCert'];
const user = useAuthStore();
const router = useRouter();
const route = useRoute();
if(!user.isLoggedIn)router.push('/mobile/auth/login');
</script>