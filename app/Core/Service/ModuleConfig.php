<?php

namespace PHPEMS\App\Core\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 核心模块元数据。
 *
 * 核心模块是其他所有模块的底座：路由、流程、DI、会话都在这里，
 * 因此不声明任何依赖，也不参与插件启停。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'core';
    protected static string $name = '核心框架';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 0;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'core/master';
}