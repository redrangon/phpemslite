import {showFailToast,showSuccessToast,showConfirmDialog,showLoadingToast,closeToast } from 'vant'
import { describeError } from '@/framework/http'

export const withLayer = async (fn, msgOptions = null,final = null) => {
    if(msgOptions === null)
    {
        msgOptions = ["操作成功","操作失败"];
    }
    try{
        await fn();
        if(msgOptions[0])showSuccessToast(msgOptions[0]);
    }catch (e) {
        // 401 / 403 已由 http 拦截器跳转接管，这里不重复弹
        if(!e?.silent)showFailToast(describeError(e, msgOptions[1]));
    }finally {
        if(final)await final();
    }
};
export const withConfirm = (msg = '确定要删除吗？',delFn,afterFn = null) => {
    showConfirmDialog({
        title:'操作确认',
        message:msg
    }).then(async() => {
        try{
            await delFn();
            showSuccessToast('操作成功')
        }
        catch (e) {
            if(!e?.silent)showFailToast(describeError(e, '操作失败'));
        }finally {
            if(afterFn)await afterFn();
        }
    });
};