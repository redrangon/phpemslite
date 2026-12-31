import http from '@/framework/http'
const examBase = () => location.hash.startsWith('#/desktop/teach') ? '/exam/teach' : '/exam/master'
const eb = (url) => examBase() + url
import paper from "@/views/mobile/exam/Paper.vue";
const examApi = {
    questionSort: { "0": '客观题', "1": '主观题' },
    questionChoice: [{ "1": "单选", "2": "多选", "3": "不定项选", "4": "判断", "5": "定值填空题" }, { '101': '编辑器', '102': '文件上传' }],
    selectors:['A','B','C','D','E','F','G','H','I','J','K','L','M','N','O','P','Q','R','S','T','U','V','W','X','Y','Z'],
    getBasicList: (params) => http.post(`${examBase()}/basic/data`,params),
    getExamHistoryList: (params) => http.post(`${examBase()}/history/data`,params),
    getExamHistoryDetail: (ehId) => http.post(`${examBase()}/history/detail`,{ehId}),
    delExamHistory: (params) => http.post(`${examBase()}/history/delete`,params),
    exportExamHistory:(params) => http.post(`${examBase()}/history/export`,params,{
        responseType: 'blob'
    }),
    getExamHistoryLog: (ehId) => http.post(`${examBase()}/history/log`,{ehId}),
    getExamHistoryFace: (ehId) => http.post(`${examBase()}/history/face`,{ehId}),
    getExamHistory:(ehId) => http.post('/exam/master/history', {ehId}),
    decideHistory: (params) => http.post(`${examBase()}/basic/decide`,params),
    getAiAsnalysis: (params) => http.post(`${examBase()}/basic/ai`,params),
    getBasic: (basicid) => http.post(`${examBase()}/basic/index`,{basicid}),
    delBasics: (ids) => http.post(`${examBase()}/basic/delete`, {ids}),
    modifyBasic: (basic) => http.post(`${examBase()}/basic/modify`, basic),
    addBasic: (basic) => http.post(`${examBase()}/basic/add`, basic),
    getBasicMonitorList:(params) => http.post(`${examBase()}/basic/session`,params),
    forceSavePaper:(sessionid) => http.post(`${examBase()}/basic/force`,{sessionid}),
    getAllSubjects: () => http.post(`${examBase()}/subject/all`),
    getSubjectList: (params) => http.post(`${examBase()}/subject/data`,params),
    delSubjects: (ids) => http.post(`${examBase()}/subject/delete`, {ids}),
    modifySubject: (subject) => http.post(`${examBase()}/subject/modify`, subject),
    addSubject: (subject) => http.post(`${examBase()}/subject/add`, subject),
    getSubject: (subjectid) => http.post(`${examBase()}/subject/subject`, {subjectid}),
    refreshSubjectCache: (ids) => http.post(`${examBase()}/subject/refresh`, {ids}),
    getAllSections: (params) => http.post(`${examBase()}/section/all`,params),
    getSectionList: (params) => http.post(`${examBase()}/section/data`,params),
    delSections: (ids) => http.post(`${examBase()}/section/delete`, {ids}),
    modifySection: (section) => http.post(`${examBase()}/section/modify`, section),
    addSection: (section) => http.post(`${examBase()}/section/add`, section),
    getSection: (sectionid) => http.post('/exam/master/section',{sectionid}),
    importSection: (params) => http.post(`${examBase()}/section/import`,params),
    exportSection: (subjectId) => http.post(`${examBase()}/section/export`,{subjectId}, {
        responseType: 'blob'
    }),
    // 同一接口的 JSON 形态：章节 + 知识点清单，供 AI 提示词与 JSON 导入的本地校验使用
    // 后端 Export 直接 echo json_encode 后 exit（没有 {code,data} 信封），所以用 blob 取原文再解析
    exportSectionJson: async (subjectId) => {
        const blob = await http.post(`${examBase()}/section/export`, {subjectId}, {
            responseType: 'blob'
        });
        const text = await blob.text();
        const parsed = JSON.parse(text);
        // 出错时后端会走统一错误体（{code,error,...}），这里还原成异常交给页面提示
        if (parsed && !Array.isArray(parsed) && parsed.code) {
            throw new Error(parsed.error || '章节知识点读取失败');
        }
        return parsed;
    },
    refreshSectionCache: (ids) => http.post(`${examBase()}/section/refresh`, {ids}),
    getAllPoints: (params) => http.post(`${examBase()}/point/all`,params),
    getPointList: (params) => http.post(`${examBase()}/point/data`,params),
    delPoints: (ids) => http.post(`${examBase()}/point/delete`, {ids}),
    modifyPoint: (point) => http.post(`${examBase()}/point/modify`, point),
    addPoint: (point) => http.post(`${examBase()}/point/add`, point),
    refreshPointCache: (ids) => http.post(`${examBase()}/point/refresh`, {ids}),
    getAllPapers: (params) => http.post(`${examBase()}/paper/all`,params),
    getPaperList: (params) => http.post(`${examBase()}/paper/data`,params),
    delPapers: (ids) => http.post(`${examBase()}/paper/delete`, {ids}),
    modifyPaper: (paper) => http.post(`${examBase()}/paper/modify`, paper),
    addPaper: (paper) => http.post(`${examBase()}/paper/add`, paper),
    getPaper: (paperid) => http.post(`${examBase()}/paper/paper`, {paperid}),
    downloadPaper: (paperid) => http.post(`${examBase()}/paper/export`,{paperid}, {
        responseType: 'blob'
    }),
    getPaperQuestion:(paperid) => http.post(`${examBase()}/paper/question`,{paperid}),
    getAllQuestionTypes: () => http.post(`${examBase()}/questype/all`),
    getQuestionTypeList: (params) => http.post('/exam/master/questype/data',params),
    delQuestionTypes: (ids) => http.post('/exam/master/questype/delete', {ids}),
    modifyQuestionType: (paper) => http.post('/exam/master/questype/modify', paper),
    addQuestionType: (paper) => http.post('/exam/master/questype/add', paper),
    insertQuestionPoint: (params) => http.post(`${examBase()}/question/point`, params),
    getQuestionList: (params) => http.post(`${examBase()}/question/data`,params),
    getQuestion:(questionid)=> http.post(`${examBase()}/question`,{questionid}),
    delQuestions: (params) => http.post(`${examBase()}/question/delete`, params),
    delChildren: (ids) => http.post(`${examBase()}/question/delchildren`, {ids}),
    modifyQuestion: (question) => http.post(`${examBase()}/question/modify`, question),
    addQuestion: (question) => http.post(`${examBase()}/question/add`, question),
    importQuestion: (params) => http.post(`${examBase()}/question/import`, params),
    setRelation: (params) => http.post(`${examBase()}/question/setrelation`, params),
    setConfig: (params) => http.post('/exam/master/setting/setconfig', params),
    getConfig: () => http.get('/exam/master/setting/getconfig'),
    getFeedBackList:(params) => http.post('/exam/master/feed/data',params),
    delFeedback:(ids) => http.post('/exam/master/feed/delete',{ids}),
    signFeedback:(ids) => http.post('/exam/master/feed/sign',{ids}),
    getBasicPrice: (basicId) => http.post(`${examBase()}/price/data`,{basicId}),
    addBasicPrice: (params) => http.post('/exam/master/price/add',params),
    modifyBasicPrice: (params) => http.post('/exam/master/price/modify',params),
    delBasicPrice: (ids) => http.post('/exam/master/price/delete',{ids}),
    getMemberList: (params) => http.post('/exam/master/member/data',params),
    addMember: (params) => http.post('/exam/master/member/add',params),
    addMemberByPassport: (params) => http.post('/exam/master/member/addbypassport',params),
    modifyMember: (params) => http.post('/exam/master/member/modify',params),
    deleteMember: (ids) => http.post('/exam/master/member/delete',{ids}),
    importMember:(params) => http.post('/exam/master/member/import', params),
    refreshNumber: (basicId) => http.post('/exam/master/member/refresh',{basicId}),
    getCategoryList: (params) => http.post('/exam/master/category/data',params),
    getCategory: (catid) => http.post('/exam/master/category',{catid}),
    getCategroyTree: () => http.post(`${examBase()}/category/tree`),
    delCategory: (ids) => http.post('/exam/master/category/delete', {ids}),
    modifyCategory: (category) => http.post('/exam/master/category/modify', category),
    addCategory: (category) => http.post('/exam/master/category/add', category),
    getStatsFilters: () => http.post('/exam/master/stats/filters'),
    getStatsOverview: (params) => http.post('/exam/master/stats/overview', params),
    getStatsQuestions: (params) => http.post('/exam/master/stats/questions', params),
    getStatsPoints: (params) => http.post('/exam/master/stats/points', params),
    getStatsTypes: (params) => http.post('/exam/master/stats/types', params),
    getStatsUsers: (params) => http.post('/exam/master/stats/users', params),
    getStatsTrend: (params) => http.post('/exam/master/stats/trend', params),
    getStatsReviews: (params) => http.post('/exam/master/stats/reviews', params),
    getStatsUserDetail: (id, params) => http.post('/exam/master/stats/user', { ...params, id }),
    getDecideList: (params) => http.post(`${examBase()}/decide/data`, params),
    getDecideDetail: (ehId) => http.post(`${examBase()}/decide/detail`, {ehId}),
    submitDecide: (params) => http.post(`${examBase()}/decide/decide`, params),
    getExamMemberList: (params) => http.post(`${examBase()}/member/data`, params),
    /* 考场设置：教师端只能改考试范围（basicpoint）与考场配置（basicexam） */
    saveBasicConfig: (params) => http.post(`${examBase()}/basic/config`, params),
};
export default examApi;

