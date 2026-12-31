import http from '@/framework/http'

/**
 * 安全审计后台接口
 */
const auditApi = {
    /**
     * 页面初始化数据：审计开关状态 + 模块/结果/风险字典
     */
    getMeta: () => http.post('/audit/master/log/index', {}),

    /**
     * 审计日志列表
     * @param {Object} params
     * @param {number} params.page
     * @param {number} params.limit
     * @param {string} params.keyword - 用户名 / 动作 / 目标 / IP 模糊匹配
     * @param {string} params.module - 模块，如 user、exam
     * @param {string} params.result - success / failure / denied / error
     * @param {string} params.risk - low / medium / high / critical
     * @param {string} params.start - 起始日期 YYYY-MM-DD
     * @param {string} params.end - 截止日期 YYYY-MM-DD
     */
    getLogList: (params) => http.post('/audit/master/log/data', params),

    /**
     * 单条日志详情（含 detail 与哈希自检）
     * @param {number} logid
     */
    getLogDetail: (logid) => http.post('/audit/master/log/detail', { logid }),

    /**
     * 校验整条哈希链
     */
    verifyChain: () => http.post('/audit/master/log/verify', {}),
};

export default auditApi;