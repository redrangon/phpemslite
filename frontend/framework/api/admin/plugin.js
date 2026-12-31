import http from '@/framework/http'

/**
 * 插件管理 API（后台）
 *
 * 后端：app/Plugin/Controller/Master/{Index,Module}.php
 */
const pluginApi = {
    /**
     * 模块总览：运行环境、插件计数
     */
    getOverview: () => http.post('/plugin/master/index/index'),

    /**
     * 模块列表
     * @param {Object} search
     * @param {string} search.keyword 关键字（key/name/vendor/type）
     * @param {string} search.type system|plugin
     * @param {string} search.status system|enabled|disabled|unregistered
     * @param {number} search.page
     * @param {number} search.limit
     */
    getModules: (search) => http.post('/plugin/master/module/data', search),

    /**
     * 模块详情：监听器、依赖、迁移状态
     * @param {string} key
     */
    getDetail: (key) => http.post('/plugin/master/module/detail', { key }),

    /**
     * 扫描并登记新插件（默认停用）
     */
    scan: () => http.post('/plugin/master/module/scan'),

    enable: (key) => http.post('/plugin/master/module/enable', { key }),
    disable: (key) => http.post('/plugin/master/module/disable', { key }),
    remove: (key) => http.post('/plugin/master/module/remove', { key }),

    /**
     * 钩滤清单：清单 + 代码调用点 + 运行期监听器 + 核对结果
     */
    getHookCheck: () => http.post('/plugin/master/hook/check'),
    getHookCatalog: () => http.post('/plugin/master/hook/catalog'),
}

export default pluginApi