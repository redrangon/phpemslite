import http from '@/framework/http'

/**
 * 脚本课程播放接口（学员端）
 *
 * 与后台接口的区别：这里走 Access 权限校验，答案已由服务端裁剪，
 * 判题也必须由服务端完成（前端拿不到 answer）。
 */
const scriptCoursePlayerApi = {
    /**
     * 播放数据 + 当前学习进度
     * @param {Object} params
     * @param {number} params.courseid - 课程 ID（必填）
     * @param {string} params.context - 访问上下文，默认 course
     * @param {number} params.stageid - 阶段 ID（可选）
     */
    getData: (params) => http.post('/scriptcourse/app/player/data', params),

    /**
     * 上报学习进度
     * @param {Object} params
     * @param {number} params.courseid
     * @param {string} params.context
     * @param {number} params.stageid
     * @param {string} params.stepid
     * @param {number} params.version - 客户端课件版本，版本不符时后端返回 versionChanged
     * @param {boolean} params.completed - 是否标记课程完成
     */
    saveProgress: (params) => http.post('/scriptcourse/app/player/progress', params),

    /**
     * 判断题（服务端判，支持单选/多选/填空）
     * @param {Object} params
     * @param {number} params.courseid
     * @param {string} params.blockid
     * @param {*} params.answer - 单选传选项 id，多选传 id 数组，填空传文本
     * @param {number} params.version
     */
    judge: (params) => http.post('/scriptcourse/app/player/judge', params),

    /**
     * 按步骤合成语音
     * @param {Object} params
     * @param {number} params.courseid
     * @param {string} params.stepid
     * @param {number} params.version
     */
    tts: (params) => http.post('/scriptcourse/app/player/tts', params),
};

export default scriptCoursePlayerApi;