const Config = {
    hashData:false,
    hashKey:'1234567812345678',
    hashIv:'1234567812345678',
    devUrl:"/api/phpemsvue/index.php/",
    buildUrl:"./index.php/",
    loginPage:'/login',
    wechatAppid:'',
    // WASM 传输加密（商业版）。三个开关只要有一个不成立就自动走明文：
    // 1) 这里的 enabled；2) 后端 License::wasmEnabled；3) wasm 包是否存在且 init 成功。
    // 开启后 JSON 请求体走 AES-256-CBC（{data,keyId} 信封），后端能解则解、解不开回落明文。
    // licensePath 由后端按当前域名现算授权码，前端不硬编码域名。
    wasm:{
        enabled:true,
        licensePath:'core/app/crypto/license'
    }
};
Config.url = import.meta.env.DEV ? Config.devUrl : Config.buildUrl;
export default Config;
