<?php

namespace PHPEMS\App\Demo\Controller\Master;

use PHPEMS\Lib\DataBase\DBProvider;
use PHPEMS\Lib\Plugin\Hook\Hook;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;

/**
 * 示例插件的后台入口（JSON）。
 *
 * 插件停用后整条路由 404，因此能直接证明启停生效。
 */
class Index extends Controller implements ControllerInterface
{
    static protected array $protectedFlows = ['Auth@admin', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index'];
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
        $greeting = Hook::applyFilters('demo.greeting', '你好，这是示例插件');

        $tableReady = false;
        try {
            $db = DBProvider::Create();
            $prefix = (string)$db->getConfig('tablePrefix');
            $tableReady = (bool)$db->fetch(
                'SELECT 1 AS ok FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
                [$prefix . 'demo_note']
            );
        } catch (Throwable) {
            $tableReady = false;
        }

        return [
            'plugin' => 'demo',
            'greeting' => $greeting,
            'tableReady' => $tableReady,
            'hint' => '本接口在插件停用时应返回 404；greeting 里的后缀来自 filter，证明 Hook 已生效。',
        ];
    }
}