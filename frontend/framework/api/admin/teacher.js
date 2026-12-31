import http from '@/framework/http'

const teacherApi = {
    getTeachers: (keyword = '') => http.post('/user/master/teacherpermission/teachers', { keyword }),
    getSubjectTeachers: (scope, subjectId) => http.post('/user/master/teacherpermission/detail', { scope, subjectId }),
    saveSubjectTeachers: (scope, subjectId, userIds) => http.post('/user/master/teacherpermission/save', { scope, subjectId, userIds }),
    clearSubjectTeachers: (scope, subjectId) => http.post('/user/master/teacherpermission/clear', { scope, subjectId }),
};
export default teacherApi;