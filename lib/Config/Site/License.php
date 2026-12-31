<?php

namespace PHPEMS\Lib\Config\Site;

use PHPEMS\Lib\Config\Config;

/**
 * 构建授权配置（商业版专用，开源版不打包本文件）。
 *
 * 判定逻辑在 PHPEMS\Lib\Private\BuildMeta 内；本文件只放路径与开关，
 * 便于"改配置不动代码"。
 */
class License extends Config
{
    public array $config = [
        'default' => [
            // 总开关：false 时一律按 community 处理，不做任何校验
            'enabled' => true,

            // 授权描述文件（明文 JSON，随客户替换）
            'licenseFile' => PEPATH . '/secret/license/license.json',

            // 描述文件签名（base64，私钥签发）
            'signatureFile' => PEPATH . '/secret/license/license.sig',

            // 验签公钥（可公开，随包分发）
            'publicKeyFile' => PEPATH . '/secret/license/public.pem',

            // 签发私钥（仅本机保留，绝不随包分发）
            'privateKeyFile' => PEPATH . '/secret/license/private.pem',

            // 运行状态（最后见到的时间，用于判断系统时间回拨）
            'stateFile' => PEPATH . '/storage/license/state.json',

            // 允许的系统时间回拨容忍（秒）
            'clockSkew' => 259200,

            // —— 心跳（静默上报，默认关闭；配置 URL 后自动生效）——
            'heartbeatEnabled' => false,
            'heartbeatUrl' => '',
            'heartbeatInterval' => 86400,
            'heartbeatTimeout' => 3,
            'heartbeatFile' => PEPATH . '/storage/license/heartbeat.json',

            // 导出水印（Word 页脚 / Excel 文档属性）
            'watermark' => true,

            // —— WASM 传输加密 ——
            // 后端据此现算前端 wasm 授权码；关闭时 /core/app/crypto/license 返回 enabled=false
            'wasmEnabled' => true,
            // 与 wasm 包内置的 HMAC secret 保持一致（改了要重新编译 wasm，不要随意改）
            'wasmSecret' => 'your_wasm_secret_key_2024',
            // 响应体是否也加密（回程加密）：只包 data，超 512KB 或加密失败自动走明文
            'responseEncrypt' => true,

            // —— 站点额度（按生产域名计；白名单域名不占额度）——
            // 授权描述文件里的 sites 优先；这里只是缺省值与台账路径
            'sites' => 1,
            'sitesFile' => PEPATH . '/storage/license/sites.json',
            'devDomains' => [
                'localhost',
                '*.local',
                '*.test',
                '*.dev',
                '*.lan',
                'p743.com',
                '*.p743.com',
            ],

            // 审计留痕：模块名与动作名（写入 x2_audit_log 并进哈希链）
            'auditModule' => 'core',
            'auditAction' => 'build.status',
        ],
    ];

    public function __construct($name = 'default')
    {
        parent::__construct($name);

        $enabled = getenv('BUILD_STATUS_ENABLED');
        if ($enabled !== false && $enabled !== '') {
            $this->config[$name]['enabled'] = !in_array(strtolower((string)$enabled), ['0', 'false', 'off', 'no'], true);
        }

        $licenseFile = getenv('BUILD_STATUS_FILE');
        if ($licenseFile !== false && $licenseFile !== '') {
            $this->config[$name]['licenseFile'] = (string)$licenseFile;
        }

        $hbUrl = getenv('BUILD_STATUS_HB_URL');
        if ($hbUrl !== false && $hbUrl !== '') {
            $this->config[$name]['heartbeatUrl'] = (string)$hbUrl;
            $this->config[$name]['heartbeatEnabled'] = true;
        }

        $hbEnabled = getenv('BUILD_STATUS_HB_ENABLED');
        if ($hbEnabled !== false && $hbEnabled !== '') {
            $this->config[$name]['heartbeatEnabled'] = !in_array(strtolower((string)$hbEnabled), ['0', 'false', 'off', 'no'], true);
        }
    }

    public function isEnabled(): bool
    {
        return (bool)($this->config[$this->name]['enabled'] ?? true);
    }
}
