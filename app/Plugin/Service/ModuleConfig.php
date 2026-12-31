<?php

namespace PHPEMS\App\Plugin\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'plugin';
    protected static string $name = '插件管理';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 90;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'plugin/master';

    public static function getAdminMenu(): array
    {
        return [
            ['index' => 'home', 'label' => '插件总览', 'icon' => 'tips', 'href' => '/desktop/master/plugin'],
            ['index' => 'module', 'label' => '插件列表', 'icon' => 'plus', 'href' => '/desktop/master/plugin/module'],
        ];
    }
}