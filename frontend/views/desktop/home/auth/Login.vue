<template>
	<div class="login_box">
		<h2 class="login_caption">账号登录</h2>
		<el-form ref="loginForm" :model="model" :rules="rules" size="large" class="form" @submit.prevent>
			<el-form-item prop="username">
				<el-input v-model="model.username" placeholder="请输入用户名" autocomplete="username">
					<template #prefix><el-icon><User /></el-icon></template>
				</el-input>
			</el-form-item>
			<el-form-item prop="userpassword">
				<el-input v-model="model.userpassword" type="password" show-password placeholder="请输入密码"
					autocomplete="userpassword">
					<template #prefix><el-icon><Lock /></el-icon></template>
				</el-input>
			</el-form-item>
			<el-form-item prop="randcode">
				<el-row :gutter="10" class="fullRow">
					<el-col :span="14">
						<el-input v-model="model.randcode" placeholder="请输入验证码" autocomplete="off">
							<template #prefix><el-icon><ChatDotRound /></el-icon></template>
						</el-input>
					</el-col>
					<el-col :span="10">
						<img class="randImg" :src="randImage" alt="验证码" @click="getRandCode" />
					</el-col>
				</el-row>
			</el-form-item>
			<el-form-item>
				<div class="btns">
					<el-button type="primary" class="blockBtn" :loading="loading" @click="submit">登录</el-button>
					<div class="links">
						<router-link v-if="!settings.closeregist" to="/desktop/home/auth/register">注册新账号</router-link>
						<span v-else></span>
						<router-link to="/desktop/home/auth/forget">忘记密码</router-link>
					</div>
				</div>
			</el-form-item>
		</el-form>
	</div>
</template>
<script setup>
import {ElMessage} from 'element-plus';
import { useRouter, useRoute } from 'vue-router';
import userApi from '@/framework/api/user.js';
import authApi from '@/framework/api/auth.js';
import utilsApi from '@/framework/api/utils.js';
import {ref,onMounted} from 'vue';
import {useAuthStore} from "@/stores/auth.js";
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
const rules = {
	username: [{required: true, message: '请输入用户名', trigger: 'blur'}],
	userpassword: [
		{required: true, message: '请输入密码', trigger: 'blur'},
		{min: 6, max: 16, message: '密码必须为6-16个字符串', trigger: 'blur'}
	],
	randcode: [{required: true, message: '请输入验证码', trigger: 'blur'}]
};
const loginForm = ref(null);
const settings = ref({
	closeregist: false
});
const loading = ref(false);
const randImage = ref('');
const submit = async function () {
	if (loading.value) return;
	const valid = await loginForm.value.validate().catch(() => false);
	if (!valid) return;
	loading.value = true;
	try{
		const authData = await authApi.login({
			username: model.value.username,
			password: model.value.userpassword,
			captcha: model.value.randcode,
			captchaId: model.value.randid
		});
		// 单设备会话：本次登录顶掉了其他设备
		if (authData.kicked) ElMessage.warning('已退出其他设备上的登录');
		else ElMessage.success('登录成功');
		authStore.updateToken(authData.token);
		await authStore.getCurrentUser();
		// 被守卫拦下来时带过来的原地址，只接受站内绝对路径
		const redirect = typeof route.query.redirect === 'string' && route.query.redirect.startsWith('/')
			? route.query.redirect
			: '/desktop/home';
		await router.replace(redirect);
	} catch (e) {
		ElMessage.error(describeError(e, '登录失败'));
		await getRandCode();
	}finally {
		loading.value = false;
	}
};
const getRandCode = async () => {
	try{
		const res = await utilsApi.getRandCode();
		randImage.value = res.image;
		model.value.randid = res.id;
	}
	catch (e) {
		ElMessage.error(e.error ?? e.msg ?? '获取验证码失败');
	}
};
onMounted(async() => {
	ElMessage.closeAll();
	settings.value = await userApi.getRegisterSetting();
	await getRandCode();
})
</script>
<style scoped>
@import "@/assets/css/desktop/auth.css";
.login_caption{
	margin:0 0 8px;
	text-align: center;
	color:#FFFFFF;
	font-size:18px;
    line-height: 3;
}
.form :deep(.el-form-item){
	margin-bottom:22px;
}
.fullRow{
	width:100%;
}
.randImg{
	width:100%;
	height:40px;
	border-radius:3px;
	cursor:pointer;
	display:block;
	object-fit:cover;
}
.btns{
	width:100%;
}
.blockBtn{
	width:100%;
}
.links{
	margin-top:14px;
	display:flex;
	justify-content:space-between;
}
.links a{
	color:#FFFFFF;
	font-size:13px;
	text-decoration:none;
}
.links a:hover{
	text-decoration:underline;
}
</style>