<?php

namespace PHPEMS\App\Course\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 课程模块元数据。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'course';
    protected static string $name = '课程';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 20;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'course/master';
}