/**
 * 浏览器本机语音朗读（Web Speech API）。
 *
 * 用途：云 TTS 没开启（或后台不允许调用云端）时，给学员一个"本机朗读"的兜底入口。
 * 特点：完全在本地合成，不消耗服务端额度，但音色取决于设备安装的语音包，跨设备不一致，
 * 所以界面上要明确标成"本机朗读"，不能把它当成课程配音。
 *
 * 已知限制（不要试图在这里抹平）：
 * - iOS 静音开关打开时可能没有声音，只能由用户自己发现；
 * - 部分设备没有中文语音包，`loadVoices()` 返回 false 时不要显示入口；
 * - Chrome 对单条 utterance 有时长/长度上限，长文本必须切段排队，否则念到一半会停；
 * - `speechSynthesis` 是全局单例，换步骤、关闭播放器、开始播放云端音频前都必须 stop()。
 */

/** 单段上限：超过就切，避免 Chrome 中途静音 */
const MAX_SEGMENT = 120;

const isSupported = () =>
	typeof window !== 'undefined' &&
	'speechSynthesis' in window &&
	typeof window.SpeechSynthesisUtterance === 'function';

const synth = () => (isSupported() ? window.speechSynthesis : null);

/** 当前可用的中文语音；没有就返回 null */
const pickVoice = () => {
	const s = synth();
	if (!s) return null;
	const voices = s.getVoices() || [];
	return (
		voices.find(v => /^zh[-_]?CN/i.test(v.lang)) ||
		voices.find(v => /^zh/i.test(v.lang)) ||
		null
	);
};

/**
 * 等待语音列表加载（首次 getVoices() 常是空数组），返回是否有中文语音。
 * @param {number} timeout 最长等待毫秒数
 * @returns {Promise<boolean>}
 */
const loadVoices = (timeout = 1500) =>
	new Promise(resolve => {
		const s = synth();
		if (!s) {
			resolve(false);
			return;
		}
		if ((s.getVoices() || []).length > 0) {
			resolve(!!pickVoice());
			return;
		}
		let settled = false;
		const finish = () => {
			if (settled) return;
			settled = true;
			s.removeEventListener?.('voiceschanged', finish);
			clearTimeout(timer);
			resolve(!!pickVoice());
		};
		const timer = setTimeout(finish, timeout);
		if (typeof s.addEventListener === 'function') {
			s.addEventListener('voiceschanged', finish);
		} else {
			s.onvoiceschanged = finish;
		}
	});

const HARD_BREAK = /[。！？!?；;\n]+/;
const SOFT_BREAK = /[，,、：:]/;

/** 把长文本切成适合单条朗读的片段 */
const splitText = text => {
	const clean = String(text || '').replace(/\r\n/g, '\n').trim();
	if (!clean) return [];
	const segments = [];
	clean.split(HARD_BREAK).forEach(sentence => {
		const part = sentence.trim();
		if (!part) return;
		if (part.length <= MAX_SEGMENT) {
			segments.push(part);
			return;
		}
		let buffer = '';
		part.split(SOFT_BREAK).forEach(clause => {
			const piece = clause.trim();
			if (!piece) return;
			if ((buffer + piece).length > MAX_SEGMENT && buffer) {
				segments.push(buffer);
				buffer = '';
			}
			if (piece.length > MAX_SEGMENT) {
				for (let i = 0; i < piece.length; i += MAX_SEGMENT) {
					segments.push(piece.slice(i, i + MAX_SEGMENT));
				}
				return;
			}
			buffer += piece;
		});
		if (buffer) segments.push(buffer);
	});
	return segments;
};

/** 当前这轮朗读的令牌，用于丢弃旧的 onend/onerror 回调 */
let speakToken = 0;

/**
 * 开始朗读。
 * @param {string} text
 * @param {Object} [options]
 * @param {number} [options.rate] 语速，默认 1
 * @param {Function} [options.onStart] 真正开始发声时触发
 * @param {Function} [options.onEnd] 全部读完时触发
 * @param {Function} [options.onError] 出错时触发（参数为 Error）
 * @returns {boolean} 是否成功排队
 */
const speak = (text, options = {}) => {
	const s = synth();
	if (!s) return false;
	const segments = splitText(text);
	if (!segments.length) return false;

	stop();
	const token = ++speakToken;
	const voice = pickVoice();
	const rate = typeof options.rate === 'number' && options.rate > 0 ? options.rate : 1;

	let index = 0;
	const next = () => {
		if (token !== speakToken) return;
		if (index >= segments.length) {
			options.onEnd?.();
			return;
		}
		const utterance = new window.SpeechSynthesisUtterance(segments[index]);
		index += 1;
		utterance.lang = voice?.lang || 'zh-CN';
		if (voice) utterance.voice = voice;
		utterance.rate = rate;
		utterance.onend = next;
		utterance.onerror = event => {
			// canceled / interrupted 是我们自己 stop() 造成的，不算错误
			if (token !== speakToken) return;
			const reason = event?.error || '';
			if (reason === 'canceled' || reason === 'interrupted') return;
			options.onError?.(new Error(reason || '本机语音朗读失败'));
		};
		if (index === 1) options.onStart?.();
		s.speak(utterance);
	};
	next();
	return true;
};

/** 立即停止并清空队列 */
const stop = () => {
	speakToken += 1;
	const s = synth();
	if (!s) return;
	try {
		s.cancel();
	} catch (e) {
		// 部分浏览器在未初始化时 cancel 会抛错，忽略
	}
};

export { isSupported, loadVoices, speak, stop, splitText };