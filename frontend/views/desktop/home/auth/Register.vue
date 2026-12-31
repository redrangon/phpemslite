<template>
	<div class="login_box">
		<h2 class="login_caption">注册新账号</h2>
		<el-form ref="registerForm" :model="model" :rules="rules" size="large" class="form" @submit.prevent>
			<template v-if="hasCode">
				<el-form-item prop="verifycode">
					<el-row :gutter="10" class="fullRow">
						<el-col :span="14">
							<el-input v-model="model.verifycode" placeholder="请输入验证码" autocomplete="off">
								<template #prefix><el-icon><ChatDotRound /></el-icon></template>
							</el-input>
						</el-col>
						<el-col :span="10">
							<el-button type="primary" class="blockBtn h40" :disabled="outTime > 0"
								@click="reSendPhoneCode">{{ outTime > 0 ? outTime + '秒后重发' : '重新发送' }}</el-button>
						</el-col>
					</el-row>
				</el-form-item>
				<el-form-item prop="userpassword">
					<el-input v-model="model.userpassword" type="password" show-password placeholder="请输入密码"
						autocomplete="new-password">
						<template #prefix><el-icon><Lock /></el-icon></template>
					</el-input>
				</el-form-item>
				<el-form-item prop="userpassword2">
					<el-input v-model="model.userpassword2" type="password" show-password placeholder="请再次输入密码"
						autocomplete="new-password">
						<template #prefix><el-icon><Lock /></el-icon></template>
					</el-input>
				</el-form-item>
				<el-form-item>
					<div class="btns">
						<el-button type="primary" class="blockBtn" @click="submit">注册</el-button>
						<p class="linkline">
							<router-link to="/desktop/home/auth/login">已有账号，立即登录</router-link>
						</p>
					</div>
				</el-form-item>
			</template>
			<template v-else>
				<el-form-item prop="username">
					<el-input v-model="model.username" placeholder="请输入用户名" autocomplete="username">
						<template #prefix><el-icon><User /></el-icon></template>
					</el-input>
				</el-form-item>
				<el-form-item prop="useremail">
					<el-input v-model="model.useremail" placeholder="请输入邮箱" autocomplete="useremail">
						<template #prefix><el-icon><Message /></el-icon></template>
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
						<el-button type="primary" class="blockBtn" @click="submit">获取邮箱验证码</el-button>
						<p class="linkline">
							<router-link to="/desktop/home/auth/login">已有账号，立即登录</router-link>
						</p>
					</div>
				</el-form-item>
			</template>
		</el-form>
	</div>
</template>
<script setup>
import {onMounted, ref} from 'vue';
import {useRouter} from "vue-router";
import {ElMessage, ElMessageBox} from "element-plus";
import {describeError} from "@/framework/http";
import utilsApi from "@/framework/api/utils.js";
import authApi from "@/framework/api/auth.js";
const router = useRouter();
const randImage = ref('');
const hasCode = ref(false);
const model = ref({
	username: '',
	useremail: '',
	userpassword: '',
	userpassword2: '',
	randcode: '',
	verifycode: '',
	randid:''
});
const rules = {
	username: [
		{required: true, message: '请输入用户名', trigger: 'blur'},
		{min: 6, message: '用户名至少要6位', trigger: 'blur'}
	],
	useremail: [
		{required: true, message: '请输入邮箱', trigger: 'blur'},
		{type: 'email', message: '邮箱格式不正确', trigger: 'blur'}
	],
	randcode: [{required: true, message: '请输入验证码', trigger: 'blur'}],
	verifycode: [{required: true, message: '请输入验证码', trigger: 'blur'}],
	userpassword: [
		{required: true, message: '请输入密码', trigger: 'blur'},
		{min: 6, max: 16, message: '密码必须为6-16个字符串', trigger: 'blur'}
	],
	userpassword2: [
		{required: true, message: '请再次输入密码', trigger: 'blur'},
		{min: 6, max: 16, message: '密码必须为6-16个字符串', trigger: 'blur'}
	]
};
const outTime = ref(0);
const intervalHandle = ref(null);
const registerForm = ref(null);
const submit = async function () {
	const valid = await registerForm.value.validate().catch(() => false);
	if (!valid) return;
	try{
		if(hasCode.value)
		{
			if(model.value.userpassword === model.value.userpassword2)
			{
				await authApi.register({
					username:model.value.username,
					useremail:model.value.useremail,
					userpassword:model.value.userpassword,
					randcode:model.value.verifycode,
				});
				await ElMessageBox.alert('注册成功', '操作提示', {confirmButtonText: '去登录'}).catch(() => {});
				await router.push('/desktop/home/auth/login');
			}
			else
			{
				ElMessage.warning('两次输入的密码不一致');
			}
		}
		else
		{
			await authApi.getRegisterCode({
				username:model.value.username,
				useremail:model.value.useremail,
				captcha: model.value.randcode,
				captchaId: model.value.randid
			});
			ElMessageBox.alert('验证码已发送，有效时间为5分钟。', '发送提示', {confirmButtonText: '知道了'}).catch(() => {});
			hasCode.value = true;
			outTime.value = 120;
			intervalHandle.value = setInterval(() => {
				outTime.value --;
				if(outTime.value <= 0)
				{
					clearInterval(intervalHandle.value);
					outTime.value = 0;
				}
			},1000)
		}
	}
	catch(e){
		if (!e?.silent) ElMessage.error(describeError(e, '操作失败'));
		await getRandCode();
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

const reSendPhoneCode = async() => {
	if(outTime.value > 0) return;
	clearInterval(intervalHandle.value);
	hasCode.value = false;
	model.value = {
		username: '',
		useremail: '',
		userpassword: '',
		userpassword2: '',
		randcode: '',
		verifycode: '',
		randid:''
	};
	await getRandCode();
}
onMounted(async() => {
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
.h40{
	height:40px;
}
.linkline{
	margin:14px 0 0;
	text-align:center;
}
.linkline a{
	color:#FFFFFF;
	font-size:13px;
	text-decoration:none;
}
.linkline a:hover{
	text-decoration:underline;
}
</style>