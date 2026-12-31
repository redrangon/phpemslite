// frontend/framework/api/Service.js
import axios from 'axios';
import router from '@/router/index.js';
import {decrypt, encrypt} from '@/framework/security/ajax.js';
import Config from '@/config';
import { useAuthStore } from '@/stores/auth';

const Service = axios.create({
	baseURL: Config.url,
	timeout: 180000,
	withCredentials: true
});

/**
 * 401 单次重试（B15）
 * 场景：本地 token 落后于服务端（例如轮换响应在本标签页丢失、休眠唤醒后内存 token 未同步），
 *       但服务端会话本身仍然有效。
 * 做法：先用裸 axios 拉一次 /user/app/index/data，服务端若认这个 token 就会顺带下发新 token，
 *       拿到后把原请求重放一次；仍失败则交给上层跳登录页。
 * 能力边界（重要）：这个接口本身走 Auth flow，token 完全不匹配时一样返回 401。
 *       所以它只能补「本地与服务端不同步」的场景，救不了「token 已经彻底失效」——
 *       后者服务端会话会保留（不再销毁），用户重新登录即可，代价是不用再连带踢掉其他标签页。
 * 约束：
 * - 每个请求最多重试一次（config._authRetried）；
 * - 只在本地已有 token 时尝试（未登录的公开接口不额外发请求）；
 * - 刷新请求本身不参与重试，避免递归。
 */
let isAuthRefreshing = false;
let authRefreshQueue = [];

const refreshSession = async () => {
	const authStore = getAuthStore();
	const res = await axios.get(Config.url + 'user/app/index/data', {
		headers: {'X-Auth-Token': authStore.token || ''},
		withCredentials: true,
		timeout: 15000
	});
	const body = res.data || {};
	if (body.code !== 200) throw new Error('refresh failed');
	let data = body.data;
	if (body.keyId && body.data) {
		data = decrypt(body.data, body.keyId);
	}
	if (body.token) authStore.updateToken(body.token);
	if (data && data.username) {
		authStore.user = data;
		localStorage.setItem('user', JSON.stringify(data));
	}
	return true;
};

// token刷新锁
let isRefreshing = false;
// 等待队列
let pendingRequests = [];

// 处理等待队列
const processPendingRequests = (token, error) => {
	pendingRequests.forEach(({ config, resolve, reject }) => {
		if (error) {
			reject(error);
		} else {
			// 更新请求头的token
			config.headers['X-Auth-Token'] = token;
			// 还原明文 body：请求拦截器里 data 已被替换成密文，直接重放会被二次加密
			const replay = {...config};
			if (config._rawData !== undefined) replay.data = config._rawData;
			// 重新发送请求
			resolve(Service(replay));
		}
	});
	pendingRequests = [];
};

// 获取最新的authStore实例
const getAuthStore = () => useAuthStore();

// 请求拦截器
Service.interceptors.request.use(async (config) => {
	const authStore = getAuthStore();
	const token = authStore.token;
	// 设置 token
	config.headers['X-Auth-Token'] = token || '';

	// 文件上传：不加密
	if (config.data instanceof FormData) {
		config.headers['Content-Type'] = 'multipart/form-data';
		return config;
	}
	// 普通请求：加密
	if (config.data) {
		try {
			// 保留明文副本，401 重试时用它重新走一遍加密
			config._rawData = config.data;
			config.data = encrypt(config.data); // 包装为 { data: "base64..." }
		} catch (error) {
			return Promise.reject(error);
		}
	}
	return config;
}, (error) => {
	return Promise.reject(error);
});

// 响应拦截器
Service.interceptors.response.use(async (response) => {
	const authStore = getAuthStore();

	// 文件下载：直接处理
	if (response.data instanceof Blob) {
		const contentType = response.headers['content-type'] || '';
		if (contentType.includes('application/json')) {
			response.data = JSON.parse(await response.data.text());
		} else {
			return response.data;
		}
	}

	const resData = response.data;

	// 处理token旋转
	if (resData?.token) {
		// 如果正在刷新token，将当前请求加入等待队列
		if (isRefreshing) {
			return new Promise((resolve, reject) => {
				pendingRequests.push({
					config: response.config,
					resolve,
					reject
				});
			});
		}

		// 开始刷新token
		isRefreshing = true;

		try {
			// 更新token
			authStore.updateToken(resData.token);

			// 处理所有等待的请求
			processPendingRequests(resData.token);

			// 重置刷新状态
			isRefreshing = false;
		} catch (error) {
			// 如果更新失败，reject所有等待的请求
			processPendingRequests('', error);
			isRefreshing = false;
			return Promise.reject(error);
		}
	}

	// 处理加密数据
	if (resData?.keyId && resData?.data) {
		try {
			resData.data = decrypt(resData.data, resData.keyId);
		} catch (error) {
			return Promise.reject(error);
		}
	}

	return resData;
}, async (error) => {
	const status = error?.response?.status;
	const body = error?.response?.data;
	const code = body?.code ?? status;
	const cfg = error?.config || {};
	const authStore = getAuthStore();

	// 服务端 token 轮换可能落在 4xx/5xx 响应上（Disclose 的错误出口同样会下发 token）。
	// 不在这里接收，服务端新 token 就丢了，宽限期一过旧 token 失效 → 无端跳登录。
	if (body?.token) authStore.updateToken(body.token);

	const canRetry =
		code === 401 &&                 // 仅 401
		!cfg._authRetried &&            // 每个请求只重试一次
		!!authStore.token &&            // 曾经登录过才值得尝试刷新
		!cfg.url?.includes('/user/app/index/data'); // 刷新请求本身不重试

	if (canRetry) {
		cfg._authRetried = true;
		try {
			if (isAuthRefreshing) {
				// 已有请求在刷新，排队等结果
				await new Promise((resolve, reject) => {
					authRefreshQueue.push({resolve, reject});
				});
			} else {
				isAuthRefreshing = true;
				try {
					await refreshSession();
					authRefreshQueue.forEach((q) => q.resolve());
					authRefreshQueue = [];
				} catch (e) {
					authRefreshQueue.forEach((q) => q.reject(e));
					authRefreshQueue = [];
					throw e;
				} finally {
					isAuthRefreshing = false;
				}
			}

			// 重放原请求（还原明文 data，由请求拦截器重新加密）
			const replay = {...cfg};
			if (cfg._rawData !== undefined) {
				replay.data = cfg._rawData;
			}
			return Service(replay);
		} catch (e) {
			// 刷新失败：保留原始 401 错误，交给上层跳登录
			return Promise.reject(error);
		}
	}

	return Promise.reject(error);
});

export default Service;