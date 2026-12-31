<?php

namespace PHPEMS\App\Member\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 档案模块元数据。
 *
 * 档案以用户为维度归档学习/考试记录，依赖 core 与 user。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'member';
    protected static string $name = '档案';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 60;
    protected static array $requires = ['core', 'user'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'member/master';
}