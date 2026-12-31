<?php

namespace PHPEMS\App\Audit\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 安全审计模块。
 *
 * 以 system 模块运行：不受插件启停开关影响，避免审计被一键关闭。
 * 是否真正采集日志由 lib/Config/Audit/Audit.php 的 enabled 开关控制。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'audit';
    protected static string $name = '安全审计';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 5;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = AuditHooks::class;
    protected static string $version = '1.0.0';
    protected static string $adminEntry = 'audit/master/log';
    protected static array $schemaTables = [
        'audit_log',
        'audit_chain',
    ];

    /**
     * Vue 后台不消费服务端注入的 css/js，固定返回空。
     */
    public static function getStyle(string $UA): array
    {
        return ['css' => [], 'js' => []];
    }

    /**
     * 后台二级菜单声明（href 为前端 hash 路由）。
     */
    public static function getAdminMenu(): array
    {
        return [
            [
                'index' => 'log',
                'label' => '安全审计',
                'icon' => 'shield',
                'href' => '#/desktop/master/audit/log',
            ],
        ];
    }
}
