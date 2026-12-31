<template>
	<div class="w-full">
		<div v-if="isReady">
            <!-- 导航栏 -->
			<van-nav-bar :title="session.title" fixed left-arrow placeholder @click-left="$router.go(-1)">
                <template #right>
                    <span style="color: red;font-size: 16px;font-weight: 600;">{{timeString}}</span>
                </template>
            </van-nav-bar>
	        <div class="card-container" style="padding:0;">
	            <template v-if="showFace">
	                <div style="margin-top: 60px;"></div>
	                <van-cell-group inset>
	                    <van-cell title="真人校验" title-style="text-align:center"></van-cell>
	                    <van-cell>
	                        <myCamera :faceverify="faceVerify"></myCamera>
	                    </van-cell>
	                    <van-cell title="请人脸识别校验后继续考试" title-style="text-align:center"></van-cell>
	                </van-cell-group>
	            </template>
	            <template v-else>
	                <swiper :initialSlide="currentId" :modules="[Virtual]" :slides-per-view="1" :space-between="50" virtual @slideChange="onSlideChange" @swiper="onSwiper">
	                    <swiper-slide v-for="(question,qid) in questions" :key="qid" :virtualIndex="qid" style="overflow-y: auto;">
	                        <div style="width:100%;height:calc(100vh - 135px);overflow-y: auto;">
		                        <question :key="question.questionid" v-model:userAnswer="userAnswer[question.questionid]" :index="qid" :question="question" :questionType="typeOf(question.questiontype)" @saveAnswer="saveAnswer"></question>
	                        </div>
	                    </swiper-slide>
	                </swiper>
	            </template>
	        </div>
			<van-popup v-model:show="showPopup" closeable destroy-on-close position="bottom" round>
				<div style="padding: 20px;margin-top: 20px;">
					<van-space v-for="(question,qid) in questions" :key="qid">
						<van-button v-if="signs[qid] && signs[qid] !== ''" class="qindex" type="danger" @click="toCard(qid)">{{ Number(qid) + 1 }}</van-button>
						<van-button v-else-if="userAnswer[question.questionid] && userAnswer[question.questionid] !== ''" class="qindex" type="primary" @click="toCard(qid)">{{ Number(qid) + 1 }}</van-button>
						<van-button v-else class="qindex" @click="toCard(qid)">{{ Number(qid) + 1 }}</van-button>
					</van-space>
				</div>
			</van-popup>
			<van-tabbar v-if="!showFace" :border="true" :placeholder="true" active-color="#323233" safe-area-inset-bottom>
				<van-tabbar-item icon="arrow-left" @click="prevPage">
					上一题
				</van-tabbar-item>
				<van-tabbar-item :icon="signs?.[questions?.[currentId]?.questionid] ? 'star' : 'star-o'" @click="signQuestion(questions[currentId].questionid)">
					标记
				</van-tabbar-item>
				<van-button round style="width:35vw;margin-top: 3px;;" text="交卷" type="primary" @click="submitPaperLayer" />
				<van-tabbar-item icon="bookmark-o" @click="showPopup = !showPopup">
					答题卡
				</van-tabbar-item>
				<van-tabbar-item icon="arrow" @click="nextPage">
					下一题
				</van-tabbar-item>
			</van-tabbar>
        </div>
        <div v-else class="peloading">
	        <van-loading color="#FFFFFF" size="100" vertical>试题加载中...</van-loading>
        </div> 
    </div>
</template>

<script>
import baseMixin from "@/framework/mixins/baseMixin.js";
import examApi from '@/framework/api/exam.js';
import coachApi from '@/framework/api/coach.js';
import storage from '@/framework/utils/storage.js';
import AnswerSaveEngine from '@/framework/exam/AnswerSaveEngine.js';
import clock from '@/framework/utils/clock.js';
import {showConfirmDialog, showFailToast, showToast} from 'vant';
import {ref} from 'vue';
import question from '@/views/components/mobile/ExamQuestion.vue';
import myCamera from '@/views/components/mobile/Camera.vue';
import {Virtual} from 'swiper/modules';
import {Swiper, SwiperSlide} from 'swiper/vue';
import 'swiper/css';

export default {
	mixins: [baseMixin],
    data() {
        return {
            isReady:false,
            mySwiper:{},
            sessionId:'',
            questions:[],
            userAnswer:{},
	        signs:{},
            setting: {},
            session:{},
            user:{},
            member:{},
            questionTypes:{},
            openKeys:ref(),
            leftTime:0,
            clock:null,
            time:0,
            timeString:'',
            basic:ref(),
            leaveNumber:0,
            currentId:0,
            /* 自动保存节奏（脏标记、20-35 秒上传、本机防抖落盘）统一在 AnswerSaveEngine 里，
               组件 data 不再挂 saveTick/answerDirty 这类状态，避免两端各留一份 */
            showPopup:false,
            showFace: false,
            questionNumber:0
        }
    },
    components:{
		question,
        Swiper,
        SwiperSlide,
        myCamera
    },
    setup:function(){
        return {Virtual};
    },
    computed:{
        // 辅导阶段考试复用同一个答题页，只把数据源换成 coach 接口
        isCoach:function(){
            return this.$route.path.includes('/coach/paper/');
        }
    },
    async mounted(){
        this.sessionId = this.$route.params.sessionid;
        const localCache = new storage(this.sessionId);
        // 保存链路与电脑端共用一份实现：脏标记 / 20-35 秒节奏 / 本机防抖落盘 / 失败节流提示
        this.saveEngine = new AnswerSaveEngine({
            storage: localCache,
            getReady: () => this.isReady,
            getSetting: () => this.setting,
            getAnswer: () => this.userAnswer,
            getSigns: () => this.signs,
            save: ({ userAnswer, signs }) =>
                this.isCoach
                    ? coachApi.saveExamSession({
                        sessionId: this.sessionId,
                        userAnswer,
                        signs
                    })
                    : examApi.saveExamSessionAnswer({
                        sessionId: this.sessionId,
                        userAnswer,
                        signs
                    }),
            notify: () => showToast('答案暂未保存到服务器（本机已备份），请检查网络'),
            onFaceRequired: () => {
                this.showFace = true;
            }
        });
		await this.getQuestionTypes();
        await Promise.all([
	        this.getData(),
	        this.getLeftTime()
        ]);
		// 只有「含未上传修改」的本机副本才覆盖服务端：已确认上传过的副本一律以服务端为准，
		// 否则换设备后旧答案会复活，把服务端已经清空的题又写回去
		if(localCache.getPending() && localCache.question && Object.keys(localCache.question).length > 0)
		{
			// 字段名是 userAnswer（大写A），写错成 useranswer 会让本地缓存恢复静默失效
			this.userAnswer = localCache.question??{};
			// 恢复的正是服务端还没收到的修改：立刻置脏，让它按 20-35 秒节奏补传
			this.saveEngine.markDirty();
		}
        // 首次本机落盘 + 抽第一轮上传间隔：间隔严格落在 20-35 秒，之后每轮上传完再抽
        this.saveEngine.init();
        this.isReady = true;
        const options = {
	        time:this.time,
	        leftTime:0,
	        show:(h,m,s) => {
		        this.timeString = h + ':' + m + ':' + s;
		        this.saveEngine.tick();
	        },
	        finish:() => {
		        this.submitPaper();
	        }
        }
        this.clock = new clock(options);
        this.clock.refresh(this.leftTime);
        // 切屏检测挂在 visibilitychange 上，添加与移除必须同一个事件名（历史 bug：加 blur 却移除 visibilitychange）
        if(this.basicExam.screenSwitchNumber && this.basicExam.screenSwitchNumber > 0){
	        document.addEventListener('visibilitychange',this.checkScreen);
        }
    },
    beforeRouteLeave:function(){
        this.clock ? this.clock.clear() : '';
        document.removeEventListener('visibilitychange',this.checkScreen);
        // 离开答题页：先把防抖中的本机备份落盘，脏且就绪时再补传一次，缩小中途退出的丢失窗口
        this.saveEngine.leave();
    },
    beforeUnmount:function(){
        // 清掉本机落盘防抖定时器（状态在引擎里，不挂在组件 data 上）
        this.saveEngine ? this.saveEngine.dispose() : '';
    },
    methods:{
        /* 服务端答案空值是 []，必须是对象才能按题目 id 存键值，否则会得到稀疏数组 */
        asAnswerMap:function(raw){
            return AnswerSaveEngine.toAnswerMap(raw);
        },
        /* 以下三个是页面里的薄委托：模板与子组件的 @answer-change="saveAnswer" 不用改 */
        flushLocal:function(){
            if(this.saveEngine)this.saveEngine.flush();
        },
        uploadAnswer:function(){
            return this.saveEngine ? this.saveEngine.upload() : Promise.resolve();
        },
        onSwiper:function(swiper){
            this.mySwiper = swiper;
        },
        prevPage:function(){
            if(this.mySwiper.activeIndex > 0)
            {
                this.mySwiper.slidePrev();
            }
            else
            {
                showFailToast('已经是第一题了');
            }
        },
        nextPage:function(){
            if(this.mySwiper.activeIndex < this.questions.length - 1)
            {
                this.mySwiper.slideNext();
            }
            else
            {
                showFailToast('已经是最后一题了');
            }
        },
        typeOf:function(questid){
            const types = this.questionTypes || {};
            return types[questid] || {};
        },
        getQuestionTypes:async function(){
            this.questionTypes = await examApi.getQuestionTypes();
        },
        getLeftTime:async function(){
	        const data = this.isCoach
		        ? await coachApi.getExamSessionTime(this.sessionId)
		        : await examApi.getExamSessionLeftTime(this.sessionId);
	        this.leftTime = data.time;
        },
        getData:async function(){
            try{
	            const data = this.isCoach
		            ? await coachApi.getExamSession(this.sessionId)
		            : await examApi.getExamSession(this.sessionId);
	            this.basicExam = data.basicexam;
	            this.setting = data.examsessionsetting;
	            // 字段名与后端一致用小写：写成 examsessionuserAnswer 会永远取不到，
	            // 导致恢复考试时已答内容不回填，且随后的保存会把服务端答案覆盖成空。
	            // 并且必须以「对象」承载：服务端空答案是 []，直接当容器会做出稀疏数组
	            this.userAnswer = this.asAnswerMap(data.examsessionuseranswer);
	            this.session = {
		            title:data.examsession
	            };
	            this.time = data.examsessionsetting.totalTime * 60;
	            this.signs = this.asAnswerMap(data.examsessionsign);
	            this.showType = Number(data.basicexam?.template);
	            if (data.examsessionquestiontypes) this.questionTypes = data.examsessionquestiontypes;
	            this.questions = Object.values(data.examsessionquestion).flat();
                this.questionNumber = this.questions.length;
            }catch (e) {
	            this.$router.go(-1);
            }
        },
        submitPaperLayer:function(){
            showConfirmDialog({
                title: '交卷确认',
                message:
                    '您确定要交卷吗',
            }).then(() => {
                this.submitPaper();
            }).catch(() => { });
        },
        submitPaper:async function(){
            // 交卷前先把防抖中的本机备份落盘，避免交卷瞬间丢失最后一次输入
            this.flushLocal();
            // 交卷后服务端会删掉会话行，先停引擎：避免在途请求拿到「会话不存在」再弹"答案暂未保存"
            this.saveEngine.halt();
            await this.execute( async () => {
	            let data;
	            try
	            {
		            data = this.isCoach
			            ? await coachApi.finishExamSession({ sessionId:this.sessionId, userAnswer:this.userAnswer })
			            : await examApi.finishExamSession({ sessionId:this.sessionId, userAnswer:this.userAnswer });
	            }
	            catch(e)
	            {
		            // 交卷没成功（会话还在），恢复自动保存，别让考生后续作答不再同步
		            this.saveEngine.resume();
		            throw e;
	            }
	            // 交卷已全量提交答案，清掉脏标记，避免离开页面时再补发一次保存
	            this.saveEngine.clearDirty();
	            this.$router.replace(this.isCoach ? '/mobile/coach/result/' + data.cehid : '/mobile/exam/result/' + data.ehid);
            },null,null)
        },
        /* 选项/输入变化：只打脏标记并安排本机备份；服务端上传交给引擎的定时节奏 */
        saveAnswer:function(){
            if(this.saveEngine)this.saveEngine.markDirty();
        },
        goAnchor:function(selector){
            if(this.basicExam.selftemplate === 1 || this.basicExam.autotemplate === 1){
                this.currentId = Number(selector);
                const swiper = document.querySelector('.swiper').swiper;
                swiper.activeIndex = this.currentId - 1
                swiper.slideNext();
            }else{
                document.querySelector(selector).scrollIntoView({
                    behavior: "smooth",
                    block: "start"
                });
            }
        },
        checkScreen:function(){
            if (document.visibilityState === 'visible') {
                if(this.leaveNumber >= this.basicExam.screennumber){
                    this.submitPaper();
                }else{
                    this.leaveNumber ++;
                    showToast('您已切屏'+ this.leaveNumber +'次，达到'+ this.basicExam.screennumber +'次，将自动交卷');
                }
            }
        },
        toCard:function(qid){
            this.currentId = Number(qid)
            this.mySwiper.slideTo(this.currentId);
            this.showPopup = false
        },
        onSlideChange:function(Change){
            this.currentId = Change.activeIndex
            // 切换题目是自然的落盘点：把上一题防抖中的输入立即写盘
            this.flushLocal();
        },
        faceVerify:async function(face){
	        await this.execute( async () => {
		        await examApi.verifyExamFace({
			        sessionId:this.sessionId,
			        face
		        });
		        this.showFace = false;
	        },null,null);
        },
	    signQuestion:function(qid){
		    if(this.signs[qid]){
			    this.signs[qid] = '';
		    }else{
			    this.signs[qid] = qid;
		    }
		    // 标记也要同步到服务器（与答案共用一条保存通道）
		    this.saveAnswer();
		    this.flushLocal();
	    },
    }
};
</script>
<style scoped>
.qindex{
	width: 40px;
	height:40px;
	line-height:40px;
	padding:0;
	margin:5px;
}
</style>
