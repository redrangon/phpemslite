<template>
	<div ref="mathContainer">
		<div class="question">
			<div v-html="question.parent" style="padding:10px 5px 10px 5px;" v-if="question.parent && (childIndex === 0)"></div>
			<div v-html="question.question" style="padding:0 5px 10px 5px;"></div>

			<!-- 主观题：已掌握 / 未掌握 -->
			<template v-if="questionType.questsort === 1">
				<div class="optList">
					<div v-for="opt in masterOptions" :key="opt.value" :class="['optCard', { active: answer === opt.value, disabled: disabled }]" @click="pickSingle(opt.value)">
						<span class="optLabel">{{ opt.value }}</span>
						<span class="optDesc">{{ opt.desc }}</span>
					</div>
				</div>
			</template>

			<!-- 单选题 -->
			<template v-else-if="questionType.questchoice === 1">
				<div class="optList">
					<div v-for="(selector, sid) in question.questionhtml" :key="sid" :class="['optCard', { active: answer === selectors[sid], disabled: disabled }]" @click="pickSingle(selectors[sid])">
						<span class="optLabel" v-if="!hideLabel">{{ selectors[sid] }}</span>
						<span class="optDesc">
							<span v-if="question.questionselecttype === 1" v-html="selector"></span>
							<span v-else>{{ selector }}</span>
						</span>
					</div>
				</div>
			</template>

			<!-- 判断题 -->
			<template v-else-if="questionType.questchoice === 4">
				<div class="optList">
					<div v-for="opt in judgeOptions" :key="opt.value" :class="['optCard', { active: answer === opt.value, disabled: disabled }]" @click="pickSingle(opt.value)">
						<span class="optLabel">{{ opt.value }}</span>
						<span class="optDesc">{{ opt.desc }}</span>
					</div>
				</div>
			</template>

			<!-- 多选题 / 不定项 -->
			<template v-else-if="questionType.questchoice === 2 || questionType.questchoice === 3">
				<div class="optList">
					<div v-for="(selector, sid) in question.questionhtml" :key="sid" :class="['optCard', { active: manswer.includes(selectors[sid]), disabled: disabled }]" @click="pickMulti(selectors[sid])">
						<span class="optLabel" v-if="!hideLabel">{{ selectors[sid] }}</span>
						<span class="optDesc">
							<span v-if="question.questionselecttype === 1" v-html="selector"></span>
							<span v-else>{{ selector }}</span>
						</span>
					</div>
				</div>
			</template>

			<!-- 填空题 -->
			<template v-else-if="questionType.questchoice === 5">
				<el-input v-model="answer" :disabled="disabled" placeholder="请输入答案"></el-input>
			</template>

			<template v-else>
				<div>未知题型无法处理</div>
			</template>
		</div>
	</div>
</template>

<script>
export default {
	name: 'question',
	data() {
		return {
			manswer: [],
			selectors: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'],
			masterOptions: [
				{ value: 'A', desc: '已掌握' },
				{ value: 'B', desc: '未掌握' }
			],
			judgeOptions: [
				{ value: 'A', desc: '正确' },
				{ value: 'B', desc: '错误' }
			]
		};
	},
	props: ['question', 'index', 'questionType', 'childIndex', 'userAnswer', 'disabled', 'hideLabel'],
	emits: ['saveAnswer', 'update:userAnswer'],
	computed: {
		answer: {
			get() {
				if (this.questionType.questchoice === 2 || this.questionType.questchoice === 3) {
					if (this.manswer && this.manswer.length > 0) {
						return [...this.manswer].sort().join('');
					}
					return '';
				}
				return this.userAnswer || '';
			},
			set(val) {
				this.$emit('update:userAnswer', val);
				this.$emit('saveAnswer');
			}
		}
	},
	watch: {
		userAnswer: {
			handler() {
				this.update();
			}
		},
		manswer: {
			handler(newVal) {
				if (this.questionType.questchoice === 2 || this.questionType.questchoice === 3) {
					const sortedAnswer = newVal ? [...newVal].sort().join('') : '';
					this.$emit('update:userAnswer', sortedAnswer);
					this.$emit('saveAnswer');
				}
			},
			deep: true
		}
	},
	created() {
		this.update();
	},
	methods: {
		pickSingle(val) {
			if (this.disabled) return;
			this.answer = val;
		},
		pickMulti(val) {
			if (this.disabled) return;
			const idx = this.manswer.indexOf(val);
			if (idx > -1) {
				this.manswer.splice(idx, 1);
			} else {
				this.manswer.push(val);
			}
		},
		update: function () {
			if (this.questionType.questchoice === 2 || this.questionType.questchoice === 3) {
				if (this.userAnswer) {
					this.manswer = this.userAnswer.split('');
				} else {
					this.manswer = [];
				}
			}
		}
	}
};
</script>

<style>
.question {
	line-height: 2.5;
	padding: 2px;
	font-size: 16px;
}

.question p {
	text-indent: 2em;
}

.question img {
	margin: 10px auto;
	max-width: 100%;
}

.optList {
	display: flex;
	flex-direction: column;
	gap: 10px;
	margin: 6px 0 10px;
}

.optCard {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	padding: 12px 14px;
	border: 1px solid #e4e7ed;
	border-radius: 6px;
	background: #ffffff;
	cursor: pointer;
	line-height: 2;
	transition: border-color .2s, background-color .2s, color .2s;
}

.optCard:hover {
	border-color: var(--el-color-primary-light-5);
	background: var(--el-color-primary-light-9);
}

.optCard.active {
	border-color: var(--el-color-primary);
	background: var(--el-color-primary);
	color: #ffffff;
}

.optCard.active .optDesc,
.optCard.active .optLabel {
	color: #ffffff;
}

.optCard.disabled {
	cursor: not-allowed;
	opacity: .9;
}

.optLabel {
	flex: 0 0 22px;
	font-weight: 700;
	text-align: center;
}

.optDesc {
	flex: 1;
	min-width: 0;
}

.optDesc p {
	margin: 0;
}
</style>