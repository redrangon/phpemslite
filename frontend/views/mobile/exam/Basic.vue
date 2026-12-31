<template>
	<div class="w-full">
        <van-nav-bar :title="basic.basic??''" left-arrow @click-left="$router.back()" placeholder fixed/>
		<div class="card-container">
            <!-- 考场控制台信息 -->
	        <van-space direction="vertical" fill>
	            <van-cell-group v-for="item in menus" :key="item.to" class="menu-list">
	                <van-cell is-link center :to="item.to">
		                <template #title>
			                <div style="font-size: 18px;line-height: 2;">{{ item.title }}</div>
		                </template>
		                <template #label>
			                <div style="font-size: 14px;padding-top:0;">{{ item.label }}</div>
		                </template>
	                    <template #icon>
	                        <van-icon :name="item.icon" size="48" class="icon" />
	                    </template>
	                </van-cell>
	            </van-cell-group>
	        </van-space>
		</div>
    </div>
</template>

<script>
	import examApi from '@/framework/api/exam.js';
    export default {
	name: 'MobileExamBasic',
        data() {
            return {
                basic:{},
	            menus:[]
            };
        },
        async mounted() {
	        this.basic = await examApi.getExamBasic();
            if(this.basic.basicexam?.model === 2)
            {
	            this.$router.replace('/mobile/exam/exam');
	            return;
            }
            const menus = [
	            {title:'课后练习',label:'逐个章节、知识点刷题练习',icon:'label-o',to:'/mobile/exam/exercise'},
	            {title:'强化训练',label:'按遗忘曲线安排复习，巩固掌握',icon:'clock-o',to:'/mobile/exam/drill'},
	            {title:'模拟考试',label:'仿真模拟，体验真实考试环境',icon:'completed-o',to:'/mobile/exam/mock'},
	            {title:'考试记录',label:'强化训练、模拟和正式考试记录',icon:'chart-trending-o',to:'/mobile/exam/history'},
	            {title:'习题收藏',label:'试题收藏 便捷背题',icon:'list-switch',to:'/mobile/exam/favor'},
	            {title:'错题本',label:'练习与考试错题集中重做',icon:'warning-o',to:'/mobile/exam/wrong'}
            ];
            // 全部试题只在全功能模式（model 0）开放，与桌面端考试侧栏一致
            if(this.basic.basicexam?.model === 0)menus.push({title:'全部试题',label:'浏览本考场全部试题与解析',icon:'orders-o',to:'/mobile/exam/question'});
            this.menus = menus;
        },
        methods: {
            //
        }
    };
</script>
<style scoped>
.menu-list div{
	padding:10px 20px;
	font-size: 18px;
	background: transparent;
}
</style>
