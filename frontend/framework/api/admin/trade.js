import http from '@/framework/http'
const tradeApi = {
    getOrderList: (params) => http.post('/trade/master/order/data',params),
    deleteOrder: (ids) => http.post('/trade/master/order/delete',{ids}),
    cancelOrder: (ids) => http.post('/trade/master/order/cancel',{ids}),
    payOrder: (ids) => http.post('/trade/master/order/pay',{ids}),
    getPayConfig: () => http.post('/trade/master/setting/getconfig', {}),
    savePayConfig: (params) => http.post('/trade/master/setting/setconfig', params),
    checkPayConfig: (params) => http.post('/trade/master/setting/check', params),
};
export default tradeApi;