import http from '@/framework/http'

const teachApi = {
    getMe: () => http.post('/user/teach/index/data'),
    getDashboard: () => http.post('/core/teach/index/data'),
}
export default teachApi
