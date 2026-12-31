<template>
	<el-backtop></el-backtop>

	<aside class="mySide">
		<el-card shadow="never" v-if="courses?.length > 0">
			<courseTree v-model:data="courses" @current-change="viewCourse"></courseTree>
		</el-card>
	</aside>

	<main class="frontLayBody">
		<frontBread :tail="currentCategory?.catname" back />
		<el-card shadow="never" class="pagecontent">

			<el-card shadow="never" style="position:relative;" v-if="courseid > 0">
				<el-tabs v-model="tabCurrent">
					<el-tab-pane name="1">
						<template #label><span class="tabtitle">培训课程</span></template>

						<div v-if="loading" style="padding:20px;">
							<el-skeleton :rows="8" animated></el-skeleton>
						</div>
						<template v-else>
							<template v-if="course.coursemodule === 'video'">
								<div v-if="course.coursepath">
									<myPlayer :settings="settings" :action="{ record, finish }" :progress="progress"></myPlayer>
								</div>
								<div v-else>
									<div v-html="course.coursedescribe" class="content"></div>
								</div>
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
								<ScriptCoursePlayer
									:key="courseid"
									:courseid="Number(courseid)"
									mode="study"
									@complete="finish"
									@error="onScriptError"
								/>
							</template>
							<template v-else>
								<div class="content">当前课件为空目录，请在左侧选择您要查看的课件</div>
							</template>
						</template>
					</el-tab-pane>
				</el-tabs>

				<el-tabs v-model="videoTab" v-if="course.coursemodule === 'video'">
					<el-tab-pane name="t1">
						<template #label><span class="tabtitle">课件内容</span></template>
						<div v-html="course?.coursedescribe" class="content"></div>
					</el-tab-pane>
				</el-tabs>
			</el-card>

			<el-card shadow="never" style="position:relative;" v-else>
				<el-tabs v-model="tabCurrent">
					<el-tab-pane name="1">
						<template #label><span class="tabtitle">培训课程</span></template>
						<div class="courseContent">
							<h1 class="courseTitle">{{ subject.cstitle }}</h1>
							<div v-html="subject.csdescribe" class="content"></div>
						</div>
					</el-tab-pane>
				</el-tabs>
			</el-card>
		</el-card>

		<el-dialog
			v-model="showFace"
			title="人脸识别"
			width="500px"
			:close-on-click-modal="false"
			:show-close="false"
			append-to-body
		>
			<myCamera :faceverify="faceVerify" class="w-full"></myCamera>
		</el-dialog>
	</main>
</template>
<script>
import courseApi from '@/framework/api/course.js';
import myCamera from '@/views/components/desktop/Camera.vue';
import courseTree from '@/views/components/desktop/CourseTree.vue';
import baseMixin from '@/framework/mixins/baseMixin.js';
import MarkDownView from '@/views/components/desktop/MarkDownView.vue';
import frontBread from '@/views/components/desktop/menu/Bread.vue';
import { makeAsyncCourseware } from '@/views/components/share/AsyncCourseware.js';

// 课件区三种大体积组件改为异步：PDF（约 2.9MB）、video.js（约 0.7MB）、脚本播放器
// 只在切到对应 coursemodule 时才下载，详见 components/share/AsyncCourseware.js
const myPlayer = makeAsyncCourseware(() => import('@/views/components/desktop/Player.vue'));
const PdfViewer = makeAsyncCourseware(() => import('@/views/components/share/PdfViewer.vue'));
const ScriptCoursePlayer = makeAsyncCourseware(() => import('@/views/components/share/ScriptCoursePlayer.vue'));

export default {
	mixins: [baseMixin],
	data() {
		return {
			currentCategory: {},
			settings: {
				source: false
			},
			progress: {
				progressControl: true
			},
			subject: {},
			cdata: {},
			courseid: 0,
			videoTab: 't1',
			tabCurrent: '1',
			lesson: [],
			course: {},
			courses: [],
			logs: [],
			showFace: false,
			player: null,
			loading: true
		};
	},
	async mounted() {
		try {
			this.subject = await courseApi.getCourseSubject();
			await this.getCourseTree();
			this.currentCategory = await courseApi.getCategory(this.subject?.cscatid ?? 0);
		} catch (e) {
			this.$router.push('/desktop/home/course');
		}
	},
	components: {
		myPlayer,
		myCamera,
		courseTree,
		MarkDownView,
		PdfViewer,
		frontBread,
		ScriptCoursePlayer
	},
	methods: {
		getData: async function () {
			this.loading = true;
			try {
				if (this.courseid) {
					this.course = await courseApi.getCourse(this.courseid);
					this.progress = {
						progressControl: this.subject.csprogress === 1,
						currentTime: this.course.logprogress ?? 0
					};
					if (this.course.coursemodule === 'video') {
						this.settings = { source: this.course?.coursepath ?? null, width: 760, height: 480, autoplay: true };
					}
				}
			} finally {
				this.loading = false;
			}
		},
		getCourseTree: async function () {
			const data = await courseApi.getAllCourse();
			this.courses = await courseApi.buildCourseTree(data);
		},
		viewCourse: function (data) {
			this.courseid = data.courseid;
			this.getData();
		},
		record: async function (time, player) {
			this.player = player;
			await this.execute(async () => {
				const res = await courseApi.recordCourseProgress({
					courseid: this.courseid,
					time: time
				});
				if (res.faceVerify === 1) {
					this.player.pause();
					this.showFace = true;
				}
			}, null, null);
		},
		finish: async function () {
			await this.execute(async () => {
				await courseApi.finishCourse({
					courseid: this.courseid
				});
				await this.getCourseTree();
			}, null, null);
		},
		onScriptError: function (e) {
			this.$message.error(e?.message || '脚本课件加载失败');
		},
		faceVerify: async function (face) {			await this.execute(async () => {
				await courseApi.verifyCourseFace({
					courseid: this.courseid,
					face
				});
				this.showFace = false;
				this.player.play();
			}, null, '人脸检测失败，请重试');
		}
	}
};
</script>
<style src="@/assets/css/desktop/left.css"></style>
<style>
.courseTitle {
	font-size: 18px;
	font-weight: 600;
	text-align: center;
	line-height: 2;
}

.content {
	font-size: 16px;
	padding: 10px;
	line-height: 2;
}

.content p {
	text-indent: 2em;
}

.content img {
	max-width: 100%;
	height: auto;
}
</style>