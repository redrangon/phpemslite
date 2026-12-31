<?php

namespace PHPEMS\App\Task\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 任务模块元数据（定时/队列）。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'task';
    protected static string $name = '任务调度';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 80;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'task/master';
}