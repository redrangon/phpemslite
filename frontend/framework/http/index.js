// frontend/framework/http/index.js
import axios from '@/framework/http/axios.js';
import router from '@/router';
import {isMobile} from "@/framework/utils/device.js";
import {useAuthStore} from '@/stores/auth.js';

/**
 * 统一错误协议（Error Protocol v1）说明：
 * - code 只允许 400/401/403/404/405/409/422/429/500，成功仍是 code=200；
 * - 401 清本地会话并跳登录（带 redirect），403 跳错误页，其余抛出由页面决定 toast；
 * - 5xx 带 requestId，统一用 describeError() 拼给用户看，便于报障。
 */

// 301/310/311 为兼容旧后端，后续版本移除
const AUTH_CODES = [401, 301, 310, 311];

/**
 * 业务错误标记。
 *
 * 判断「这个 error 是不是我们自己构造的」绝不能看 error.code：
 * axios 的 AxiosError 自带 code（HTTP 4xx 是 'ERR_BAD_REQUEST'），
 * 一旦拿 code 当哨兵，401 一进来就被当成业务错误原样抛出，
 * 下面解析 body.code 并跳登录的分支永远走不到——这就是「弹 401 但不跳登录」的根因。
 */
const BIZ = '_biz';

const authPagePrefixes = ['/desktop/home/auth', '/mobile/auth'];

const loginPath = () => (isMobile() ? '/mobile/auth/login' : '/desktop/home/auth/login');

const onAuthPage = (path) => authPagePrefixes.some((p) => path.startsWith(p));

// 并发 401 只跳一次，避免连续 push 打架
let redirecting = false;

/**
 * 会话失效：清本地态 → 跳登录页（带 redirect，登录成功后回原页）。
 * - 已在登录/注册/找回密码页时不再跳，防止死循环；
 * - 清 token 与 user，否则页面跳走了头部还挂着用户名。
 */
const toLogin = () => {
	const current = router.currentRoute.value;
	if (onAuthPage(current.path)) return;

	try {
		const authStore = useAuthStore();
		authStore.clearUser();
		authStore.clearToken();
	} catch (e) {
		// pinia 尚未就绪（极早期请求）时忽略，跳转仍照常进行
	}

	if (redirecting) return;
	redirecting = true;

	const redirect = current.fullPath && current.fullPath !== '/' ? current.fullPath : null;
	router
		.replace({path: loginPath(), query: redirect ? {redirect} : {}})
		.catch(() => {})
		.finally(() => {
			redirecting = false;
		});
};

/**
 * 跳到错误页。带 requestId 时拼 ?rid=，错误页可一键复制报障编号。
 * 用 replace：错误页不该进浏览器历史，否则「后退」会回到出错状态。
 */
const toErrorPage = (code, requestId) => {
	const query = requestId ? '?rid=' + encodeURIComponent(requestId) : '';
	router.replace('/error/' + code + query).catch(() => {});
};

/**
 * 标记为「已由拦截器接管」：已经跳登录 / 跳错误页，页面层不必再 toast 一次。
 */
const takeover = (err) => {
	err.silent = true;
	return err;
};

/**
 * 构造业务错误：统一打上 BIZ 标记，供 wrapError 识别。
 */
const bizError = (message, code, extra = {}) => {
	const err = new Error(message);
	err[BIZ] = true;
	err.code = code;
	Object.assign(err, extra);
	return err;
};

/**
 * 统一处理响应数据
 * @param {Object} response - Axios 响应对象
 * @returns {*} 业务数据（当 code === 200）
 * @throws {Error} 业务错误或网络错误
 */
const handleResponse = (response) => {
	if (response instanceof Blob) {
		return response;
	}

	const {code, data, error, msg, errcode, requestId, token} = response || {};

	if (code === 200) {
		return data;
	}

	const err = bizError(error || msg || '请求失败', code, {
		errcode: errcode || '',
		requestId: requestId || '',
		data: data ?? null
	});
	if (token) {
		err.token = token;
	}

	if (AUTH_CODES.includes(code)) {
		toLogin();
		throw takeover(err);
	}

	if (code === 403) {
		toErrorPage(403, err.requestId);
		throw takeover(err);
	}

	throw err;
};

/**
 * 统一错误包装器：把 HTTP 层异常转换成带 code 的业务异常
 */
const wrapError = (error) => {
	// 已经是业务错误（我们构造的），直接抛出
	if (error?.[BIZ]) {
		throw error;
	}

	const status = error?.response?.status;
	const body = error?.response?.data;

	// 服务端返回了 JSON 错误体（HTTP 4xx/5xx + {code,error}）
	if (body && typeof body === 'object') {
		const code = Number(body.code || status || 500);
		const err = bizError(body.error || body.msg || '请求失败', code, {
			errcode: body.errcode || '',
			requestId: body.requestId || '',
			data: body.data ?? null,
			status: status || 0
		});

		if (AUTH_CODES.includes(code)) {
			toLogin();
			throw takeover(err);
		}
		if (code === 403) {
			toErrorPage(403, err.requestId);
			throw takeover(err);
		}
		throw err;
	}

	// 纯网络/超时异常
	const displayMsg = import.meta.env.PROD
		? '网络异常，请检查网络后重试'
		: (error.message || '网络错误');

	const networkError = new Error(displayMsg);
	networkError[BIZ] = true;
	networkError.code = status || 0;
	if (import.meta.env.DEV) {
		console.error('[http]', error?.config?.url || '', error);
	}

	throw networkError;
};

/**
 * 通用请求方法
 * @param {string} method - HTTP 方法 ('get', 'post', 'put', 'delete'...)
 * @param {string} url
 * @param {any} [dataOrParams] - GET 用作 params，其他方法用作 data
 * @param {Object} [options] - Axios 配置
 */
const request = async (method, url, dataOrParams = null, options = {}) => {
	const config = {
		withCredentials: true,
		...options
	};

	try {
		let response;

		if (method.toLowerCase() === 'get') {
			response = await axios.get(url, {...config, params: dataOrParams});
		} else {
			response = await axios.post(url, dataOrParams, config);
		}

		return handleResponse(response);
	} catch (error) {
		wrapError(error);
	}
};

/**
 * 把异常转成可以直接展示的文案：有 requestId 时附在末尾。
 */
export const describeError = (error, fallback = '操作失败') => {
	const message = error?.message || fallback;
	return error?.requestId ? `${message}（编号 ${error.requestId}）` : message;
};

// 导出便捷方法（保持你原有的 API 不变）
export const get = (url, options = {}) => request('get', url, null, options);
export const post = (url, data = null, options = {}) => request('post', url, data, options);
export default {get, post, describeError};