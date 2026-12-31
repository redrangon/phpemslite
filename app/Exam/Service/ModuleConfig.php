<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 考试模块元数据。
 *
 * 考试依赖课程与用户：抽题按科目/知识点组织，报名与成绩都挂在用户上。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'exam';
    protected static string $name = '考试';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 30;
    protected static array $requires = ['core', 'user', 'course'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'exam/master';
}