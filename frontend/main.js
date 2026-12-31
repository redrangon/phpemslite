import "@/framework/utils/extension.js"
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import App from './App.vue';
import router from './router';
import loadUI from '@/framework/ui'
import { useAuthStore } from '@/stores/auth.js';
import { init as initWasmCrypto } from '@/framework/security/ajax.js';
import '@/assets/css/main.css'

const app = createApp(App);
async function initApp() {
    await loadUI(app);
    // WASM 传输加密：先拿授权码再挂载；未开启或失败自动降级明文，不阻断启动（排障看控制台 __wasmCrypto）
    await initWasmCrypto();
    const pinia = createPinia();
    app.use(pinia);
    // 已登录时刷新一次用户信息，避免旧缓存缺少 isteacher 等新字段导致角色入口不显示
    if (localStorage.getItem('token')) {
        await useAuthStore(pinia).getCurrentUser();
    }
    app.use(router).mount('#app');
}
initApp();
