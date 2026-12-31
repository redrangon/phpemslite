// 传输加密门面：axios 只认这里导出的 encrypt / decrypt。
//
// 设计约束：
// 1. 默认开启（Config.wasm.enabled=true），但任何一环不成立就静默直通明文，
//    行为与未接入时完全一致——绝不让加密层搞挂业务；
// 2. wasm 包用动态 import 加载：开源版删掉 frontend/framework/wasm/ 与
//    utils/wasmCrypto.js 后依然能正常构建、正常运行（只是不加密）；
// 3. 授权码由后端按当前域名现算下发，前端不硬编码；
// 4. 只用 wasm 做加解密，不做"是否授权"的判定（判定在 PHP 的 BuildMeta）。
import Config from '@/config';

const state = {
	ready: false,
	failed: false,
	reason: '',
	crypto: null
};

const enabled = () => Boolean(Config.wasm && Config.wasm.enabled);

export const isReady = () => state.ready;

// 排障入口：浏览器控制台执行 __wasmCrypto 可看当前加密是否就绪及失败原因
const publish = () => {
	if (typeof window === 'undefined') return;
	window.__wasmCrypto = {
		enabled: enabled(),
		ready: state.ready,
		reason: state.reason,
		domain: window.location.hostname
	};
};

/**
 * 初始化：向后端取当前域名的授权码 -> wasm 校验 -> 就绪。
 * 任何失败只标记降级，不抛错、不阻断启动。
 */
export const init = async () => {
	if (!enabled()) {
		publish();
		return false;
	}
	if (state.ready) return true;

	try {
		const mod = await import('@/framework/utils/wasmCrypto.js');
		const wasmCrypto = mod.default || mod;

		const path = (Config.wasm && Config.wasm.licensePath) || 'core/app/crypto/license';
		const res = await fetch(Config.url + path, {
			method: 'GET',
			credentials: 'include',
			headers: {'X-Auth-Token': localStorage.getItem('token') || ''}
		});
		const body = await res.json();
		const payload = body && body.data ? body.data : {};
		if (!payload.license) {
			throw new Error(payload.error || '后端未下发授权码');
		}

		wasmCrypto.init(window.location.hostname, payload.license);
		state.crypto = wasmCrypto;
		state.ready = true;
		publish();
		return true;
	} catch (e) {
		state.failed = true;
		state.reason = e && e.message ? e.message : String(e);
		publish();
		console.warn('[wasm] 传输加密不可用，已降级为明文：', state.reason);
		return false;
	}
};

export const decrypt = function (data, keyId) {
	if (!enabled() || !state.ready) return data;
	if (typeof data !== 'string' || keyId === undefined || keyId === null) return data;
	try {
		return JSON.parse(state.crypto.decryptData(data, Number(keyId)));
	} catch (e) {
		return {
			code: 400,
			error: '数据解析失败'
		};
	}
};

export const encrypt = function (data) {
	if (!enabled() || !state.ready) return JSON.stringify(data);
	const id = Math.floor(Math.random() * 100);
	try {
		return {data: state.crypto.encryptData(JSON.stringify(data), id), keyId: id};
	} catch (e) {
		// 加密失败退回明文，宁可少一层也不让请求发不出去
		return JSON.stringify(data);
	}
};
