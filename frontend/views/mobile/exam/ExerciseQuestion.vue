<template>
	<div class="w-full">
        <van-nav-bar title="章节练习" left-arrow @click-left="$router.back()" fixed placeholder>
            <template #right>
                <span class="navAction" @click="clearRecords">清空</span>
            </template>
        </van-nav-bar>
        <transition :name="action" :mode="mode">
	        <div class="card-container" v-if="isReady">
	            <div style="padding-bottom:40px;background: #FFFFFF;">
	                <question :key="(question.questionid || 0) + '-' + retryKey" :index="page.current-1" v-model:userAnswer="userAnswer" :question="question" :questionType="questionType" :disabled="submitted" @saveAnswer="saveAnswer"></question>
	                <div style="padding: 0 10px;">
	                    <template v-if="!submitted && isManual">
	                        <van-button type="primary" block :loading="submitting" @click="submitAnswer">查看答案</van-button>
	                    </template>
	                    <template v-else-if="!submitted && isMulti">
	                        <van-button type="primary" block :loading="submitting" @click="submitAnswer">选择完毕</van-button>
	                    </template>
	                    <template v-else-if="!submitted && isFill">
	                        <van-button type="primary" block :loading="submitting" @click="submitAnswer">作答完毕</van-button>
	                    </template>
		                    <div v-if="submitted && result">
		                        <template v-if="isManual">
		                            <div class="question" v-html="result.answer || '无参考答案'"></div>
		                        </template>
		                        <template v-else>
		                            <div class="resOk" v-if="result.correct === true">恭喜您回答正确！</div>
		                            <div class="resBad" v-else-if="result.correct === false">回答错误，正确答案是{{ result.answer }}，您选择了{{ lastAnswerText }}</div>
		                            <div class="resInfo" v-else>本题暂无法自动判定</div>
		                        </template>
		                        <div class="retryRow">
		                            <van-button size="small" plain type="primary" @click="retryAnswer">再答一次</van-button>
		                        </div>
		                        <div v-html="result.explain" class="question" v-if="result.explain"></div>
		                    </div>
	                    <div class="statBar" v-if="stats">
	                        <span>已答 {{ stats.answered }}</span>
	                        <span>正确 {{ stats.right }}</span>
	                        <span>错误 {{ stats.wrong }}</span>
	                        <span>正确率 {{ stats.accuracy }}%</span>
	                    </div>
	                    <div class="discussEntry" v-if="submitted && result" @click="showDiscuss = true">
	                        <span class="discussEntryTitle">同学怎么说</span>
	                        <span class="discussEntryCount">{{ discussCount }}</span>
	                        <span class="discussEntryArrow"></span>
	                    </div>
	                </div>
	            </div>
	        </div>
            <div v-else>
                <van-loading size="100" color="#FFFFFF" vertical>试题加载中...</van-loading>
            </div>
        </transition>
		<van-popup v-model:show="showPicker" destroy-on-close round position="bottom">
            <van-picker v-model="pickerValue" :columns="columns" @cancel="showPicker = false" @confirm="pickerConfirm" />
        </van-popup>
		<discuss-panel v-model="showDiscuss" :basicId="basic.basicid || 0" :pointId="pointid" :questionId="question.questionid || 0"></discuss-panel>
		<van-action-bar placeholder>
			<van-action-bar-button icon="arrow-left" type="primary" text="上一题" @click="prevPage"></van-action-bar-button>
			<van-action-bar-button :icon="question.isfavor?'star':'star-o'" type="primary" text="收藏" @click="onFavor"/>
			<van-action-bar-button icon="bookmark-o" type="primary" text="跳题" @click="showPicker = true"/>
			<van-action-bar-button icon-position="right" icon="arrow" type="primary" text="下一题" @click="nextPage"></van-action-bar-button>
		</van-action-bar>
    </div>    
</template>
<script>
    import question from '@/views/components/mobile/Question.vue';
    import discussPanel from '@/views/components/mobile/exam/DiscussPanel.vue';
    import discussApi from '@/framework/api/discuss.js';
    import examApi from "@/framework/api/exam.js";
    import baseMixin from "@/framework/mixins/baseMixin.js";
    import { useAuthStore } from '@/stores/auth.js';
    import { showFailToast, showSuccessToast, showConfirmDialog } from 'vant';
    export default {
	    mixins: [baseMixin],
        data() {
            return {
                page:{current:1,limit:1,total:1},
                showPicker:false,
                showDiscuss:false,
                discussCount:0,
                pickerValue:[],
                basic:{},
                question:{},
	            questionTypes:{},
                questionType:{},
	            pointid:0,
            queryQuestionId:0,
            // 错题本「重做本题」带 redo=1 进来：首屏不回填上次作答
            redoMode:false,
            // 重做/清空后靠 key 重建答题组件，清掉其内部选中态
            retryKey:0,
                userAnswer:null,
	            point:{},
                result:null,
                stats:null,
	            isReady:false,
                submitting:false,
                clearing:false,
                selectors:['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'],
                columns:[],
                total:0,
                action:'',
                mode:''
            };
        },
        components:{question,discussPanel},
        computed:{
            submitted(){ return !!this.result; },
            isManual(){ return this.questionType.questsort === 1; },
            isMulti(){ return this.questionType.questchoice === 2 || this.questionType.questchoice === 3; },
            isFill(){ return this.questionType.questchoice === 5; },
            lastAnswerText(){
                const raw = this.result?.lastAnswer || this.userAnswer || '';
                if(this.isMulti && /^[A-Za-z]+$/.test(raw)){
                    return [...new Set(raw.toUpperCase().split(''))].sort().join('');
                }
                return raw;
            }
        },
        async mounted() {
			this.basic = useAuthStore().basic || {};
			this.pointid = this.$route.params.pointid;
	        // 错题本「重做本题」带 qid 进来：只首屏按题定位
	        this.queryQuestionId = Number(this.$route.query.qid) || 0;
	        // redo=1 表示本次是重做，首屏不回填上次作答结果
	        this.redoMode = Number(this.$route.query.redo) === 1;
	        this.questionTypes = await examApi.getQuestionTypes();
	        const data = await examApi.getExerciseProgress(this.pointid);
	        this.page.current = data.number > 0 ? data.number : 1;
	        await this.getData();
		},
        methods: {
            loadDiscussCount: async function () {
                // 答完题后静默取讨论总数，用于答案下方入口角标；失败不打扰用户
                if (!this.submitted || !this.basic.basicid || !this.question.questionid) {
                    this.discussCount = 0;
                    return;
                }
                try {
                    const data = await discussApi.getDiscussList({
                        basicId: this.basic.basicid || 0,
                        pointId: this.pointid,
                        questionId: this.question.questionid || 0,
                        page: 1,
                        limit: 1
                    });
                    this.discussCount = Number(data.total) || 0;
                } catch (e) {
                    // 静默
                }
            },
            getData:async function(){
	            this.isReady = false;
	            if(this.$refs.page)
	            {
		            this.$refs.page.scrollTo({top:0});
	            }
	            await this.execute( async () => {
		            const timestamp = Date.now();
		            const params = {
			            page:this.page.current,
			            pointid:this.pointid,
			            limit:1
		            };
		            if(this.queryQuestionId > 0){
			            params.questionid = this.queryQuestionId;
			            this.queryQuestionId = 0;
		            }
		            const data = await examApi.getExerciseQuestion(params);
		            this.question = data.question;
		            this.page.current = data.page;
		            this.page.total = data.total;
					this.total = data.total;
		            this.questionType = this.questionTypes[this.question.questiontype] || {};
		            this.stats = data.stats || null;
		            // 服务端回填上次作答：直接展示结果；redo 模式本次不回填，留给用户重新作答
		            if(data.state && !this.redoMode){
			            this.userAnswer = data.state.answer || '';
			            this.result = {
				            correct: data.state.correct,
				            answer: this.question.questionanswer,
				            explain: this.question.questiondescribe,
				            mode: this.questionType.questsort === 1 ? 'manual' : 'auto',
				            lastAnswer: data.state.answer || ''
			            };
		            }else{
			            this.userAnswer = null;
			            this.result = null;
		            }
		            // redo 只对首屏这一题生效，后续翻页恢复正常的回填逻辑
		            this.redoMode = false;
		            this.loadDiscussCount();
		            const ltime = 500 + timestamp - Date.now();
		            if(ltime > 0)await this.delay(ltime);
		            this.isReady = true;
	            },null,null);
            },
            saveAnswer:function(){
                // 单选、判断题选中即提交；多选与填空、主观题走按钮
                if(this.submitted || this.submitting)return;
                if(this.isManual || this.isMulti || this.isFill)return;
                this.submitAnswer();
            },
            submitAnswer:async function(){
	            if(this.submitting)return;
	            const answer = typeof this.userAnswer === 'string' ? this.userAnswer : '';
	            if(!this.isManual && !answer){
		            showFailToast('请先作答');
		            return;
	            }
	            this.submitting = true;
	            try{
		            const data = await examApi.answerExerciseQuestion({
			            pointid: this.pointid,
			            questionid: this.question.questionid,
			            answer
		            });
		            this.stats = data.stats || this.stats;
		            this.page.total = data.total || this.page.total;
		            this.result = {
			            correct: data.correct,
			            answer: data.answer,
			            explain: data.explain,
			            mode: data.mode,
			            lastAnswer: answer
		            };
		            this.loadDiscussCount();
	            }catch(e){
		            if(!e?.silent)showFailToast(e?.message || '提交失败，请稍后再试');
	            }finally{
		            this.submitting = false;
	            }
            },
            // 单题重做：只清本地作答态，重新进入可作答状态；提交仍走 answer 接口累加记录
            retryAnswer:function(){
	            this.userAnswer = null;
	            this.result = null;
	            this.discussCount = 0;
	            this.retryKey++;
            },
            clearRecords:async function(){
	            try{
		            await showConfirmDialog({
			            title:'清空练习记录',
			            message:'将清空本知识点（含强化训练排期）的练习记录，正式考试成绩不受影响。'
		            });
	            }catch(e){
		            return;
	            }
	            this.clearing = true;
	            try{
		            const data = await examApi.clearExerciseRecords(this.pointid);
		            showSuccessToast(data.message || '已清空练习记录');
		            this.userAnswer = null;
		            this.result = null;
		            this.retryKey++;
		            this.page.current = 1;
		            await this.getData();
	            }catch(e){
		            if(!e?.silent)showFailToast(e?.message || '清空失败，请稍后再试');
	            }finally{
		            this.clearing = false;
	            }
            },
            prevPage:function(){
                if(this.page.current>1)
                {
                    this.page.current--;
                    this.getData();
                }
                else
                {
                    showFailToast('已经是第一题了'); 	
                }
            },
            nextPage:function(){
                if(this.page.current<this.page.total)
                {
                    this.page.current++;
                    this.getData();
                }
                else
                {
                    showFailToast('已经是最后一题了'); 	
                }
            },
            pickerConfirm:function(){
                this.page.current = this.pickerValue[0];
                this.showPicker = false;
                this.getData();
            },
            onFavor:async function(){
	            if(this.question.isfavor){
		            await examApi.unFavorQuestion(this.question.questionid);
		            this.question.isfavor = false;
	            }else{
		            await examApi.favorQuestion(this.question.questionid);
		            this.question.isfavor = true;
	            }
            },
            delay:function(ms){
                return new Promise(resolve => setTimeout(resolve, ms));
            }          
        },
        watch:{
        	showDiscuss:function(val){
                if(!val)this.loadDiscussCount();
            },
        	total:function(){
                const columns = [];
                for(let i=1;i<=this.total;i++)
                {
                    columns.push({text:`第${i}题`,value:i});
                }
                this.columns = columns;
            },
            isReady:function(val){
                this.action = val?'':'slide-left';
            }
        }
    };
</script>
<style scoped>
.question {
	line-height: 2;
	font-size:16px;
	background: #ffffff;
	padding: 15px 10px;
	border-radius: 5px;
	margin-bottom: 10px;
}
.resOk {
	background-color: #16b777;
	padding: 10px 15px;
	color: whitesmoke;
	border-radius: 5px;
	margin-bottom: 10px;
}
.resBad {
	background-color: #ee0a24;
	padding: 10px 15px;
	color: whitesmoke;
	border-radius: 5px;
	margin-bottom: 10px;
}
.resInfo {
	background-color: #969799;
	padding: 10px 15px;
	color: whitesmoke;
	border-radius: 5px;
	margin-bottom: 10px;
}
.statBar {
	display: flex;
	gap: 14px;
	flex-wrap: wrap;
	color: #646566;
	font-size: 14px;
	padding: 8px 0;
}
.retryRow {
	padding: 4px 0 10px;
}
.navAction {
	font-size: 14px;
	padding: 0 6px;
	color: #ffffff;
}
.discussEntry {
	display: flex;
	align-items: center;
	gap: 8px;
	width: 100%;
	min-height: 44px;
	padding: 0 12px;
	margin: 2px 0 10px;
	border: 1px solid #d8dcf8;
	border-radius: 8px;
	background: #ffffff;
	color: #6663cd;
	font-size: 14px;
	font-weight: 600;
	cursor: pointer;
}
.discussEntryTitle {
	flex: 1;
	text-align: left;
}
 .discussEntryCount {
	min-width: 22px;
	height: 20px;
	padding: 0 7px;
	border-radius: 10px;
	background: #eef0fd;
	color: #6663cd;
	font-size: 12px;
	font-weight: 600;
	line-height: 20px;
	text-align: center;
}
.discussEntryArrow {
	flex: 0 0 7px;
	width: 7px;
	height: 7px;
	border-top: 1.5px solid #94a3b8;
	border-right: 1.5px solid #94a3b8;
	transform: rotate(45deg);
}
</style>