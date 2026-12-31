<template>
	<el-drawer :model-value="modelValue" title="题目讨论" size="520px" @update:model-value="close" @open="load">
		<div class="discussBox" v-loading="loading">
			<el-alert type="info" :closable="false" show-icon :title="auditNotice"></el-alert>

			<div class="postEditor">
				<el-input
					v-model="content"
					type="textarea"
					:rows="3"
					:maxlength="maxLength"
					show-word-limit
					:placeholder="replyTo ? `回复 ${replyTo.username}：` : '说说你的思路，或对这道题的疑问'"
				></el-input>
				<div class="editorBar">
					<el-button v-if="replyTo" size="small" @click="cancelReply">取消回复</el-button>
					<el-button type="primary" size="small" :loading="submitting" @click="submit">提交</el-button>
				</div>
			</div>

			<div class="mineBox" v-if="mine.length">
				<div class="sectionTitle">我的留言（审核状态）</div>
				<div v-for="item in mine" :key="'mine-' + item.id" class="mineItem">
					<el-tag size="small" :type="item.status === 2 ? 'danger' : 'warning'">{{ item.statusText }}</el-tag>
					<span class="mineContent">{{ item.content }}</span>
					<div class="mineMeta">
						<span>{{ item.time }}</span>
						<span v-if="item.auditNote" class="auditNote">原因：{{ item.auditNote }}</span>
						<el-button link type="danger" size="small" @click="remove(item.id)">删除</el-button>
					</div>
				</div>
			</div>

			<div class="sectionTitle">
				全部讨论
				<span class="totalTip">共 {{ total }} 条</span>
			</div>

			<div v-if="items.length" class="postList">
				<div v-for="item in items" :key="item.id" class="postItem">
					<div class="postHead">
						<span class="username">{{ item.username }}</span>
						<span class="postTime">{{ item.time }}</span>
					</div>
					<div class="postContent">{{ item.content }}</div>
					<div class="postTools">
						<el-button link type="primary" size="small" @click="startReply(item)">回复</el-button>
					</div>
					<div v-if="item.replies && item.replies.length" class="replyList">
						<div v-for="reply in item.replies" :key="reply.id" class="replyItem">
							<span class="username">{{ reply.username }}</span>
							<span class="replyContent">{{ reply.content }}</span>
							<span class="postTime">{{ reply.time }}</span>
						</div>
					</div>
				</div>
				<div class="moreBox" v-if="hasMore">
					<el-button size="small" :loading="loadingMore" @click="loadMore">加载更多</el-button>
				</div>
			</div>
			<el-empty v-else-if="!loading" description="还没有讨论，来说两句吧"></el-empty>
		</div>
	</el-drawer>
</template>

<script>
import discussApi from '@/framework/api/discuss.js';
import { ElMessage, ElMessageBox } from 'element-plus';

export default {
	name: 'discussPanel',
	props: {
		modelValue: { type: Boolean, default: false },
		basicId: { type: [Number, String], default: 0 },
		pointId: { type: [Number, String], default: 0 },
		questionId: { type: [Number, String], default: 0 }
	},
	emits: ['update:modelValue'],
	data() {
		return {
			items: [],
			mine: [],
			total: 0,
			page: 1,
			hasMore: false,
			maxLength: 500,
			auditNotice: '留言提交后需审核通过才会对其他人展示',
			content: '',
			replyTo: null,
			loading: false,
			loadingMore: false,
			submitting: false
		};
	},
	methods: {
		close: function (val) {
			this.$emit('update:modelValue', val);
		},
		load: async function () {
			this.page = 1;
			this.loading = true;
			try {
				await this.fetch();
			} finally {
				this.loading = false;
			}
		},
		fetch: async function () {
			const data = await discussApi.getDiscussList({
				basicId: this.basicId,
				pointId: this.pointId,
				questionId: this.questionId,
				page: this.page,
				limit: 20
			});
			this.items = this.page === 1 ? data.items || [] : this.items.concat(data.items || []);
			this.mine = data.mine || [];
			this.total = Number(data.total) || 0;
			this.hasMore = !!data.hasMore;
			this.maxLength = Number(data.maxLength) || 500;
			if (data.auditNotice) this.auditNotice = data.auditNotice;
		},
		loadMore: async function () {
			this.loadingMore = true;
			try {
				this.page += 1;
				await this.fetch();
			} catch (e) {
				this.page -= 1;
				if (!e?.silent) ElMessage.error(e?.message || '加载失败');
			} finally {
				this.loadingMore = false;
			}
		},
		startReply: function (item) {
			this.replyTo = item;
		},
		cancelReply: function () {
			this.replyTo = null;
		},
		submit: async function () {
			const content = (this.content || '').trim();
			if (!content) {
				ElMessage.warning('请先输入内容');
				return;
			}
			this.submitting = true;
			try {
				const data = await discussApi.createDiscuss({
					basicId: this.basicId,
					pointId: this.pointId,
					questionId: this.questionId,
					content,
					parentId: this.replyTo ? this.replyTo.id : 0
				});
				ElMessage.success(data.message || '留言已提交，审核通过后展示');
				this.content = '';
				this.replyTo = null;
				this.page = 1;
				await this.fetch();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '提交失败');
			} finally {
				this.submitting = false;
			}
		},
		remove: async function (postId) {
			try {
				await ElMessageBox.confirm('删除后不可恢复，确定删除这条留言吗？', '删除留言', { type: 'warning' });
			} catch (e) {
				return;
			}
			try {
				const data = await discussApi.deleteDiscuss({
					basicId: this.basicId,
					questionId: this.questionId,
					postId
				});
				ElMessage.success(data.message || '已删除');
				this.page = 1;
				await this.fetch();
			} catch (e) {
				if (!e?.silent) ElMessage.error(e?.message || '删除失败');
			}
		}
	}
};
</script>

<style scoped>
.discussBox {
	padding: 0 4px;
}

.postEditor {
	margin: 14px 0 18px;
}

.editorBar {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
	padding-top: 8px;
}

.sectionTitle {
	font-size: 14px;
	font-weight: 600;
	color: var(--el-text-color-primary);
	margin: 16px 0 10px;
}

.totalTip {
	font-weight: 400;
	color: #909399;
	font-size: 12px;
	margin-left: 8px;
}

.mineBox {
	background: #fffbf0;
	border: 1px solid #faecd8;
	border-radius: 6px;
	padding: 10px 12px;
}

.mineBox .sectionTitle {
	margin-top: 0;
}

.mineItem {
	font-size: 13px;
	line-height: 1.8;
	border-top: 1px dashed #f0e2c8;
	padding-top: 8px;
	margin-top: 8px;
}

.mineItem:first-of-type + .mineItem,
.mineBox .sectionTitle + .mineItem {
	border-top: none;
	padding-top: 0;
	margin-top: 0;
}

.mineContent {
	margin-left: 8px;
}

.mineMeta {
	display: flex;
	align-items: center;
	gap: 12px;
	color: #909399;
	font-size: 12px;
}

.auditNote {
	color: #e6a23c;
}

.postItem {
	border-bottom: 1px solid #f2f3f5;
	padding: 12px 0;
}

.postHead {
	display: flex;
	align-items: center;
	gap: 10px;
}

.username {
	font-size: 13px;
	font-weight: 600;
	color: #303133;
}

.postTime {
	font-size: 12px;
	color: #a8abb2;
	margin-left: auto;
}

.postContent {
	font-size: 14px;
	line-height: 1.8;
	color: #303133;
	padding: 6px 0 4px;
	word-break: break-word;
}

.postTools {
	display: flex;
	justify-content: flex-end;
}

.replyList {
	background: #f7f8fa;
	border-radius: 6px;
	padding: 8px 10px;
	margin-top: 6px;
}

.replyItem {
	font-size: 13px;
	line-height: 1.8;
	color: #606266;
}

.replyContent {
	margin-left: 6px;
}

.moreBox {
	display: flex;
	justify-content: center;
	padding: 12px 0;
}
</style>