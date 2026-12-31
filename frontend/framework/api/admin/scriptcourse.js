import http from '@/framework/http'

/**
 * 脚本课程库后台接口
 *
 * 保存/发布都会走服务端 DSL 校验，校验失败时后端返回 422 + errcode=course.script_invalid，
 * data.errors 是逐条 {path, message}，页面直接渲染成错误清单。
 */
const scriptCourseApi = {
    /**
     * 页面初始化：状态/格式字典 + TTS 状态
     */
    getMeta: () => http.post('/scriptcourse/master/library/index', {}),

    /**
     * 脚本列表
     * @param {Object} params
     * @param {string} params.status - '' 全部 / 0 草稿 / 1 已发布
     * @param {string} params.keyword - 标题模糊匹配
     * @param {number} params.page
     * @param {number} params.limit
     */
    getList: (params) => http.post('/scriptcourse/master/library/data', params),

    /**
     * 脚本详情（含源码原文）
     * @param {number} scriptid
     */
    getDetail: (scriptid) => http.post('/scriptcourse/master/library/detail', { scriptid }),

    /**
     * 保存脚本
     * @param {Object} params
     * @param {number} params.scriptid - 0 表示新建
     * @param {string} params.title
     * @param {number} params.subjectid
     * @param {string} params.summary
     * @param {string} params.sourceformat - auto / json / yaml
     * @param {string} params.source - 脚本原文
     */
    save: (params) => http.post('/scriptcourse/master/library/save', params),

    /**
     * 发布（生成版本快照）
     * @param {number} scriptid
     */
    publish: (scriptid) => http.post('/scriptcourse/master/library/publish', { scriptid }),

    /**
     * 删除脚本
     * @param {number} scriptid
     */
    remove: (scriptid) => http.post('/scriptcourse/master/library/delete', { scriptid }),

    /**
     * 生成 AI 提示词
     * @param {Object} params - topic / audience / level / duration / sceneMin / sceneMax / stepMin / stepMax / quizMin / quizMax / format / extra
     */
    buildPrompt: (params) => http.post('/scriptcourse/master/library/prompt', params),

    /**
     * 结构预览（AST）
     * @param {number} scriptid
     */
    preview: (scriptid) => http.post('/scriptcourse/master/library/preview', { scriptid }),

    /**
     * 播放器数据（后台无视权限，含答案）
     * @param {Object} params - scriptid / version
     */
    getPlayer: (params) => http.post('/scriptcourse/master/library/player', params),

    /**
     * DSL 帮助文档
     */
    getHelp: () => http.post('/scriptcourse/master/library/help', {}),

    /**
     * TTS 设置与状态
     */
    getTts: () => http.post('/scriptcourse/master/library/tts', {}),

    /**
     * 保存 TTS 设置
     * @param {Object} params - enabled / provider / apiKey / clearApiKey / endpoint / model / voice / language / chunkChars / maxChars / monthlyCharLimit / rateLimit / timeout
     */
    saveTts: (params) => http.post('/scriptcourse/master/library/ttssave', params),

    /**
     * 试听（返回音频 URL）
     * @param {string} text
     */
    testTts: (text) => http.post('/scriptcourse/master/library/ttstest', { text }),

    /**
     * 清理音频缓存
     */
    clearTtsCache: () => http.post('/scriptcourse/master/library/ttscacheclear', {}),

    /**
     * 按步骤合成语音
     * @param {Object} params - scriptid / stepid / version
     */
    playTts: (params) => http.post('/scriptcourse/master/library/ttsplay', params),

    /**
     * TTS 服务商说明文档
     */
    getTtsHelp: () => http.post('/scriptcourse/master/library/ttshelp', {}),
};

export default scriptCourseApi;