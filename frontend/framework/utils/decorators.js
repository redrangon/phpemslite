import { ElLoading, ElMessage, ElMessageBox } from 'element-plus'
import { describeError } from '@/framework/http'

/**
 * PC 端操作装饰器（Element Plus 版）
 * 导出签名与原 layui-vue 实现保持一致，内部改用 ElLoading / ElMessage / ElMessageBox，
 * 因此 baseMixin 的 execute / confirmOperate / base 调用点无需改动。
 */

const openLoading = () => ElLoading.service({
    lock: true,
    text: '处理中...',
    background: 'rgba(0, 0, 0, 0.15)'
})

/**
 * 执行带 loading 的操作。
 * msgOptions 传 null / 不传 = 不弹成功提示（列表加载这类只读操作就是这么用的）；
 * 需要提示时传 ['成功文案','失败文案']（baseMixin 的 execute/base 会自动传）。
 *
 * 失败提示优先用后端返回的 error 文案，5xx 会自动附上「（编号 xxx）」；
 * 后端没给文案时才退回 msgOptions[1]。401 / 403 已由 http 拦截器跳转接管，这里静默。
 */
export const withLayer = async (fn, msgOptions = null, final = null) => {
    const loading = openLoading()
    try {
        await fn()
        if (msgOptions && msgOptions[0]) {
            ElMessage.success(msgOptions[0])
        }
    } catch (e) {
        if (!e?.silent) {
            ElMessage.error(describeError(e, (msgOptions && msgOptions[1]) || '操作失败'))
        }
    } finally {
        loading.close()
        if (final) {
            await final()
        }
    }
};

export const withConfirm = (msg = '确定要删除吗？', delFn, afterFn = null) => {
    return ElMessageBox.confirm(msg, '操作确认', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
    }).then(async () => {
        await withLayer(delFn, null, afterFn ?? null)
    }).catch(() => {
        // 用户取消，静默处理
    })
};