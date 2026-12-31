<template>
	<main class="pe-error">
		<section class="pe-error__card">
			<!-- 视觉区：状态码徽标 + 线稿插画。全部内联，不引外部资源 ——
			     错误页如果依赖图片请求，服务端本来就有问题时就是二次失败。 -->
			<div class="pe-error__visual" :class="`is-${code}`">
				<p class="pe-error__badge">{{ code }}</p>
				<svg class="pe-error__art" viewBox="0 0 120 120" role="img" aria-hidden="true">
					<circle cx="60" cy="60" r="46" class="pe-error__ring" />
					<g class="pe-error__glyph">
						<!-- 404：放大镜 + 问号，"找了一圈没找到" -->
						<template v-if="code === 404">
							<circle cx="53" cy="52" r="25" />
							<path d="M71 70l15 15" />
							<path d="M45 46a8 8 0 0 1 16 0c0 5-6 6-8 10" />
							<circle cx="53" cy="63" r="2" class="is-dot" />
						</template>
						<!-- 403：锁 -->
						<template v-else-if="code === 403">
							<rect x="36" y="57" width="48" height="37" rx="7" />
							<path d="M46 57v-11a14 14 0 0 1 28 0v11" />
							<circle cx="60" cy="71" r="4.5" />
							<path d="M60 76v9" />
						</template>
						<!-- 401：钥匙 -->
						<template v-else-if="code === 401">
							<circle cx="45" cy="60" r="15" />
							<circle cx="45" cy="60" r="4" />
							<path d="M60 60h28" />
							<path d="M76 60v10" />
							<path d="M86 60v7" />
						</template>
						<!-- 5xx：闪电 -->
						<template v-else-if="code === 500">
							<path d="M66 28 40 66h16l-4 26 28-38H62l4-26z" />
						</template>
						<!-- 其他：叹号 -->
						<template v-else>
							<path d="M60 36v30" />
							<circle cx="60" cy="80" r="3.5" class="is-dot" />
						</template>
					</g>
				</svg>
			</div>

			<!-- 信息区 -->
			<div class="pe-error__body">
				<h1 class="pe-error__title">{{ meta.title }}</h1>
				<p class="pe-error__summary">{{ message || meta.summary }}</p>

				<p v-if="fromPath" class="pe-error__from">
					你要访问的是 <code>{{ fromPath }}</code>
				</p>

				<div class="pe-error__tips">
					<p class="pe-error__tips-title">你可以试试</p>
					<ul class="pe-error__tips-list">
						<li v-for="(tip, i) in tips" :key="i">{{ tip }}</li>
					</ul>
				</div>

				<p v-if="requestId" class="pe-error__trace">
					<span>错误编号 {{ requestId }}，反馈时提供它，我们能直接定位。</span>
					<button type="button" class="pe-error__copy" @click="copy">
						{{ copied ? '已复制' : '复制' }}
					</button>
				</p>

				<div class="pe-error__actions">
					<a class="pe-error__btn is-primary" :href="primaryHref">{{ primaryText }}</a>
					<button type="button" class="pe-error__btn" @click="back">返回上一页</button>
				</div>
			</div>
		</section>
	</main>
</template>

<script setup>
import {computed, onBeforeUnmount, ref, watchEffect} from 'vue';
import {useRoute, useRouter} from 'vue-router';
import {isMobile} from '@/framework/utils/device.js';

const route = useRoute();
const router = useRouter();

/**
 * 错误页：纯静态渲染，不发任何请求，避免服务端异常时二次失败。
 *
 * 用法：
 *   /error/403                            后端 403 跳转
 *   /error/500?rid=20261216-153012-ab12cd 后端 5xx，带追踪号
 *   /error/404?from=/desktop/master/xxx   路由未命中，由 catchAll 重定向而来
 *
 * META 与后端 lib/Core/ErrorPage.php 的 META 逐字一致，
 * tests/Unit/Core/ErrorPageTest::testMetaMatchesFrontendErrorView 会比对，
 * 改文案必须两边一起改。新增的"建议"文案不属于 META，放在下面的 TIPS 里，
 * 后端兜底页不渲染这部分，因此无需同步。
 */
const META = {
	400: {title: '操作没有完成', summary: '这次请求没有生效，请返回上一页后重试。'},
	401: {title: '登录状态已失效', summary: '请重新登录后再继续操作。'},
	403: {title: '没有访问权限', summary: '这个页面只对具备权限的账号开放，如需开通请联系管理员。'},
	404: {title: '页面走丢了', summary: '你访问的页面不存在，或者已经被移动到别处。'},
	405: {title: '请求方式不被支持', summary: '该地址不接受当前的请求方式。'},
	409: {title: '操作发生冲突', summary: '当前状态不允许这个操作，请刷新后重试。'},
	422: {title: '内容校验未通过', summary: '提交的内容不符合要求，请检查后重试。'},
	429: {title: '操作过于频繁', summary: '请求太快了，请稍后再试。'},
	500: {title: '服务暂时不可用', summary: '服务器开小差了，请稍后再试。'}
};

/** 按状态码给的下一步建议，纯前端文案 */
const TIPS = {
	400: ['返回上一页，重新填写后再提交', '如果反复出现，请联系管理员并提供页面截图'],
	401: ['重新登录后继续操作', '如果刚修改过密码，请用新密码登录'],
	403: ['确认当前账号是否具备该模块权限', '需要开通权限时联系管理员，说明要访问的页面'],
	404: ['检查地址是否拼写正确', '从首页菜单重新进入', '如果链接来自收藏夹，可能已经失效'],
	405: ['从页面上的按钮进入，不要直接修改地址栏', '刷新页面后重试'],
	409: ['刷新页面，确认最新状态后再操作', '如果多人同时操作，请与对方确认'],
	422: ['检查必填项与格式要求后重新提交', '长文本或特殊字符可能触发校验失败'],
	429: ['等待几十秒后再试', '避免连续点击提交按钮'],
	500: ['稍等片刻后刷新页面', '如果持续出现，把错误编号发给管理员']
};

const code = computed(() => {
	const value = parseInt(route.params.code, 10);
	return META[value] ? value : 500;
});
const meta = computed(() => META[code.value] || META[500]);
const tips = computed(() => TIPS[code.value] || TIPS[500]);
const message = computed(() => String(route.query.msg || ''));
const requestId = computed(() => String(route.query.rid || ''));
/** 未匹配路径（catchAll 带过来），仅用于回显，文本插值会自动转义 */
const fromPath = computed(() => {
	const raw = String(route.query.from || '');
	if (!raw) {
		return '';
	}
	return raw.length > 120 ? raw.slice(0, 120) + '…' : raw;
});

const mobile = isMobile();
const isMaster = computed(() => fromPath.value.startsWith('/desktop/master'));

const homeUrl = computed(() => {
	if (mobile) {
		return '/#/mobile';
	}
	// 从后台撞进来的错误回后台工作台，从前台撞进来的回前台首页
	return isMaster.value ? '/#/desktop/master/dashboard' : '/#/desktop/home/core';
});

const loginUrl = computed(() => {
	const base = mobile ? '/#/mobile/auth/login' : '/#/desktop/home/auth/login';
	const target = fromPath.value;
	return target ? `${base}?redirect=${encodeURIComponent(target)}` : base;
});

/** 401 的下一步是登录，其余是回首页 */
const primaryHref = computed(() => (code.value === 401 ? loginUrl.value : homeUrl.value));
const primaryText = computed(() => (code.value === 401 ? '去登录' : '返回首页'));

const copied = ref(false);
const copy = async () => {
	try {
		await navigator.clipboard.writeText(requestId.value);
		copied.value = true;
		window.setTimeout(() => {
			copied.value = false;
		}, 2000);
	} catch (e) {
		// 剪贴板不可用时忽略，用户可手动选中
	}
};

const back = () => {
	if (window.history.length > 1) {
		router.back();
		return;
	}
	window.location.href = homeUrl.value;
};

// 标签页标题带上状态码，多标签时便于区分；离开时还原，避免标题残留在后续页面
const originalTitle = document.title;
watchEffect(() => {
	document.title = `${code.value} ${meta.value.title}`;
});
onBeforeUnmount(() => {
	document.title = originalTitle;
});
</script>

<style scoped>
.pe-error {
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 100vh;
	padding: 24px;
	background: #f0f2f5;
	color: #1f2937;
	font-family: system-ui, -apple-system, 'Microsoft YaHei', sans-serif;
	box-sizing: border-box;
}

.pe-error__card {
	width: 100%;
	max-width: 760px;
	display: grid;
	grid-template-columns: 220px 1fr;
	align-items: center;
	gap: 36px;
	padding: 40px;
	background: #fff;
	border-radius: 12px;
	box-shadow: 0 2px 12px rgba(0, 0, 0, .06);
	box-sizing: border-box;
}

/* ---------- 视觉区 ---------- */

.pe-error__visual {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 12px;
}

.pe-error__badge {
	margin: 0;
	font-size: 44px;
	font-weight: 700;
	line-height: 1;
	letter-spacing: .02em;
	color: #1e9fff;
	font-variant-numeric: tabular-nums;
}

.pe-error__art {
	width: 168px;
	height: 168px;
	fill: none;
	stroke: #1e9fff;
	stroke-width: 3;
	stroke-linecap: round;
	stroke-linejoin: round;
}

.pe-error__ring {
	stroke-opacity: .14;
	stroke-width: 3;
	fill: rgba(2, 117, 110, .04);
}

.pe-error__glyph {
	stroke-width: 4;
}

/* 实心点单独给 fill，否则会被 svg 上的 fill: none 吃掉 */
.pe-error__glyph .is-dot {
	fill: currentColor;
	stroke: none;
}

/* 5xx 用警示色，区别于 4xx 的"你这边可以修正" */
.pe-error__visual.is-500 .pe-error__badge,
.pe-error__visual.is-500 .pe-error__art {
	color: #b45309;
	stroke: #b45309;
}

.pe-error__visual.is-500 .pe-error__ring {
	fill: rgba(180, 83, 9, .05);
}

/* ---------- 信息区 ---------- */

.pe-error__body {
	min-width: 0;
}

.pe-error__title {
	margin: 0;
	font-size: 22px;
	font-weight: 600;
	line-height: 1.4;
}

.pe-error__summary {
	margin: 10px 0 0;
	font-size: 14px;
	line-height: 1.7;
	color: #6b7280;
}

.pe-error__from {
	margin: 12px 0 0;
	font-size: 13px;
	color: #9ca3af;
	word-break: break-all;
}

.pe-error__from code {
	padding: 2px 6px;
	border-radius: 4px;
	background: #f3f4f6;
	color: #4b5563;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
}

.pe-error__tips {
	margin: 20px 0 0;
	padding: 16px 18px;
	border-radius: 8px;
	background: #f8fafb;
	border: 1px solid #eef1f3;
}

.pe-error__tips-title {
	margin: 0 0 8px;
	font-size: 13px;
	font-weight: 600;
	color: #374151;
}

.pe-error__tips-list {
	margin: 0;
	padding-left: 18px;
	font-size: 13px;
	line-height: 1.9;
	color: #6b7280;
}

.pe-error__trace {
	margin: 18px 0 0;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 8px;
	font-size: 12px;
	color: #9ca3af;
}

.pe-error__copy {
	padding: 3px 10px;
	border: 1px solid #d1d5db;
	border-radius: 999px;
	background: #fff;
	color: #6b7280;
	font-size: 12px;
	line-height: 1.6;
	cursor: pointer;
}

.pe-error__copy:hover {
	border-color: #9ca3af;
	color: #374151;
}

.pe-error__actions {
	margin-top: 26px;
	display: flex;
	flex-wrap: wrap;
	gap: 12px;
}

.pe-error__btn {
	height: 40px;
	padding: 0 22px;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	border: 1px solid #d1d5db;
	border-radius: 6px;
	background: #fff;
	color: #374151;
	font-size: 14px;
	line-height: 1;
	text-decoration: none;
	cursor: pointer;
	transition: border-color .15s, color .15s, background-color .15s;
}

.pe-error__btn:hover {
	border-color: #9ca3af;
	color: #111827;
}

.pe-error__btn.is-primary {
	background: #1e9fff;
	border-color: #1e9fff;
	color: #fff;
}

.pe-error__btn.is-primary:hover {
	background: #01635d;
	border-color: #01635d;
	color: #fff;
}

/* 5xx 的主按钮跟着插画走警示色，避免"橙色插画 + 绿色按钮"两套语义 */
.pe-error__visual.is-500 ~ .pe-error__body .pe-error__btn.is-primary {
	background: #b45309;
	border-color: #b45309;
}

.pe-error__visual.is-500 ~ .pe-error__body .pe-error__btn.is-primary:hover {
	background: #92400e;
	border-color: #92400e;
}

/* ---------- 窄屏：单列，插画收到标题上方 ---------- */

@media (max-width: 768px) {
	.pe-error {
		padding: 16px;
		align-items: flex-start;
		padding-top: 10vh;
	}

	.pe-error__card {
		grid-template-columns: 1fr;
		gap: 20px;
		padding: 28px 22px 26px;
		text-align: center;
	}

	.pe-error__visual {
		flex-direction: row;
		justify-content: center;
		gap: 8px;
	}

	.pe-error__badge {
		font-size: 34px;
	}

	.pe-error__art {
		width: 96px;
		height: 96px;
	}

	.pe-error__title {
		font-size: 19px;
	}

	.pe-error__tips {
		text-align: left;
	}

	.pe-error__trace {
		justify-content: center;
	}

	.pe-error__actions {
		flex-direction: column-reverse;
		gap: 10px;
	}

	.pe-error__btn {
		width: 100%;
		height: 44px;
	}
}
</style>