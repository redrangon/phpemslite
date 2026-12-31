<?php

namespace PHPEMS\App\Plugin\Controller\Master;

use PHPEMS\App\Plugin\Service\HookCatalog;
use PHPEMS\App\Plugin\Service\HookInspector;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 钩滤清单接口。
 *
 * - catalog   清单（文档来源）
 * - check     清单 vs 代码调用 vs 运行期监听器的核对结果
 */
class Hook extends Controller implements ControllerInterface
{
    static protected array $protectedFlows = ['Auth@admin', 'Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'catalog' => 'Catalog',
            'check' => 'Check',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        return static::$protectedFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        return [];
    }

    public function Index(): array
    {
        return $this->Check();
    }

    public function Catalog(): array
    {
        return ['data' => HookCatalog::all(), 'total' => count(HookCatalog::all())];
    }

    public function Check(): array
    {
        return HookInspector::check();
    }
}