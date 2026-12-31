<template>
	<div class="login-content">
		<!-- 品牌标识区域 -->
		<div class="brand-header">
			<h1 class="brand-title">PHPEMS</h1>
			<p class="brand-subtitle">开启您的终身学习之旅</p>
		</div>

		<!-- 登录表单卡片 -->
		<div class="card-container" style="padding:35px 25px;">
			<van-form @submit="onSubmit" class="login-form">
				<!-- 用户名输入框 -->
				<div class="input-group">
					<van-icon name="user-o" class="input-icon" />
					<van-field
						v-model="model.username"
						placeholder="请输入用户名/手机号"
						:rules="[{ required: true, message: '请填写用户名' }]"
						required
					/>
				</div>

				<!-- 密码输入框 -->
				<div class="input-group">
					<van-icon name="lock" class="input-icon" />
					<van-field
						v-model="model.userpassword"
						type="password"
						placeholder="请输入密码"
						:rules="[{ required: true, message: '请填写密码' }]"
						required
					/>
				</div>

				<!-- 验证码输入框 -->
				<div class="input-group captcha-group">
					<van-icon name="shield-o" class="input-icon" />
					<div class="captcha-input-wrapper">
						<van-field
							v-model="model.randcode"
							placeholder="验证码"
							:maxlength="4"
							:rules="[{ required: true, message: '请填写验证码' }]"
							required
						/>
					</div>
					<div class="captcha-image" @click="getRandCode">
						<van-image :src="randImage" />
					</div>
				</div>

				<!-- 登录按钮 -->
				<van-button
					block
					native-type="submit"
					:loading="loading"
					class="login-button"
				>
					登 录
				</van-button>

				<!-- 链接区域 -->
				<div class="links" v-if="!settings.closeregist">
					<router-link to="/mobile/auth/register">
						注册新账号
					</router-link>
					<router-link to="/mobile/auth/forget">
						忘记密码?
					</router-link>
				</div>
				<div class="links" style="justify-content: center" v-else>
					<router-link to="/mobile/auth/forget">
						忘记密码?
					</router-link>
				</div>
			</van-form>
		</div>
	</div>
</template>
<style scoped>
</style>
<script setup>
import { ref, onMounted } from 'vue';
import {useAuthStore} from "@/stores/auth.js";
import api from '@/framework/api/index.js';
import {useRouter, useRoute} from "vue-router";
import {showFailToast,showSuccessToast,showToast } from 'vant'
import userApi from "@/framework/api/user.js";
import { describeError } from '@/framework/http';

const authStore = useAuthStore();
const router = useRouter();
const route = useRoute();
const model = ref({
	username: '',
	userpassword: '',
	randcode: '',
	randid:''
});
const settings = ref({
	closeregist: false
});
const loading = ref(false);
const randImage = ref('');

const onSubmit = async function () {
	try{
		const authData = await api.authApi.login({
			username: model.value.username,
			password: model.value.userpassword,
			captcha: model.value.randcode,
			captchaId: model.value.randid
		});
        authStore.updateToken(authData.token);
		await authStore.getCurrentUser();
		// 单设备会话：本次登录顶掉了其他设备
		if (authData.kicked) showToast('已退出其他设备上的登录');
		else showSuccessToast('登录成功');
		// 被守卫拦下来时带过来的原地址，只接受站内绝对路径
		const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
			? route.query.redirect
			: '/mobile/core';
		await router.replace(redirect);
	} catch (e) {
		showFailToast(describeError(e, '登录失败'));
	}finally {
		loading.value = false;
		await getRandCode();
	}
};

const getRandCode = async () => {
	try{
		const res = await api.utilsApi.getRandCode();
		randImage.value = res.image;
		model.value.randid = res.id;
	}
	catch (e) {
		showFailToast(e.msg??'获取验证码失败');
	}
};
onMounted(async() => {
	await getRandCode();
	settings.value = await userApi.getRegisterSetting();
})
</script>