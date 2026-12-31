import { isMobile } from '@/framework/utils/device.js'

/**
 * 按设备加载 UI 框架
 * - 移动端：Vant
 * - PC 端：Element Plus
 *
 * 历史说明：PC 端曾用 @layui/layui-vue，B0~B15 已整体迁移至 Element Plus，
 * layui-vue 依赖与过渡期注册已全部移除（2026-12）。
 */
const loadUI = async (app) => {
    if (isMobile()) {
        // 移动端 UI（Vant）
        const vant = await import('vant')
        app.use(vant)
        await import('vant/lib/index.css')
        await import('@/assets/css/mobile/style.css')
    } else {
        // PC 端 UI（Element Plus）
        const [{ default: ElementPlus }, { default: zhCn }, icons] = await Promise.all([
            import('element-plus'),
            import('element-plus/es/locale/lang/zh-cn'),
            import('@element-plus/icons-vue')
        ])
        // locale 必须在这里指定，否则 ElMessageBox 等按钮会显示 OK/Cancel
        app.use(ElementPlus, { locale: zhCn })

        // 全局注册图标组件，模板里可直接写 <el-icon><Search /></el-icon>
        Object.entries(icons).forEach(([name, component]) => {
            if (/^[A-Z]/.test(name) && component) {
                app.component(name, component)
            }
        })

        // 自绘图标（EP 无对应的 5 个，见 doc/迁移参考/图标映射表.md）
        const customIcons = await import('@/assets/icons/index.js')
        Object.entries(customIcons).forEach(([name, component]) => {
            if (/^Icon[A-Z]/.test(name) && component) {
                app.component(name, component)
            }
        })

        await import('element-plus/dist/index.css')
        // 顺序固定：令牌 → EP 变量 → 组件规格 → 工具类 → 页面级
        await import('@/assets/css/desktop/tokens.css')
        await import('@/assets/css/desktop/theme.css')
        await import('@/assets/css/desktop/components.css')
        await import('@/assets/css/desktop/utilities.css')
        await import('@/assets/css/desktop/style.css')
    }
};
// 动态加载对应 UI
export default loadUI;