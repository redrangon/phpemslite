<?php

namespace PHPEMS\App\Discuss\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 课后练习讨论插件声明。
 *
 * 讨论区挂在练习页，按「考场 + 知识点 + 题目」隔离，全站先审后发。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'discuss';
    protected static string $name = '课后练习讨论';
    protected static string $type = 'plugin';
    // 代码层不硬禁用，真实启停看 x2_system_app.appstatus
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 90;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '1.0.0';
    protected static string $adminEntry = 'discuss/master/index';
    // 表名与插件标识保持一致
    protected static array $schemaTables = [
        'discuss_post',
        'discuss_audit',
    ];

    public static function getAdminMenu(): array
    {
        return [
            ['index' => 'index', 'label' => '讨论审核', 'icon' => 'chat', 'href' => '#/desktop/master/discuss/index'],
        ];
    }
}