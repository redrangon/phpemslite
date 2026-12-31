<template>
	<div class="pagecontent">
		<el-card shadow="never" class="blockCard">
			<el-tabs v-model="tabCurrent">
				<el-tab-pane label="实名信息" name="1">
					<div class="paneBody">
						<el-alert v-if="user.userstatus <= 0" type="warning" :closable="false" show-icon
							title="请先完成实名信息后再开始学习"
							description="务必正确填写姓名和通行证ID，此信息将用来填入报名信息和发放证书，提交后将无法更改。"></el-alert>
						<el-alert v-else-if="user.userstatus === 1" type="info" :closable="false" show-icon title="您的实名认证申请已提交，请等待审核。"></el-alert>
						<el-alert v-else-if="user.userstatus === 2" type="error" :closable="false" show-icon title="您的实名认证申请被拒绝，请核验认证信息后重新提交。"></el-alert>
						<el-alert v-else-if="user.userstatus === 3" type="success" :closable="false" show-icon title="您已完成实名认证，如需要修改实名信息，请联系管理员。"></el-alert>
						<el-alert v-else type="warning" :closable="false" show-icon title="未知状态，请联系管理员。"></el-alert>

						<el-form v-if="user.userstatus <= 0 || user.userstatus === 2" :model="user" label-width="120px" class="formBox">
							<el-form-item label="照片">
								<myThumb v-model:src="user.userphoto" style="width: 120px;height:168px;"></myThumb>
							</el-form-item>
							<el-form-item label="姓名" required>
								<el-input v-model="user.usertruename" placeholder="请输入真实姓名"></el-input>
							</el-form-item>
							<el-form-item label="通行证ID" required>
								<el-input v-model="user.userpassport" disabled></el-input>
							</el-form-item>
							<el-form-item label=" ">
								<el-button type="primary" @click="verifyUser()">提交</el-button>
								<el-button @click="getData()">重置</el-button>
							</el-form-item>
						</el-form>
						<el-form v-else :model="user" label-width="120px" class="formBox">
							<el-form-item label="照片">
								<el-image :src="user.userphoto" style="width:120px;height:168px;" fit="cover" :preview-src-list="user.userphoto ? [user.userphoto] : []" preview-teleported>
									<template #error>
										<div class="imgEmpty"><el-icon><Picture /></el-icon></div>
									</template>
								</el-image>
							</el-form-item>
							<el-form-item label="姓名">
								<el-input v-model="user.usertruename" disabled></el-input>
							</el-form-item>
							<el-form-item label="通行证ID">
								<el-input v-model="user.userpassport" disabled></el-input>
							</el-form-item>
							<el-form-item v-if="user.userstatus === 1" label=" ">
								<el-button @click="clearVerify()">撤回申请</el-button>
							</el-form-item>
						</el-form>
					</div>
				</el-tab-pane>

				<el-tab-pane label="用户资料" name="2">
					<div class="paneBody">
						<el-form :model="profile" label-width="120px" class="formBox">
							<el-form-item label="性别">
								<el-radio-group v-model="profile.usergender">
									<el-radio value="男">男</el-radio>
									<el-radio value="女">女</el-radio>
								</el-radio-group>
							</el-form-item>
							<el-form-item label=" ">
								<el-button type="primary" @click="modifyUser()">提交</el-button>
								<el-button @click="getData()">重置</el-button>
							</el-form-item>
						</el-form>
					</div>
				</el-tab-pane>

				<el-tab-pane label="修改密码" name="3">
					<div class="paneBody">
						<el-form :model="password" label-width="120px" class="formBox">
							<el-form-item label="原密码" required>
								<el-input v-model="password.oldpassword" type="password" show-password autocomplete="off"></el-input>
							</el-form-item>
							<el-form-item label="新密码" required>
								<el-input v-model="password.newpassword" type="password" show-password autocomplete="off"></el-input>
							</el-form-item>
							<el-form-item label="确认新密码" required>
								<el-input v-model="password.newpassword2" type="password" show-password autocomplete="off"></el-input>
							</el-form-item>
							<el-form-item label=" ">
								<el-button type="primary" @click="modifyUserPassword()">提交</el-button>
								<el-button @click="resetPassword()">重置</el-button>
							</el-form-item>
						</el-form>
					</div>
				</el-tab-pane>
			</el-tabs>
		</el-card>
	</div>
</template>
<script>
import userApi from '@/framework/api/user.js';
import myThumb from '@/views/components/desktop/Thumb.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import { withConfirm } from '@/framework/utils/decorators.js';
import { ElMessage } from 'element-plus';

export default {
	mixins: [baseMixin],
	components: {
		myThumb
	},
	data() {
		return {
			tabCurrent: '1',
			user: {
				username: '',
				userstatus: 0,
				userphoto: '',
				usertruename: '',
				userpassport: '',
				usergender: ''
			},
			profile: {
				usergender: '男'
			},
			password: {
				oldpassword: '',
				newpassword: '',
				newpassword2: ''
			}
		};
	},
	async mounted() {
		await this.getData();
	},
	methods: {
		getData: function () {
			this.execute(async () => {
				const user = await userApi.getCurrentUser();
				this.user = {
					userpassport: user.userpassport,
					usertruename: user.usertruename,
					userphoto: user.userphoto,
					userstatus: user.userstatus
				};
				this.profile = {
					usergender: user.usergender
				};
			}, null, null);
		},
		resetPassword: function () {
			this.password = { oldpassword: '', newpassword: '', newpassword2: '' };
		},
		verifyUser: async function () {
			withConfirm(
				'确定要提交申请吗？',
				async () => {
					await userApi.verifyUser(this.user);
				}, this.getData
			);
		},
		clearVerify: async function () {
			withConfirm(
				'确定要撤回申请吗？',
				async () => {
					await userApi.cancelVerify();
				}, this.getData
			);
		},
		modifyUser: function () {
			this.execute(async () => {
				await userApi.modifyProfile(this.profile);
			}, null, null);
		},
		modifyUserPassword: function () {
			if (!this.password.oldpassword) return ElMessage.error('请输入原密码');
			if (!this.password.newpassword) return ElMessage.error('请输入新密码');
			if (this.password.newpassword !== this.password.newpassword2) return ElMessage.error('两次输入的新密码不一致');
			this.execute(async () => {
				await userApi.modifyPassword(this.password);
				this.resetPassword();
			});
		}
	}
};
</script>
<style scoped>
.blockCard {
	margin-bottom: 12px;
	border-radius: 10px;
}
.paneBody {
	padding: 6px 10px 10px;
}
.formBox {
	margin-top: 18px;
	max-width: 640px;
}
.imgEmpty {
	width: 120px;
	height: 168px;
	display: flex;
	align-items: center;
	justify-content: center;
	background: #f5f7fa;
	color: #c0c4cc;
	font-size: 28px;
}
</style>