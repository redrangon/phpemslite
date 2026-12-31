import http from '@/framework/http'

const systemApi = {
    // 构建信息（授权状态）；社区版后端回落到 community，不报错
    getBuildInfo: () => http.get('/core/master/info'),
};

export default systemApi;
