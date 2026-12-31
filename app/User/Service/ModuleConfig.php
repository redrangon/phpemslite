<?php

namespace PHPEMS\App\User\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 用户模块元数据。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'user';
    protected static string $name = '用户与权限';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 10;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'user/master';
}