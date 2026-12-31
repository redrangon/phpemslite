const root = { title: '教师门户', path: '/desktop/teach/dashboard' }
const coach = { title: '我的辅导', path: '/desktop/teach/coach' }
const course = { title: '我的课程', path: '/desktop/teach/course' }
const exam = { title: '我的考试', path: '/desktop/teach/exam' }

const teachRoutes = [
    { path: '', redirect: '/desktop/teach/dashboard' },
    { path: 'dashboard', component: () => import('@/views/desktop/teach/Dashboard.vue'), meta: { requiresAuth: true, breadcrumb: [root, { title: '工作台' }] } },
    { path: 'coach', component: () => import('@/views/desktop/master/coach/Project.vue'), meta: { requiresAuth: true, breadcrumb: [root, coach] } },
    {
        path: 'coach/project/:projectId', component: () => import('@/views/desktop/master/coach/ProjectDetail.vue'), meta: { requiresAuth: true, breadcrumb: [root, coach, { title: '辅导项目' }] },
        children: [
            { path: '', redirect: (to) => `/desktop/teach/coach/project/${to.params.projectId}/stage` },
            { path: 'stage', component: () => import('@/views/desktop/master/coach/Stage.vue'), meta: { requiresAuth: true, breadcrumb: [root, coach, { title: '辅导项目' }, { title: '阶段' }] } },
            { path: 'member', component: () => import('@/views/desktop/master/coach/Member.vue'), meta: { requiresAuth: true, breadcrumb: [root, coach, { title: '辅导项目' }, { title: '学员' }] } },
            { path: 'history', component: () => import('@/views/desktop/master/coach/History.vue'), meta: { requiresAuth: true, breadcrumb: [root, coach, { title: '辅导项目' }, { title: '历史' }] } }
        ]
    },
    { path: 'coach/member', redirect: '/desktop/teach/coach' },
    { path: 'coach/history', redirect: '/desktop/teach/coach' },
    { path: 'course', component: () => import('@/views/desktop/master/course/Subject.vue'), meta: { requiresAuth: true, breadcrumb: [root, course] } },
    { path: 'course/member/:csid', component: () => import('@/views/desktop/master/course/Member.vue'), meta: { requiresAuth: true, breadcrumb: [root, course, { title: '学员' }] } },
    { path: 'course/course/:csid/:dirid?', component: () => import('@/views/desktop/master/course/Course.vue'), meta: { requiresAuth: true, breadcrumb: [root, course, { title: '课程' }] } },
    { path: 'exam', component: () => import('@/views/desktop/teach/ExamSubject.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam] } },
    { path: 'exam/subject', component: () => import('@/views/desktop/teach/ExamSubject.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam] } },
    { path: 'exam/question', component: () => import('@/views/desktop/master/exam/Question.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '试题列表' }] } },
    { path: 'exam/section/:subjectid', component: () => import('@/views/desktop/master/exam/Section.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '章节' }] } },
    { path: 'exam/point/:subjectid/:sectionid', component: () => import('@/views/desktop/master/exam/Point.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '知识点' }] } },
    { path: 'exam/paper', component: () => import('@/views/desktop/master/exam/Paper.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '试卷' }] } },
    { path: 'exam/basic', component: () => import('@/views/desktop/master/exam/Basic.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '考场' }] } },
    { path: 'exam/decide/:basicid', component: () => import('@/views/desktop/master/exam/Decide.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '判分' }] } },
    { path: 'exam/member/:basicid', component: () => import('@/views/desktop/master/exam/Member.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '学员' }] } },
    { path: 'exam/monitor/:basicid', component: () => import('@/views/desktop/master/exam/Monitor.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '监考' }] } },
    { path: 'exam/price/:basicid', component: () => import('@/views/desktop/master/exam/Price.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '价格' }] } },
    { path: 'exam/history/:basicid', component: () => import('@/views/desktop/master/exam/ExamScore.vue'), meta: { requiresAuth: true, breadcrumb: [root, exam, { title: '成绩' }] } }
]
export default teachRoutes