<?php

namespace PHPEMS\App\Trade\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 交易模块元数据。
 *
 * 订单/支付都挂在用户上，依赖 core 与 user。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'trade';
    protected static string $name = '交易';
    protected static string $type = 'system';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 70;
    protected static array $requires = ['core', 'user'];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '12.0.0';
    protected static string $adminEntry = 'trade/master';
}