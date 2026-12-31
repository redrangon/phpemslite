<template>
	<div ref="mathContainer">
		<div class="question">
			<div v-if="question.parent && (childIndex === 0)" class="qParent" v-html="question.parent"></div>
			<div class="qBody" v-html="question.question"></div>

			<!-- 主观题 -->
			<template v-if="questionType.questsort === 1"></template>

			<!-- 单选题 -->
			<template v-else-if="questionType.questchoice === 1">
				<div class="selector">
					<div v-for="(selector, sid) in question.questionhtml" :key="sid" class="optCard"
						:class="{ active: answer === selectors[sid], readonly: disabled }"
						@click="pick(selectors[sid])">
						<span class="optLabel">{{ selectors[sid] }}</span>
						<span class="optBody" v-html="selector"></span>
					</div>
				</div>
			</template>

			<!-- 判断题 -->
			<template v-else-if="questionType.questchoice === 4">
				<div class="selector">
					<div class="optCard" :class="{ active: answer === 'A', readonly: disabled }" @click="pick('A')">
						<span class="optLabel">A</span><span class="optBody">正确</span>
					</div>
					<div class="optCard" :class="{ active: answer === 'B', readonly: disabled }" @click="pick('B')">
						<span class="optLabel">B</span><span class="optBody">错误</span>
					</div>
				</div>
			</template>

			<!-- 多选题 -->
			<template v-else-if="questionType.questchoice === 2 || questionType.questchoice === 3">
				<div class="selector">
					<div v-for="(selector, sid) in question.questionhtml" :key="sid" class="optCard"
						:class="{ active: manswer.includes(selectors[sid]), readonly: disabled }"
						@click="pickMulti(selectors[sid])">
						<span class="optLabel">{{ selectors[sid] }}</span>
						<span class="optBody" v-html="selector"></span>
					</div>
				</div>
			</template>

			<!-- 填空题 -->
			<template v-else-if="questionType.questchoice === 5">
				<el-input v-model="answer" :disabled="disabled" class="fillInput" />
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
			selectors: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z']
		}
	},
	props: ['question', 'index', 'questionType', 'childIndex', 'userAnswer', 'disabled'],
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
			},
			immediate: false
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
		update: function () {
			if (this.questionType.questchoice === 2 || this.questionType.questchoice === 3) {
				this.manswer = this.userAnswer ? this.userAnswer.split('') : [];
			}
		},
		pick: function (value) {
			if (this.disabled) return;
			this.answer = value;
		},
		pickMulti: function (value) {
			if (this.disabled) return;
			const index = this.manswer.indexOf(value);
			if (index > -1) {
				this.manswer.splice(index, 1);
			} else {
				this.manswer.push(value);
			}
		}
	}
}
</script>

<style scoped>
.selector {
	display: flex;
	flex-direction: column;
	gap: 10px;
	width: 100%;
	margin: 6px 0 10px;
}
.optCard {
	display: flex;
	align-items: center;
	gap: 10px;
	border: 1px solid var(--el-border-color);
	border-radius: 3px;
	padding: 10px 14px;
	font-size: 16px;
	line-height: 1.9;
	cursor: pointer;
	transition: all .15s;
	background: var(--el-bg-color);
	width: 100%;
	box-sizing: border-box;
}
.optCard:hover {
	border-color: var(--el-color-primary);
}
.optCard.active {
	border-color: var(--el-color-primary);
	background: var(--el-color-primary-light-9);
}
.optCard.readonly {
	cursor: default;
}
.optCard.active .optLabel {
	background: var(--el-color-primary);
	color: #fff;
	border-color: var(--el-color-primary);
}
.optLabel {
	flex: 0 0 24px;
	height: 24px;
	line-height: 22px;
	text-align: center;
	border: 1px solid var(--el-border-color);
	border-radius: 50%;
	font-size: 13px;
}
.optBody {
	flex: 1;
	min-width: 0;
}
.optBody :deep(p) {
	margin: 0;
}
.optBody :deep(img) {
	max-width: 100%;
}
.question {
	line-height: 2.5;
	padding: 2px;
	font-size: 16px;
}
.qParent {
	padding: 10px 5px;
	border-bottom: 1px dashed var(--el-border-color);
	margin-bottom: 6px;
}
.qBody {
	padding: 0 5px 10px;
}
.qBody :deep(p),
.qParent :deep(p) {
	margin: 0;
}
.qBody :deep(img),
.qParent :deep(img) {
	max-width: 100%;
	margin: 10px auto;
}
.fillInput {
	max-width: 420px;
}
</style>