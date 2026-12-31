<?php

namespace PHPEMS\App\Cert\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 证书模块元数据。
 *
 * 证书挂在课程/计划与用户上，因此依赖 core、user、course。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'cert';
    protected static string $name = '证书';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 50;
    protected static array $requires = ['core', 'user', 'course'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'cert/master';
}