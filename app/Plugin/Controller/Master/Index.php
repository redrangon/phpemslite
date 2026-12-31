<?php

namespace PHPEMS\App\Plugin\Controller\Master;

use PHPEMS\App\Plugin\Service\PluginManager;
use PHPEMS\Lib\DataBase\DBProvider;
use PHPEMS\Lib\Migration\MigrationRepository;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;

/**
 * 插件模块首页数据：运行环境概览。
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
        $db = DBProvider::Create();
        $prefix = preg_replace('/[^A-Za-z0-9_]/', '', (string)$db->getConfig('tablePrefix')) ?: '';

        $migrationTable = false;
        $cacheTable = false;
        try {
            $repository = new MigrationRepository($db);
            $migrationTable = $repository->tableExists();
        } catch (Throwable) {
            $migrationTable = false;
        }
        try {
            $cacheTable = (bool)$db->fetch(
                'SELECT 1 AS ok FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ? LIMIT 1',
                [$prefix . 'system_cache']
            );
        } catch (Throwable) {
            $cacheTable = false;
        }

        $all = PluginManager::list([], 1, 200);
        $plugins = array_values(array_filter($all['data'], fn(array $row): bool => $row['isPlugin']));

        return [
            'environment' => [
                'php' => PHP_VERSION,
                'prefix' => $prefix,
                'cacheTable' => $cacheTable,
                'migrationTable' => $migrationTable,
            ],
            'summary' => [
                'modules' => $all['total'],
                'plugins' => count($plugins),
                'enabled' => count(array_filter($plugins, fn(array $row): bool => $row['enabled'])),
                'unregistered' => count(array_filter($plugins, fn(array $row): bool => !$row['registered'])),
            ],
            'dbAvailable' => $all['dbAvailable'],
            'dbError' => $all['dbError'],
        ];
    }
}