<template>
	<el-card shadow="never" class="pagecontent">
		<template #header>
			<span style="font-size:16px;font-weight:600">{{ model.basic }}</span>
		</template>
		<el-form :model="model" label-width="180px">
			<div class="groupTitle">考试范围设定</div>
			<el-form-item v-for="(section, sid) in sections" :key="sid" :label="section.section">
				<el-select v-model="model.basicknows[section.sectionid]" multiple clearable placeholder="请选择"
					style="width:90%">
					<el-option v-for="(knows, kid) in knowses[section.sectionid]" :key="kid" :label="knows.knows"
						:value="knows.knowsid" />
				</el-select>
			</el-form-item>

			<div class="groupTitle">考场配置</div>
			<el-form-item label="配比设定">
				<el-radio-group v-model="model.basicexam.rulemodel">
					<el-radio :value="0">考试范围约束题型配比</el-radio>
					<el-radio :value="1">考试范围不约束题型配比</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="考场模式">
				<el-radio-group v-model="model.basicexam.model">
					<el-radio :value="0">全功能模式【显示试题库】</el-radio>
					<el-radio :value="1">练习模式【不显示试题库】</el-radio>
					<el-radio :value="2">考试模式</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="试题排序">
				<el-radio-group v-model="model.basicexam.changesequence">
					<el-radio :value="0">正式考试不打乱试题</el-radio>
					<el-radio :value="1">正式考试打乱试题</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="模拟考试试卷">
				<el-select v-model="model.basicexam.auto" multiple clearable placeholder="请选择" style="width:90%">
					<el-option v-for="(paper, pid) in papers" :key="pid" :label="paper.exam" :value="paper.examid" />
				</el-select>
			</el-form-item>
			<el-form-item label="模拟考试试卷模板">
				<el-select v-model="model.basicexam.autotemplate" placeholder="请选择" class="w240">
					<el-option value="0" label="整页显示" />
					<el-option value="1" label="一页一题" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试试卷">
				<el-select v-model="model.basicexam.self" multiple clearable placeholder="请选择" style="width:90%">
					<el-option v-for="(paper, pid) in papers" :key="pid" :label="paper.exam" :value="paper.examid" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试试卷模板">
				<el-select v-model="model.basicexam.selftemplate" placeholder="请选择" class="w240">
					<el-option value="0" label="整页显示" />
					<el-option value="1" label="一页一题" />
				</el-select>
			</el-form-item>
			<el-form-item label="正式考试开始时间">
				<el-space>
					<el-date-picker v-model="model.basicexam.opentime" type="datetime" placeholder="选择时间"
						value-format="YYYY-MM-DD HH:mm:ss" />
					<span class="hint">不填写为不限制开始时间</span>
				</el-space>
			</el-form-item>
			<el-form-item label="正式考试结束时间">
				<el-space>
					<el-date-picker v-model="model.basicexam.closetime" type="datetime" placeholder="选择时间"
						value-format="YYYY-MM-DD HH:mm:ss" />
					<span class="hint">不填写为不限制结束时间</span>
				</el-space>
			</el-form-item>
			<el-form-item label="正式考试抽卷规则">
				<el-radio-group v-model="model.basicexam.selectrule">
					<el-radio :value="0">系统随机抽卷</el-radio>
					<el-radio :value="1">用户手动选卷</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="未答完题禁止交卷">
				<el-radio-group v-model="model.basicexam.fullsubmit">
					<el-radio :value="0">关闭</el-radio>
					<el-radio :value="1">开启</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="开考限制">
				<el-space>
					<el-input v-model="model.basicexam.unjointime" class="w100" />
					<span class="hint">（填写分钟数，开考经过设定分钟时间后禁止抽卷，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="限考次数">
				<el-space>
					<el-input v-model="model.basicexam.examnumber" class="w100" />
					<span class="hint">（正式考试最多考试次数，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="切屏次数">
				<el-space>
					<el-input v-model="model.basicexam.screennumber" class="w100" />
					<span class="hint">（考试时允许的切屏次数，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="考场经纬度">
				<el-space>
					<el-input v-model="model.basicexam.examarea" class="w200" />
					<span class="hint">（考场经纬度，不限请填写0，经度、纬度使用英文逗号隔开，如："113.923453,35.281846"）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="经纬度容差">
				<el-space>
					<el-input v-model="model.basicexam.areatolerance" class="w100" />
					<span class="hint">（考试经纬度容差范围，不限请填写0）</span>
				</el-space>
			</el-form-item>
			<el-form-item label="交卷后">
				<el-radio-group v-model="model.basicexam.notviewscore">
					<el-radio :value="0">直接显示分数</el-radio>
					<el-radio :value="1">暂不显示分数</el-radio>
				</el-radio-group>
			</el-form-item>
			<el-form-item label="">
				<el-button type="primary" @click="submitConfig">提交</el-button>
				<el-button @click="getBasic">重置</el-button>
			</el-form-item>
		</el-form>
	</el-card>
</template>
<style scoped>
.groupTitle {
	font-size: 14px;
	font-weight: 600;
	color: var(--el-text-color-primary);
	border-left: 3px solid var(--el-color-primary);
	padding-left: 8px;
	margin: 6px 0 16px;
}
.hint {
	color: var(--el-text-color-secondary);
	font-size: 13px;
}
</style>
<script>
import exam from '@/framework/api/exam.js';
import baseMixin from "@/framework/mixins/baseMixin.js";

export default {
	mixins: [baseMixin],
	data() {
		return {
			model: { basicexam: {}, basicknows: {} },
			subject: null,
			papers: [],
			basicid: 0,
			sections: [],
			knowses: {}
		};
	},
	emits: ['setVal'],
	async created() {
		this.$emit('setVal', {
			bcmus: [
				{ title: '首页', path: '/' },
				{ title: '考试', path: '/exam' },
				{ title: '考场管理', path: '/exam/basic' },
				{ title: '考场配置' }
			]
		});
		this.basicid = this.$route.params.basicid;
		await this.getBasic();
		await this.getSections();
		await this.getknowes();
		await this.getPapers();
	},
	methods: {
		getBasic: async function () {
			await this.execute(async () => {
				const data = await exam.getBasic(this.basicid);
				if (!data.basicknows) data.basicknows = {};
				if (!data.basicexam) data.basicexam = {};
				this.model = data;
			}, null, null);
		},
		getPapers: async function () {
			await this.execute(async () => {
				const data = await exam.getAllPapers({
					search: { subjectid: this.model.basicsubjectid }
				});
				this.papers = data;
			}, null, null);
		},
		getSections: async function () {
			if (this.model.basicsubjectid > 0) {
				this.sections = await exam.getAllSections({ subjectid: this.model.basicsubjectid });
			} else {
				this.sections = [];
			}
		},
		getknowes: async function () {
			if (this.model.basicsubjectid > 0) {
				const res = await exam.getAllKnows({ subjectid: this.model.basicsubjectid });
				const knowses = {};
				for (let x in res) {
					if (!knowses[res[x].sectionid]) knowses[res[x].sectionid] = [];
					knowses[res[x].sectionid].push(res[x]);
				}
				this.knowses = knowses;
			} else {
				this.knowses = {};
			}
		},
		submitConfig: function () {
			this.execute(async () => {
				await exam.modifyBasic({
					basic: {
						basicid: this.model.basicid,
						basicknows: this.model.basicknows,
						basicexam: this.model.basicexam
					}
				});
				await this.getBasic();
			}, '保存成功');
		}
	}
}
</script>