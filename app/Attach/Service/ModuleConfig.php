<?php

namespace PHPEMS\App\Attach\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 附件模块元数据。
 *
 * 附件以独立存储与上传接口为主，被内容/课程/试题引用，因此只依赖 core。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'attach';
    protected static string $name = '附件';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 15;
    protected static array $requires = ['core'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'attach/master';
}