<template>
	<el-card shadow="never" class="pagecontent">
		<div class="statusBar">
			<div class="statusItems">
				<span class="statusItem">
					<span class="label">服务开关</span>
					<el-tag :type="status.enabled ? 'success' : 'info'" size="small">
						{{ status.enabled ? '已开启' : '已关闭' }}
					</el-tag>
				</span>
				<span class="statusItem">
					<span class="label">API Key</span>
					<el-tag :type="status.configured ? 'success' : 'warning'" size="small">
						{{ status.configured ? '已配置' : '未配置' }}
					</el-tag>
				</span>
				<span class="statusItem">
					<span class="label">本月用量</span>
					<span class="value">{{ status.monthChars || 0 }} / {{ status.monthLimit || 0 }} 字</span>
				</span>
				<span class="statusItem">
					<span class="label">音频缓存</span>
					<span class="value">{{ status.cacheFiles || 0 }} 个（{{ cacheSizeText }}）</span>
				</span>
			</div>
			<el-button plain @click="openProviderHelp">更换服务商说明</el-button>
		</div>
	</el-card>

	<el-card shadow="never" class="pagecontent" v-loading="loading">
		<el-form label-width="104px" label-position="left" class="ttsForm">
			<el-form-item label="启用合成">
				<el-switch v-model="form.enabled" active-text="开启后前台可按步骤朗读" />
			</el-form-item>

			<el-form-item label="本机语音">
				<el-switch v-model="form.browserFallback" active-text="云端合成不可用时，允许学员用浏览器本机语音朗读" />
				<div class="ttsHint">
					仅作为降级入口：音色取决于学员设备安装的语音包（Windows / macOS / Android 各不相同），不消耗本服务额度，也不会写入语音缓存。
				</div>
			</el-form-item>

			<el-row :gutter="16">
				<el-col :span="12">
					<el-form-item label="服务商">
						<el-select v-model="form.provider" class="wfull">
							<el-option v-for="item in providers" :key="item.value" :label="item.label" :value="item.value" />
						</el-select>
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="API Key">
						<el-input v-model="form.apiKey" type="password" show-password
							:placeholder="settings.has_api_key ? '当前已配置（' + settings.api_key_masked + '），留空保持不变' : '尚未配置，请填入密钥'" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="接口地址">
						<el-input v-model="form.endpoint" placeholder="模型服务的完整 endpoint" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="模型">
						<el-input v-model="form.model" placeholder="qwen3-tts-flash" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="音色">
						<el-input v-model="form.voice" placeholder="Cherry" />
					</el-form-item>
				</el-col>
				<el-col :span="12">
					<el-form-item label="语种">
						<el-input v-model="form.language" placeholder="Chinese" />
					</el-form-item>
				</el-col>
			</el-row>

			<el-divider content-position="left">额度与限流</el-divider>

			<el-row :gutter="16">
				<el-col :span="8">
					<el-form-item label="单段字数">
						<el-input-number v-model="form.chunkChars" :min="50" :max="2000" :step="50" controls-position="right"
							class="wfull" />
					</el-form-item>
				</el-col>
				<el-col :span="8">
					<el-form-item label="单步上限">
						<el-input-number v-model="form.maxChars" :min="100" :max="20000" :step="100" controls-position="right"
							class="wfull" />
					</el-form-item>
				</el-col>
				<el-col :span="8">
					<el-form-item label="月额度">
						<el-input-number v-model="form.monthlyCharLimit" :min="0" :step="10000" controls-position="right"
							class="wfull" />
					</el-form-item>
				</el-col>
				<el-col :span="8">
					<el-form-item label="每分钟上限">
						<el-input-number v-model="form.rateLimit" :min="1" :max="600" controls-position="right" class="wfull" />
					</el-form-item>
				</el-col>
				<el-col :span="8">
					<el-form-item label="超时秒数">
						<el-input-number v-model="form.timeout" :min="3" :max="120" controls-position="right" class="wfull" />
					</el-form-item>
				</el-col>
			</el-row>

			<div class="tip">
				API Key 只保存在 <code>secret/scriptcourse/tts.php</code>，后台仅显示掩码，不会下发到前台页面。
				单段字数不能超过服务商限制，默认 420；月额度填 0 表示不限制。
			</div>
		</el-form>

		<div class="actions">
			<el-button type="primary" :loading="saving" @click="doSave">保存配置</el-button>
			<el-button :loading="testing" @click="doTest">试听</el-button>
			<el-button :disabled="!settings.has_api_key" @click="clearApiKey">清除 API Key</el-button>
			<el-button @click="doClearCache">清理音频缓存</el-button>
		</div>

		<div v-if="testAudio" class="testBox">
			<div class="testTitle">试听结果：{{ testInfo }}</div>
			<audio :src="testAudio" controls preload="metadata" class="audio" />
		</div>
	</el-card>

	<el-drawer v-model="helpVisible" title="更换 TTS 服务商" size="720px" destroy-on-close>
		<div v-loading="helpLoading" class="markdownBody" v-html="helpHtml"></div>
	</el-drawer>
</template>

<script>
import { ElMessage, ElMessageBox } from 'element-plus';
import scriptCourseApi from '@/framework/api/admin/scriptcourse.js';
import { describeError } from '@/framework/http';

export default {
	data() {
		return {
			loading: false,
			saving: false,
			testing: false,
			settings: {},
			status: {},
			providers: [],
			form: {
				enabled: false,
				browserFallback: true,
				provider: 'aliyun',
				apiKey: '',
				endpoint: '',
				model: '',
				voice: '',
				language: '',
				chunkChars: 420,
				maxChars: 3000,
				monthlyCharLimit: 500000,
				rateLimit: 60,
				timeout: 15,
			},
			testAudio: '',
			testInfo: '',
			helpVisible: false,
			helpLoading: false,
			helpHtml: '',
		};
	},
	computed: {
		cacheSizeText() {
			const bytes = Number(this.status.cacheBytes || 0);
			if (bytes < 1024) return bytes + ' B';
			if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
			return (bytes / 1024 / 1024).toFixed(1) + ' MB';
		},
	},
	async mounted() {
		await this.load();
	},
	methods: {
		load: async function () {
			this.loading = true;
			try {
				const data = await scriptCourseApi.getTts();
				this.applyData(data);
			} catch (e) {
				// 拦截器已提示
			} finally {
				this.loading = false;
			}
		},
		applyData: function (data) {
			const settings = data.settings || {};
			const status = data.status || {};
			this.settings = settings;
			this.status = status;
			this.providers = settings.providers || [];
			this.form = {
				enabled: !!settings.enabled,
				browserFallback: settings.browser_fallback !== false,
				provider: settings.provider || 'aliyun',
				apiKey: '',
				endpoint: settings.endpoint || '',
				model: settings.model || '',
				voice: settings.voice || '',
				language: settings.language || '',
				chunkChars: Number(settings.chunk_chars || 420),
				maxChars: Number(settings.max_chars || 3000),
				monthlyCharLimit: Number(settings.monthly_char_limit || 500000),
				rateLimit: Number(settings.rate_limit || 60),
				timeout: Number(settings.timeout || 15),
			};
		},
		doSave: async function () {
			this.saving = true;
			try {
				const res = await scriptCourseApi.saveTts({
					enabled: this.form.enabled,
					browserFallback: this.form.browserFallback,
					provider: this.form.provider,
					apiKey: this.form.apiKey,
					clearApiKey: 0,
					endpoint: this.form.endpoint,
					model: this.form.model,
					voice: this.form.voice,
					language: this.form.language,
					chunkChars: this.form.chunkChars,
					maxChars: this.form.maxChars,
					monthlyCharLimit: this.form.monthlyCharLimit,
					rateLimit: this.form.rateLimit,
					timeout: this.form.timeout,
				});
				this.applyData({ settings: res.settings, status: res.status });
				ElMessage.success(res.message || '语音配置已保存');
			} catch (e) {
				ElMessage.error(describeError(e, '保存失败'));
			} finally {
				this.saving = false;
			}
		},
		doTest: async function () {
			this.testAudio = '';
			this.testInfo = '';
			this.testing = true;
			try {
				const res = await scriptCourseApi.testTts('你好，欢迎使用脚本课程语音朗读。');
				const first = res.chunks?.[0]?.url || '';
				if (!first) {
					ElMessage.error('合成成功但没有拿到音频地址');
					return;
				}
				this.testAudio = first;
				this.testInfo = `${res.provider} / ${res.model} / ${res.voice} / ${res.chars} 字${res.cached ? '（命中缓存）' : ''}`;
				ElMessage.success('试听音频已生成');
				await this.load();
			} catch (e) {
				ElMessage.error(describeError(e, '试听失败'));
			} finally {
				this.testing = false;
			}
		},
		clearApiKey: async function () {
			try {
				await ElMessageBox.confirm('清除后前台朗读会立刻失效，直到重新填入密钥。确定清除吗？', '清除 API Key', {
					confirmButtonText: '确认清除',
					cancelButtonText: '取消',
					type: 'warning',
				});
			} catch (e) {
				return;
			}
			this.saving = true;
			try {
				const res = await scriptCourseApi.saveTts({
					enabled: this.form.enabled,
					browserFallback: this.form.browserFallback,
					provider: this.form.provider,
					clearApiKey: 1,
					chunkChars: this.form.chunkChars,
					maxChars: this.form.maxChars,
					monthlyCharLimit: this.form.monthlyCharLimit,
					rateLimit: this.form.rateLimit,
					timeout: this.form.timeout,
				});
				this.applyData({ settings: res.settings, status: res.status });
				ElMessage.success('API Key 已清除');
			} catch (e) {
				ElMessage.error(describeError(e, '清除失败'));
			} finally {
				this.saving = false;
			}
		},
		doClearCache: async function () {
			try {
				await ElMessageBox.confirm('清理后已生成的音频需要重新合成，可能消耗额度。确定清理吗？', '清理音频缓存', {
					confirmButtonText: '确认清理',
					cancelButtonText: '取消',
					type: 'warning',
				});
			} catch (e) {
				return;
			}
			try {
				const res = await scriptCourseApi.clearTtsCache();
				this.status = res.status || this.status;
				ElMessage.success(res.message || '已清理');
			} catch (e) {
				ElMessage.error(describeError(e, '清理失败'));
			}
		},
		openProviderHelp: async function () {
			this.helpVisible = true;
			if (this.helpHtml) return;
			this.helpLoading = true;
			try {
				const res = await scriptCourseApi.getTtsHelp();
				this.helpHtml = res.content || '<p class="muted">没找到 docs/tts-provider.md，说明暂不可用。</p>';
			} catch (e) {
				this.helpHtml = '<p class="muted">加载失败，请稍后重试。</p>';
			} finally {
				this.helpLoading = false;
			}
		},
	},
};
</script>

<style scoped>
.statusBar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 16px;
	flex-wrap: wrap;
}
.statusItems {
	display: flex;
	align-items: center;
	gap: 28px;
	flex-wrap: wrap;
}
.statusItem {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	font-size: 13px;
}
.statusItem .label {
	color: var(--el-text-color-secondary);
}
.statusItem .value {
	color: var(--el-text-color-primary);
	font-weight: 600;
}
.wfull { width: 100%; }
.ttsHint {
	margin-top: 4px;
	font-size: 12px;
	line-height: 1.6;
	color: var(--el-text-color-secondary);
}
.ttsForm {
	max-width: 900px;
}
.tip {
	margin: 4px 0 0 104px;
	font-size: 12px;
	line-height: 1.8;
	color: var(--el-text-color-secondary);
}
.tip code {
	padding: 1px 4px;
	border-radius: 3px;
	background: var(--el-fill-color-light);
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
}
.actions {
	margin-top: 18px;
	padding-top: 16px;
	border-top: 1px dashed var(--el-border-color);
	display: flex;
	gap: 10px;
	flex-wrap: wrap;
}
.testBox {
	margin-top: 16px;
	padding: 12px 14px;
	background: var(--el-fill-color-light);
	border-radius: 4px;
}
.testTitle {
	font-size: 13px;
	color: var(--el-text-color-regular);
	margin-bottom: 10px;
}
.audio {
	width: 100%;
	max-width: 520px;
}
.markdownBody {
	font-size: 14px;
	line-height: 1.85;
	color: var(--el-text-color-regular);
}
.markdownBody :deep(h1),
.markdownBody :deep(h2),
.markdownBody :deep(h3) {
	margin: 20px 0 10px;
	font-weight: 600;
	color: var(--el-text-color-primary);
}
.markdownBody :deep(code) {
	padding: 1px 5px;
	border-radius: 3px;
	background: var(--el-fill-color-light);
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px;
}
.markdownBody :deep(pre) {
	padding: 12px 14px;
	border-radius: 4px;
	background: var(--el-fill-color-light);
	overflow: auto;
}
</style>