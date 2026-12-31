<template>
	<van-popup v-if="modelValue" :show="modelValue" position="bottom" round :style="{height:'82%'}" @update:show="close" @open="load">
		<div class="discussBox">
			<div class="discussHead">
				<span class="discussTitle">题目讨论</span>
				<span class="discussCount">共 {{ total }} 条</span>
				<van-icon name="cross" class="closeIcon" @click="close(false)" />
			</div>

			<div class="scrollBody">
				<div class="noticeLine">{{ auditNotice }}</div>

				<div class="editorBox">
					<van-field
						v-model="content"
						type="textarea"
						rows="3"
						maxlength="500"
						show-word-limit
						:placeholder="replyTo ? `回复 ${replyTo.username}：` : '说说你的思路，或对这道题的疑问'"
					/>
					<div class="editorBar">
						<van-button v-if="replyTo" size="small" @click="replyTo = null">取消回复</van-button>
						<van-button size="small" type="primary" :loading="submitting" @click="submit">提交</van-button>
					</div>
				</div>

				<div class="mineBox" v-if="mine.length">
					<div class="sectionTitle">我的留言（审核状态）</div>
					<div v-for="item in mine" :key="'mine-' + item.id" class="mineItem">
						<div class="mineHead">
							<span :class="['statusTag', item.status === 2 ? 'bad' : 'wait']">{{ item.statusText }}</span>
							<span class="timeText">{{ item.time }}</span>
						</div>
						<div class="contentText">{{ item.content }}</div>
						<div class="mineFoot">
							<span v-if="item.auditNote" class="auditNote">原因：{{ item.auditNote }}</span>
							<van-button size="mini" plain type="danger" @click="remove(item.id)">删除</van-button>
						</div>
					</div>
				</div>

				<div class="sectionTitle">全部讨论</div>
				<div v-if="items.length">
					<div v-for="item in items" :key="item.id" class="postItem">
						<div class="postHead">
							<span class="username">{{ item.username }}</span>
							<span class="timeText">{{ item.time }}</span>
						</div>
						<div class="contentText">{{ item.content }}</div>
						<div class="postFoot">
							<span class="replyBtn" @click="replyTo = item">回复</span>
						</div>
						<div v-if="item.replies && item.replies.length" class="replyList">
							<div v-for="reply in item.replies" :key="reply.id" class="replyItem">
								<span class="username">{{ reply.username }}</span>
								<span class="contentText inline">{{ reply.content }}</span>
							</div>
						</div>
					</div>
					<div class="moreBox" v-if="hasMore">
						<van-button size="small" :loading="loadingMore" @click="loadMore">加载更多</van-button>
					</div>
				</div>
				<van-empty v-else-if="!loading" description="还没有讨论，来说两句吧" />
			</div>
		</div>
	</van-popup>
</template>

<script>
import discussApi from '@/framework/api/discuss.js';
import { showFailToast, showSuccessToast, showConfirmDialog } from 'vant';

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
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '讨论加载失败');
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
			if (data.auditNotice) this.auditNotice = data.auditNotice;
		},
		loadMore: async function () {
			this.loadingMore = true;
			try {
				this.page += 1;
				await this.fetch();
			} catch (e) {
				this.page -= 1;
				if (!e?.silent) showFailToast(e?.message || '加载失败');
			} finally {
				this.loadingMore = false;
			}
		},
		submit: async function () {
			const content = (this.content || '').trim();
			if (!content) {
				showFailToast('请先输入内容');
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
				showSuccessToast(data.message || '留言已提交');
				this.content = '';
				this.replyTo = null;
				this.page = 1;
				await this.fetch();
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '提交失败');
			} finally {
				this.submitting = false;
			}
		},
		remove: async function (postId) {
			try {
				await showConfirmDialog({ title: '删除留言', message: '删除后不可恢复，确定删除吗？' });
			} catch (e) {
				return;
			}
			try {
				const data = await discussApi.deleteDiscuss({
					basicId: this.basicId,
					questionId: this.questionId,
					postId
				});
				showSuccessToast(data.message || '已删除');
				this.page = 1;
				await this.fetch();
			} catch (e) {
				if (!e?.silent) showFailToast(e?.message || '删除失败');
			}
		}
	}
};
</script>

<style scoped>
.discussBox {
	display: flex;
	flex-direction: column;
	height: 100%;
	padding: 12px 14px 0;
}

.discussHead {
	display: flex;
	align-items: center;
	gap: 10px;
	padding-bottom: 10px;
	border-bottom: 1px solid #f2f3f5;
}

.discussTitle {
	font-size: 16px;
	font-weight: 600;
}

.discussCount {
	font-size: 12px;
	color: #969799;
}

.closeIcon {
	margin-left: auto;
	font-size: 18px;
	color: #969799;
}

.scrollBody {
	flex: 1;
	overflow-y: auto;
	padding-bottom: 18px;
}

.noticeLine {
	font-size: 12px;
	color: #969799;
	background: #f6f7f9;
	border-radius: 5px;
	padding: 8px 10px;
	margin: 10px 0;
}

.editorBox {
	margin-bottom: 6px;
}

.editorBar {
	display: flex;
	justify-content: flex-end;
	gap: 8px;
	padding: 8px 0;
}

.sectionTitle {
	font-size: 14px;
	font-weight: 600;
	margin: 14px 0 8px;
	color: #323233;
}

.mineBox {
	background: #fffbf0;
	border: 1px solid #faecd8;
	border-radius: 6px;
	padding: 0 10px 8px;
	margin-top: 10px;
}

.mineItem {
	border-top: 1px dashed #f0e2c8;
	padding: 8px 0;
}

.mineHead {
	display: flex;
	align-items: center;
	gap: 8px;
}

.statusTag {
	font-size: 12px;
	padding: 1px 6px;
	border-radius: 3px;
}

.statusTag.wait {
	color: #ed6a0c;
	background: #fff7e6;
}

.statusTag.bad {
	color: #ee0a24;
	background: #ffeced;
}

.mineFoot {
	display: flex;
	align-items: center;
	gap: 10px;
}

.auditNote {
	font-size: 12px;
	color: #ee0a24;
}

.contentText {
	font-size: 14px;
	line-height: 1.7;
	color: #323233;
	word-break: break-word;
	padding: 4px 0;
}

.contentText.inline {
	display: inline;
	padding: 0;
	font-size: 14px;
}

.postItem {
	border-bottom: 1px solid #f2f3f5;
	padding: 10px 0;
}

.postHead {
	display: flex;
	align-items: center;
	gap: 8px;
}

.username {
	font-size: 14px;
	font-weight: 600;
	color: #323233;
}

.timeText {
	font-size: 12px;
	color: #c8c9cc;
	margin-left: auto;
}

.postFoot {
	display: flex;
	justify-content: flex-end;
}

.replyBtn {
	font-size: 12px;
	color: #667eea;
	padding: 2px 6px;
}

.replyList {
	background: #f7f8fa;
	border-radius: 5px;
	padding: 8px 10px;
	margin-top: 4px;
}

.replyItem {
	font-size: 14px;
	line-height: 1.7;
	color: #646566;
}

.moreBox {
	display: flex;
	justify-content: center;
	padding: 12px 0;
}
</style>