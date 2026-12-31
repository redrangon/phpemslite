import http from '@/framework/http'
const teachMode = () => typeof window !== 'undefined' && window.location.hash.startsWith('#/desktop/teach');
const mb = (p) => teachMode() ? p.replace('/course/master/', '/course/teach/') : p;
const courseApi = {
    getCategoryList: (params) => http.post('/course/master/category/data',params),
    getCategory: (catid) => http.post('/course/master/category',{catid}),
    getCategroyTree: () => http.post('/course/master/category/tree'),
    delCategory: (ids) => http.post('/course/master/category/delete', {ids}),
    modifyCategory: (category) => http.post('/course/master/category/modify', category),
    addCategory: (category) => http.post('/course/master/category/add', category),
	getCourseList: (params) => http.post(mb('/course/master/course/data'),params),
    getAllCourse: (csid) => http.post(mb('/course/master/course/all'),{csid}),
    getCourse: (courseid) => http.post(mb('/course/master/course'),{courseid}),
    delCourse: (ids) => http.post(mb('/course/master/course/delete'), {ids}),
    modifyCourse: (course) => http.post(mb('/course/master/course/modify'), course),
    addCourse: (course) => http.post(mb('/course/master/course/add'), course),
    buildCourseTree: (data) => {
        const items = data.map(item =>{
            return {
                ...item,
                module:item.coursemodule === 'dir' ? 'dirs' : 'course',
                expanded: true,
                disabled: item.coursemodule !== 'dir',
                children: []
            };
        });

        // 创建一个以 courseid 为 key 的映射，便于快速查找
        const itemMap = {};
        items.forEach(item => {
            itemMap[item.courseid] = item;
        });

        // 根节点数组
        const roots = [];

        // 遍历所有节点，将其加入父节点的 children 中
        items.forEach(item => {
            if (item.coursedirid === 0) {
                // 根节点
                roots.push(item);
            } else {
                // 找到父节点
                const parent = itemMap[item.coursedirid];
                let thisNode = item;
                if(item.iscurrent)thisNode.expanded = true;
                while(thisNode.expanded)
                {
                    let parentNode = itemMap[thisNode.coursedirid];
                    if(parentNode?.coursedirid >= 0)
                    {
                        parentNode.expanded = true;
                        thisNode = parentNode;
                    }
                    else break;
                }
                if (parent) {
                    parent.children.push(item);
                } else {
                    // 如果父节点不存在（数据异常），也可以选择将其作为根节点或忽略
                    roots.push(item);
                }
            }
        });
        return roots;
    },
	getSubjectList: (params) => http.post(mb('/course/master/subject/data'),params),
    getSubject: (csid) => http.post(mb('/course/master/subject'),{csid}),
    delSubject: (ids) => http.post(mb('/course/master/subject/delete'), {ids}),
    modifySubject: (subject) => http.post(mb('/course/master/subject/modify'), subject),
    addSubject: (subject) => http.post(mb('/course/master/subject/add'), subject),
    getSubjectPrice: (csId) => http.post(mb('/course/master/price/data'),{csId}),
    addSubjectPrice: (params) => http.post(mb('/course/master/price/add'),params),
    modifySubjectPrice: (params) => http.post(mb('/course/master/price/modify'),params),
    delSubjectPrice: (ids) => http.post(mb('/course/master/price/delete'),{ids}),
    getMemberList: (params) => http.post(mb('/course/master/member/data'),params),
    addMember: (params) => http.post(mb('/course/master/member/add'),params),
    addMemberByPassport: (params) => http.post(mb('/course/master/member/addbypassport'),params),
    modifyMember: (params) => http.post(mb('/course/master/member/modify'),params),
    deleteMember: (ids) => http.post(mb('/course/master/member/delete'),{ids}),
    refreshNumber: (csId) => http.post(mb('/course/master/member/refresh'),{csId}),
    refreshMemberStats: (params) => http.post(mb('/course/master/member/stats'),params),
    getCourseProgress: (params) => http.post(mb('/course/master/member/progress'),params),
    // 课件表单功能开关：scriptcourse 启用时才下发「脚本课程」类型
    getFeatures: () => http.post(mb('/course/master/course/features')),
};
export default courseApi;