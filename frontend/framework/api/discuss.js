import http from '@/framework/http'

/**
 * 课后练习讨论（Discuss 插件）。
 *
 * 学员端只有 list / create / delete 三个动作，全部按「考场 + 知识点 + 题目」定位；
 * 留言一律先进待审核，公开列表只返回已通过的留言。
 */
const discussApi = {
    getDiscussList: (params) => http.post('/discuss/app/discuss/list', params),
    createDiscuss: (params) => http.post('/discuss/app/discuss/create', params),
    deleteDiscuss: (params) => http.post('/discuss/app/discuss/delete', params),
    getDiscussAdminList: (params) => http.post('/discuss/master/index/data', params),
    auditDiscuss: (params) => http.post('/discuss/master/index/audit', params),
    batchAuditDiscuss: (params) => http.post('/discuss/master/index/batchaudit', params)
}

export default discussApi