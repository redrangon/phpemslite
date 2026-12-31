<template>
    <div class="thumbBox">
	    <div v-if="loading" class="thumbLoading">
		    <el-icon class="is-loading"><Loading /></el-icon>
	    </div>
	    <img v-if="url" :src="url" @click="upload_handler" class="thumbImg">
	    <div v-else class="thumbEmpty" @click="upload_handler">
		    <el-icon><Plus /></el-icon>
		    <span>点击上传</span>
	    </div>
	    <span class="thumbClear" @click.stop="clearThumb">
		    <el-icon><Delete /></el-icon>
	    </span>
    </div>
</template>
<script>
import attachApi from "@/framework/api/attach.js";
import {ElMessage} from 'element-plus';
import {ref} from 'vue';
export default {
	props:['src','scope'],
	emits: ['update:src'],
    name:'myThumb',
    data(){
        return {
            url:ref(),
            defaulturl:'@/assets/images/upload.png',
	        loading:ref(false)
        }
    },
	mounted(){
		this.url = this.src;
	},
    methods:{
        upload_handler: function(){
            let input = document.createElement('input');
			input.setAttribute('type', 'file');
			input.setAttribute('accept', '.jpg,.png');
			input.click();
			input.onchange = async() => {
				const formData = new FormData();
				formData.append('api','upload');
				formData.append('scope', this.scope || 'public');
				formData.append('file', input.files[0], input.files[0].name );
				try{
					let res = await attachApi.upload(formData,{
						onUploadProgress: (e) => {
							this.loading = true;
						}
					});
					// private 附件返回带鉴权的下载地址，public 返回可直接访问的路径
					this.url = res.url ?? res.path ?? null;
				}catch (e) {
					this.url = null;
					ElMessage.error('上传失败，请稍后重试');
				}finally {
					this.loading = false;
				}
			};
        },
	    clearThumb:function(){
		    this.url = '';
	    }
    },
	watch:{
		url:function(){
			this.$emit('update:src', this.url);
		},
		src:function(){
			this.url = this.src;
		}
	}
}
</script>
<style scoped>
.thumbBox {
	width: 240px;
	height: 180px;
	border: 1px dotted #dddddd;
	padding: 2px;
	position: relative;
	box-sizing: border-box;
}
.thumbLoading {
	width: 100%;
	height: 100%;
	display: flex;
	align-items: center;
	justify-content: center;
	color: var(--el-color-primary);
	font-size: 22px;
}
.thumbImg {
	width: 100%;
	height: 100%;
	object-fit: cover;
	cursor: pointer;
}
.thumbEmpty {
	width: 100%;
	height: 100%;
	display: flex;
	flex-direction: column;
	align-items: center;
	justify-content: center;
	gap: 6px;
	color: var(--el-text-color-secondary);
	font-size: 13px;
	cursor: pointer;
	background: var(--el-fill-color-lighter);
}
.thumbClear {
	position: absolute;
	right: 5px;
	top: 5px;
	z-index: 99;
	font-size: 16px;
	cursor: pointer;
}
</style>