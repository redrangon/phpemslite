<?php

namespace PHPEMS\Lib\Config\Audit;

use PHPEMS\Lib\Config\Config;

/**
 * 安全审计配置。
 *
 * enabled=false 时，审计模块仍可访问后台页面，但不会采集或写入任何日志，
 * 适合普通环境或资源受限环境；信创/等保环境后打开即可。
 */
class Audit extends Config
{
    public array $config = [
        'default' => [
            // 审计采集总开关
            'enabled' => true,

            // minimal：只记录登录、越权、高风险业务
            // standard：minimal + 后台写操作 + 异常
            // strict：standard + 后台页面访问
            'mode' => 'standard',

            // 是否采集后台页面访问（strict 模式会强制开启）
            'logAdminAccess' => false,

            // 是否采集模型新增/修改/删除
            'logModelChanges' => true,

            // 只监听这些表，避免学习进度、答题会话等高频写入淹没审计
            'modelTables' => [
                'member',
                'user',
                'user_group',
                'exam_question',
                'exam_paper',
                'exam_basic',
                'exam_history',
                'cert',
                'cert_member',
                'trade_order',
                'system_app',
                'scriptcourse_library',
                'scriptcourse_version',
                'coach_project',
            ],

            // 保留天数，仅用于页面提示和后续归档任务，暂不自动删除
            'retentionDays' => 365,

            // 单条 detail 最大字符数
            'detailMaxLength' => 4096,
        ],
    ];

    public function __construct($name = 'default')
    {
        parent::__construct($name);

        $envMap = [
            'enabled' => 'AUDIT_ENABLED',
            'mode' => 'AUDIT_MODE',
            'retentionDays' => 'AUDIT_RETENTION_DAYS',
        ];
        foreach ($envMap as $key => $envName) {
            $value = getenv($envName);
            if ($value !== false && $value !== '') {
                if ($key === 'enabled') {
                    $this->config[$name][$key] = !in_array(strtolower((string)$value), ['0', 'false', 'off', 'no'], true);
                } elseif ($key === 'retentionDays') {
                    $this->config[$name][$key] = max(1, (int)$value);
                } else {
                    $this->config[$name][$key] = strtolower((string)$value);
                }
            }
        }
    }

    public function isEnabled(): bool
    {
        return (bool)($this->config[$this->name]['enabled'] ?? false);
    }

    public function getMode(): string
    {
        $mode = strtolower((string)($this->config[$this->name]['mode'] ?? 'standard'));
        return in_array($mode, ['minimal', 'standard', 'strict'], true) ? $mode : 'standard';
    }

    public function shouldLogAdminAccess(): bool
    {
        return $this->getMode() === 'strict' || (bool)($this->config[$this->name]['logAdminAccess'] ?? false);
    }
}
