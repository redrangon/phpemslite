<?php

namespace PHPEMS\App\Demo\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 示例插件声明。
 *
 * 判断插件全靠这里：type 不是 system 即为插件，启停由 x2_system_app.appstatus 决定。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'demo';
    protected static string $name = '示例插件';
    protected static string $type = 'plugin';
    // 这里的 enabled 只是"代码层面是否被硬禁用"，插件真实启停看 x2_system_app.appstatus
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 200;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = 'PHPEMS\\App\\Demo\\Service\\Hooks';
    protected static string $version = '1.0.0';
    protected static string $adminEntry = 'demo/master';
    protected static array $schemaTables = ['demo_note'];

    public static function getAdminMenu(): array
    {
        return [
            ['index' => 'index', 'label' => '示例首页', 'icon' => 'tips', 'href' => '/index.php/demo/master/index'],
        ];
    }
}