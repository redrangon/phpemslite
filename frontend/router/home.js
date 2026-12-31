export default [
    {
        path: '',
        redirect: '/desktop/home/core/home',
    },
    {
        path: 'auth',
        component: () => import('../views/desktop/home/auth/Index.vue'),
        children:[
            {
                path: '',
                redirect: '/desktop/home/auth/login',
            },
            {
                path: 'login',
                component: () => import('../views/desktop/home/auth/Login.vue'),
                meta: {requiresAuth: false}
            },
            {
                path: 'register',
                component: () => import('../views/desktop/home/auth/Register.vue'),
                meta: {requiresAuth: false}
            },
            {
                path: 'forget',
                component: () => import('../views/desktop/home/auth/Forget.vue'),
                meta: {requiresAuth: false}
            }
        ]
    },
    {
        path: 'core',
        component: () => import('../views/desktop/home/core/Index.vue'),
        children:[
            {
                path: '',
                redirect: '/desktop/home/core/home',
                meta:{lm:1}
            },
            {
                path:"home",
                component:() => import('../views/desktop/home/core/Home.vue'),
                meta:{
                    lm:"1",
                },
            },
            {
                path:"course",
                component:() => import('../views/desktop/home/core/Course.vue'),
                meta:{
                    lm:"2",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '我的课程' }
                    ]
                },
            },
            {
                path:"exam",
                component:() => import('../views/desktop/home/core/Exam.vue'),
                meta:{
                    lm:"3",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '我的考试' }
                    ]
                },
            },
            {
                path:"cert",
                component:() => import('../views/desktop/home/core/Cert.vue'),
                meta:{
                    lm:"4",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '我的证书' }
                    ]
                }
            },
            {
                path:"expense",
                component:() => import('../views/desktop/home/core/Expense.vue'),
                meta:{
                    lm:"5",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '消费记录' }
                    ]
                },
            },
            {
                path:"order",
                component:() => import('../views/desktop/home/core/Order.vue'),
                meta:{
                    lm:"5",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '我的订单' }
                    ]
                },
            },
            {
                path:"pay/:ordersn",
                component:() => import('../views/desktop/home/core/Pay.vue'),
                meta:{
                    lm:"5",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '我的订单', path: '/desktop/home/core/order' },
                        { title: '订单支付' }
                    ]
                },
            },
            {
                path:"profile",
                component:() => import('../views/desktop/home/core/Profile.vue'),
                meta:{
                    lm:"6",
                    breadcrumb: () => [
                        { title: '个人中心', path: '/desktop/home/core/home' },
                        { title: '个人信息' }
                    ]
                },
            }
        ]
    },
    {
        path:'content',
        component:() => import('../views/desktop/home/content/Index.vue'),
        children:[
            {
                path: '',
                redirect: '/desktop/home/content/category/0',
            },
            {
                path: 'category/:categoryId',
                meta:{
                    keepAlive: true,
                    breadcrumb: () => [
                        { title: '资讯', path: '/desktop/home/content' },
                    ]
                },
                component:() => import('../views/desktop/home/content/Category.vue'),
            },
            {
                path: 'content/:contentId',
                meta:{
                    breadcrumb: () => [
                        { title: '资讯', path: '/desktop/home/content' },
                    ]
                },
                component:() => import('../views/desktop/home/content/Content.vue'),
            }
        ]
    },
    {
        path:'course',
        component:() => import('../views/desktop/home/course/Index.vue'),
        children:[
            {
                path: '',
                redirect: '/desktop/home/course/category/0',
            },
            {
                path: 'category/:categoryId',
                meta:{
                    breadcrumb: () => [
                        { title: '课程', path: '/desktop/home/course' },
                    ]
                },
                component:() => import('../views/desktop/home/course/Category.vue'),
            },
            {
                path:'course',
                meta:{
                    breadcrumb: () => [
                        { title: '课程', path: '/desktop/home/course' },
                    ]
                },
                component:() => import('../views/desktop/home/course/Course.vue')
            },
            {
                path:'detail/:csId',
                name:'home.course.detail',
                meta:{
                    breadcrumb: () => [
                        { title: '课程', path: '/desktop/home/course' },
                    ]
                },
                component:() => import('../views/desktop/home/course/CourseDetail.vue')
            }
        ]
    },
    {
        path:'exam',
        meta: {requiresAuth: false},
        component:() => import('../views/desktop/home/exam/Index.vue'),
        children:[
            {
                path: '',
                name:'examHome',
                redirect: '/desktop/home/exam/category/0',
            },
            {
                path: 'category/:categoryId',
                meta:{
                    hideMenu:true,
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                },
                component:() => import('../views/desktop/home/exam/Category.vue'),
            },
            {
                path: 'basic',
                meta:{
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                },
                component:() => import('../views/desktop/home/exam/Basic.vue')
            },
            {
                path: 'basic/:basicId',
                meta:{
                    hideMenu:true,
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                },
                component:() => import('../views/desktop/home/exam/ExamDetail.vue')
            },
            {
                path:'exam',
                meta:{
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                },
                component:() => import('../views/desktop/home/exam/Exam.vue')
            },
            {
                path:'examhistory',
                component:() => import('../views/desktop/home/exam/ExamHistory.vue'),
                meta:{
                    lm:"2",
                    keepAlive:true,
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'mock',
                component:() => import('../views/desktop/home/exam/Mock.vue'),
                meta:{
                    lm:"2",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'exampaper',
                redirect:'/desktop/home/exam/mock'
            },
            {
                path:'result/:ehid',
                component:() => import('../views/desktop/home/exam/Result.vue'),
                meta:{
                    lm:"2",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'exercise',
                component:() => import('../views/desktop/home/exam/Exercise.vue'),
                meta:{
                    tm:"1",lm:"1",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'exercise/:pointid',
                component:() => import('../views/desktop/home/exam/ExerciseQuestion.vue'),
                meta:{
                    tm:"1",lm:"1",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'favor',
                component:() => import('../views/desktop/home/exam/Favor.vue'),
                meta:{
                    lm:"4",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'wrong',
                component:() => import('../views/desktop/home/exam/Wrong.vue'),
                meta:{
                    lm:"4",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'drill',
                component:() => import('../views/desktop/home/exam/Drill.vue'),
                meta:{
                    lm:"4",
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'history',
                component:() => import('../views/desktop/home/exam/History.vue'),
                meta:{
                    lm:"3",
                    keepAlive: true,
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            },
            {
                path:'question',
                component:() => import('../views/desktop/home/exam/Question.vue'),
                meta:{
                    lm:"5",
                    keepAlive:true,
                    breadcrumb: () => [
                        { title: '考试', path: '/desktop/home/exam' },
                    ]
                }
            }
        ]
    },
    {
        path:'exam/paper/:sessionid',
        component:() => import('../views/desktop/home/exam/Paper.vue'),
        props: true
    },
    {
        path:'exam/historyview/:ehid',
        component:() => import('../views/desktop/home/exam/HistoryView.vue')
    },
    {
        path:'coach',
        meta: {requiresAuth: false},
        component:() => import('../views/desktop/home/coach/Index.vue'),
        children:[
            {
                path: '',
                redirect: '/desktop/home/coach/home'
            },
            {
                path: 'home',
                name: 'coachHome',
                component:() => import('../views/desktop/home/coach/Home.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'mine',
                name: 'coachMine',
                component:() => import('../views/desktop/home/coach/Home.vue'),
                meta:{
                    keepAlive: false,
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'history',
                name: 'coachHistory',
                component:() => import('../views/desktop/home/coach/History.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'project/:projectId',
                component:() => import('../views/desktop/home/coach/Project.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'stage/:stageId',
                component:() => import('../views/desktop/home/coach/Stage.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'lesson/:stageId/:courseId',
                component:() => import('../views/desktop/home/coach/Lesson.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            },
            {
                path: 'result/:cehId',
                component:() => import('../views/desktop/home/coach/Result.vue'),
                meta:{
                    breadcrumb: () => [
                        { title: '辅导', path: '/desktop/home/coach/home' },
                    ]
                }
            }
        ]
    },
    {
        path:'coach/paper/:sessionid',
        component:() => import('../views/desktop/home/exam/Paper.vue'),
        props: true
    },
];