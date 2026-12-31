<template>
	<div class="w-full">
        <van-nav-bar :title="subject.cstitle" left-arrow @click-left="$router.go(-1)"  placeholder fixed/>
		<div class="card-container" v-if="courseId > 0">
	        <template v-if="showFace">
	            <div style="margin-top: 10px;"></div>
	            <van-cell-group inset>
	                <van-cell title="真人校验" title-style="text-align:center"></van-cell>
	                <van-cell>
	                    <myCamera :faceverify="faceVerify"></myCamera>
	                </van-cell>
	                <van-cell title="请进行人脸识别校验后继续学习" title-style="text-align:center"></van-cell>
	            </van-cell-group>
	        </template>
	        <template v-else>
                <template v-if="loading">
                    <div style="padding:10px;text-align: center">
                        <van-loading color="#1989fa" />
                    </div>
                </template>
                <template v-else>
                    <template v-if="course.coursemodule === 'video'">
                        <div v-if="course.coursepath" style="border-radius: 4px;overflow: hidden">
                            <myPlayer :settings="settings" :action="{record,finish}" :progress="progress"></myPlayer>
                        </div>
                        <div v-html="course.coursedescribe" class="content"></div>
                    </template>
                    <template v-else-if="course.coursemodule === 'html'">
                        <div v-html="course.coursedescribe" class="content"></div>
                    </template>
                    <template v-else-if="course.coursemodule === 'md'">
                        <div class="content">
                            <MarkDownView :content="course.coursedescribe"></MarkDownView>
                        </div>
                    </template>
                    <template v-else-if="course.coursemodule === 'pdf'">
                        <PdfViewer :src="course.coursepath" />
                    </template>
                    <template v-else-if="course.coursemodule === 'yaml'">
                        <div style="background:#fff">
                            <ScriptCoursePlayer
                                :key="courseId"
                                :courseid="Number(courseId)"
                                mode="study"
                                @complete="onScriptComplete"
                                @error="onScriptError"
                            />
                        </div>
                    </template>
                    <template v-else-if="!courseId">
                        <van-cell title-style="flex: 1;min-width: 0;" center>
                            <template #title>
                                <div v-html="subject.csdescribe"></div>
                            </template>
                        </van-cell>
                    </template>
                    <template v-else>
                        <van-cell title-style="flex: 1;min-width: 0;" center>
                            <template #title>
                                <div class="title">正在加载课件</div>
                            </template>
                        </van-cell>
                    </template>
                </template>
	        </template>
		</div>
		<div class="card-container" v-else>
			<courseTree v-model:data="courses" @current-change="viewCourse"></courseTree>
		</div>
		<van-floating-bubble icon="bars" @click="showLessons = !showLessons" />
		<van-popup v-model:show="showLessons" position="left" :style="{ width: '80%', height: '100%',padding:'10px' }" safe-area-inset-top>
			<courseTree v-model:data="courses" @current-change="viewCourse"></courseTree>
		</van-popup>
    </div>
</template>

<script>
import courseApi from '@/framework/api/course.js';
import myCamera from '@/views/components/mobile/Camera.vue';
import courseTree from '@/views/components/mobile/CourseTree.vue';
import MarkDownView from "@/views/components/mobile/MarkDownView.vue";
import baseMixin from "@/framework/mixins/baseMixin.js";
import { contentWidth, contentHeight16x9 } from '@/framework/utils/layout.js';
import { makeAsyncCourseware } from '@/views/components/share/AsyncCourseware.js';

// 课件区三种大体积组件改为异步：PDF（约 2.9MB）、video.js（约 0.7MB）、脚本播放器
// 只在切到对应 coursemodule 时才下载，详见 components/share/AsyncCourseware.js
const myPlayer = makeAsyncCourseware(() => import('@/views/components/mobile/Player.vue'));
const PdfViewer = makeAsyncCourseware(() => import('@/views/components/share/PdfViewer.vue'));
const ScriptCoursePlayer = makeAsyncCourseware(() => import('@/views/components/share/ScriptCoursePlayer.vue'));
export default {
	mixins: [baseMixin],
    data() {
        return {
            loading:false,
            settings:{source:false},
			progress:{progressControl:true},
	        subject:{},
	        cdata: {},
	        courseId:0,
			videoTab:"1",
			tabCurrent:"1",
			lesson:[],
			course:{},
	        courses:[],
			logs:[],
			showFace:false,
            showLessons:false,
			player:null,
            // data() 阶段 DOM 还没渲染，先按视口估算；mounted 里用 contentWidth() 实测覆盖
            width:contentWidth(),
            height:contentHeight16x9(contentWidth()),
        };
    },
    components:{
		myPlayer,
	    myCamera,
	    courseTree,
	    MarkDownView,
	    PdfViewer,
	    ScriptCoursePlayer
	},
    async mounted() {
	    try{
		    this.courseId = this.$route.params.courseid??0;
		    this.subject = await courseApi.getCourseSubject();
		    await this.getCourseTree();
            await this.getData();
	    }catch(e){
		    this.$router.push('/mobile/core/myplan');
	    }
	    // 渲染完成后按容器实测宽度校正播放器尺寸，并跟随视口变化重算
	    this.measurePlayer();
	    window.addEventListener('resize', this.measurePlayer);
	},
	beforeUnmount() {
		window.removeEventListener('resize', this.measurePlayer);
	},
    methods: {
	    measurePlayer() {
		    const width = contentWidth();
		    const height = contentHeight16x9(width);
		    if (width === this.width && height === this.height) return;
		    this.width = width;
		    this.height = height;
		    // Player.vue 对 settings 是 deep watch，对象一变就重建播放器；source 未就绪时不动
		    if (this.settings && this.settings.source) {
			    this.settings = { ...this.settings, width, height };
		    }
	    },
        getData:async function(){
            this.loading = true;
	        if(this.courseId > 0)
	        {
                console.log(this.courseId);
		        this.course = await courseApi.getCourse(this.courseId);
		        this.progress = {
			        progressControl:this.subject.csprogress === 1,
			        currentTime: this.course.logprogress??0
		        };
		        if(this.course.coursemodule === 'video')
		        {
					this.settings = {
						source:this.course?.coursepath??null,
						width:this.width,
						height:this.height,
						autoplay:true
					};
		        }

	        }
            this.loading = false;
		},
	    getCourseTree: async function() {
		    const data = await courseApi.getAllCourse();
		    this.courses = await courseApi.buildCourseTree(data);
	    },
	    viewCourse:function(data){
		    this.courseId = data.courseid
		    this.showLessons = false;
		    this.getData();
	    },
	    record:async function(time,player){
		    this.player = player;
		    await this.execute(async ()=>{
			    const res = await courseApi.recordCourseProgress({
				    courseid:this.courseId,
				    time:time
			    })
			    if(res.faceVerify === 1)
			    {
				    this.player.pause();
				    this.showFace = true;
			    }
		    },null,null)
	    },
	    finish:async function(){
		    await this.execute(async ()=>{
			    await courseApi.finishCourse({
				    courseid:this.courseId
			    })
			    await this.getCourseTree();
		    },null,null);
	    },
	    onScriptComplete: async function () {
		    await this.finish();
	    },
	    onScriptError: function (e) {
		    this.$toast ? this.$toast.fail(e?.message || '脚本课件加载失败') : this.$message?.error(e?.message || '脚本课件加载失败');
	    },
	    faceVerify:async function(face)
	    {
		    await this.execute(async ()=>{
			    const data = await courseApi.verifyCourseFace({
				    courseid:this.courseId,
				    face
			    });
			    this.showFace = false;
			    this.player.play();
		    },null,'人脸检测失败，请重试');
	    }
    }
};
</script>

<style scoped>
.courseTree div{
	padding:10px;
}
/* 可以添加自定义样式 */
.current{
    color: #1E9FFF;
}
.content{
    box-sizing: border-box;
    width: 100%;
    padding: 10px 20px;
    text-align: left;
    line-height: 2;
    color:#333333;
    background-color: #FFFFFF;
	font-size: 16px;
}
:deep(.desc p){
    text-indent: 2em;
}
:deep(.desc img){
    max-width: 100%!important;
    height: auto!important;
}
</style>
