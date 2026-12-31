<?php

namespace PHPEMS\App\Content\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 内容模块元数据。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'content';
    protected static string $name = '内容管理';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 40;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'content/master';
}