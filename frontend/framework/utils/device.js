// utils/device.js
const isLocalHost = () => {
    const h = window.location.hostname
    return h === '127.0.0.1' || h === 'localhost' || h === '::1'
}

// 本地调试覆盖：?ui=mobile / ?ui=desktop（仅本机地址生效，线上不受影响）
const getUiOverride = () => {
    if (!isLocalHost()) return ''
    const ui = new URLSearchParams(window.location.search).get('ui')
    return ui === 'mobile' || ui === 'desktop' ? ui : ''
}

export const getDeviceType = () => {
    const override = getUiOverride()
    if (override) return override

    const isTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0

    if (isTouch) {
        return 'mobile'
    }
    return 'desktop'
}

export const isMobile = () => {
    return getDeviceType() === 'mobile'
}