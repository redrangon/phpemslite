import http from '@/framework/http'

/**
 * 辅导（Coach）接口。
 *
 * 学员端：项目目录 / 我的辅导 / 项目详情 / 报名 / 阶段 / 课时 / 阶段考试 / 成绩。
 * 后台：项目与阶段编排、学员进度、成绩与阅卷。
 */
const teachMode = () => typeof window !== 'undefined' && window.location.hash.startsWith('#/desktop/teach');
const masterBase = (path) => teachMode() ? path.replace('/coach/master/', '/coach/teach/') : path;

const coachApi = {
    // 学员端
    getCatalog: () => http.post('/coach/app/index'),
    getMyProjects: () => http.post('/coach/app/index/mine'),
    getProjectDetail: (projectId) => http.post('/coach/app/index/detail', { projectId }),
    enrollProject: (projectId) => http.post('/coach/app/index/enroll', { projectId }),
    getStage: (stageId) => http.post('/coach/app/stage', { stageId }),
    getStageEligibility: (stageId) => http.post('/coach/app/stage/eligibility', { stageId }),
    getLessonList: (stageId) => http.post('/coach/app/lesson/playlist', { stageId }),
    getLessonItem: (stageId, courseId) => http.post('/coach/app/lesson/item', { stageId, courseId }),
    saveLessonProgress: (params) => http.post('/coach/app/lesson/progress', params),
    completeLesson: (stageId, courseId) => http.post('/coach/app/lesson/complete', { stageId, courseId }),
    finishLessonVideo: (stageId, courseId) => http.post('/coach/app/lesson/finishvideo', { stageId, courseId }),
    startStageExam: (stageId) => http.post('/coach/app/session/start', { stageId }),
    getExamSession: (sessionId) => http.post('/coach/app/session/data', { sessionId }),
    saveExamSession: (params) => http.post('/coach/app/session/save', params),
    getExamSessionTime: (sessionId) => http.post('/coach/app/session/time', { sessionId }),
    finishExamSession: (params) => http.post('/coach/app/session/finish', params),
    dropExamSession: (sessionId) => http.post('/coach/app/session/drop', { sessionId }),
    getMyHistory: (projectId) => http.post('/coach/app/history/data', { projectId }),
    getHistoryResult: (cehId) => http.post('/coach/app/history/result', { cehId }),

    // 后台
    getProjectList: (params) => http.post(masterBase('/coach/master/project/data'), params),
    // 后台项目详情（学员端详情见上方 getProjectDetail，两者返回结构不同，勿混用）
    getAdminProjectDetail: (projectId) => http.post(masterBase('/coach/master/project/detail'), { projectId }),
    getProjectTeachers: (projectId) => http.post('/coach/master/project/teacherscope', { projectId }),
    saveProjectTeachers: (params) => http.post('/coach/master/project/saveteachers', params),
    saveProject: (params) => http.post('/coach/master/project/save', params),
    deleteProject: (id) => http.post('/coach/master/project/delete', { id }),
    getStageList: (projectId) => http.post(masterBase('/coach/master/project/stages'), { projectId }),
    saveStage: (params) => http.post(masterBase('/coach/master/project/savestage'), params),
    deleteStage: (params) => http.post(masterBase('/coach/master/project/deletestage'), params),
    getStageLessons: (stageId) => http.post(masterBase('/coach/master/project/lessons'), { stageId }),
    saveStageLessons: (params) => http.post(masterBase('/coach/master/project/savelessons'), params),
    getStageExam: (stageId) => http.post(masterBase('/coach/master/project/exam'), { stageId }),
    saveStageExam: (params) => http.post(masterBase('/coach/master/project/saveexam'), params),
    validateStage: (stageId) => http.post(masterBase('/coach/master/project/validate'), { stageId }),
    getOptions: (params) => http.post(masterBase('/coach/master/project/options'), params),
    getMemberList: (params) => http.post(masterBase('/coach/master/member/data'), params),
    getMemberStages: (enrollId) => http.post(masterBase('/coach/master/member/stages'), { enrollId }),
    extendMemberStage: (params) => http.post('/coach/master/member/extend', params),
    getCoachHistoryList: (params) => http.post(masterBase('/coach/master/history/data'), params),
    getCoachHistoryResult: (cehId) => http.post(masterBase('/coach/master/history/result'), { cehId }),
    reviewCoachHistory: (params) => http.post(masterBase('/coach/master/history/review'), params),
}
export default coachApi