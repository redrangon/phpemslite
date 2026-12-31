<template>
	<div class="cameraBox">
		<video ref="videoCam" muted autoplay playsinline width="480" height="360"></video>
		<el-button type="primary" v-if="status" @click="getPhoto" :disabled="disabled">点击拍摄</el-button>
	</div>
</template>
<script>
import { ElMessage } from 'element-plus';
import { describeError } from '@/framework/http';

export default {
	props: ['faceverify'],
	name: 'myCamera',
	data() {
		return {
			url: '',
			status: true,
			disabled: false,
			mediaStream: null
		};
	},
	beforeUnmount() {
		this.stopCamera();
	},
	mounted() {
		this.init();
	},
	methods: {
		stopCamera() {
			if (this.mediaStream) {
				this.mediaStream.getTracks().forEach((track) => {
					track.stop();
				});
				if (this.$refs.videoCam) {
					this.$refs.videoCam.srcObject = null;
				}
				this.mediaStream = null;
			}
		},
		getPhoto: async function () {
			try {
				this.disabled = true;
				const canvas = document.createElement('canvas');
				canvas.setAttribute('width', 480);
				canvas.setAttribute('height', 360);
				const video = this.$refs.videoCam;

				if (video.readyState === video.HAVE_ENOUGH_DATA) {
					canvas.getContext('2d').drawImage(video, 0, 0, 480, 360);
					this.url = canvas.toDataURL('image/png');
					if (this.faceverify) {
						await this.faceverify(this.url);
					}
				} else {
					throw new Error('视频流尚未准备就绪，请稍后再试');
				}
			} catch (e) {
				ElMessage.error(describeError(e, '操作失败，请重试'));
				this.disabled = false;
			}
		},
		init: function () {
			const video = this.$refs.videoCam;
			const videoObj = {
				video: {
					facingMode: 'user',
					width: { ideal: 480 },
					height: { ideal: 360 }
				},
				audio: false
			};
			if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
				navigator.mediaDevices
					.getUserMedia(videoObj)
					.then((stream) => {
						this.mediaStream = stream;
						video.srcObject = stream;
						video.play().catch((err) => {
							console.error('视频播放失败:', err);
							ElMessage.error('视频流启动失败');
						});
					})
					.catch((err) => {
						console.error('摄像头调用失败:', err);
						let errorMsg = '无法访问摄像头';
						if (err.name === 'NotAllowedError') {
							errorMsg = '您已拒绝摄像头权限，请在浏览器设置中允许访问';
						} else if (err.name === 'NotFoundError') {
							errorMsg = '未检测到摄像头设备';
						}
						ElMessage.error(errorMsg);
					});
			} else {
				ElMessage.error('当前浏览器不支持摄像头访问，请使用 Chrome 或 Edge 等现代浏览器');
			}
		}
	}
};
</script>
<style scoped>
.cameraBox {
	width: 100%;
	max-width: 480px;
	border: 1px dotted #dddddd;
	padding: 6px;
	text-align: center;
	box-sizing: border-box;
	border-radius: 6px;
}
.cameraBox video {
	width: 100%;
	height: auto;
	max-height: 360px;
	background: #000;
	border-radius: 4px;
}
</style>