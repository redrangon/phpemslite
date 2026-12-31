<?php

namespace PHPEMS\App\Plugin\Service;

use PHPEMS\Lib\Plugin\Hook\Hook;

/**
 * 核对 HookCatalog、代码实际调用点与运行期注册的监听器。
 *
 * 三类问题：
 * - undocumented：代码调用了清单没登记的标签
 * - unused：清单登记了但代码没有调用点（可能是文档遗留）
 * - mismatched：清单声明 action，代码却用 applyFilters（或反之）
 */
final class HookInspector
{
    private static ?array $cache = null;

    public static function reset(): void
    {
        self::$cache = null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function check(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $catalog = HookCatalog::map();
        $calls = HookCallScanner::scan();

        $byTag = [];
        foreach ($calls as $call) {
            $byTag[$call['tag']][] = $call;
        }

        $undocumented = [];
        $pluginTags = [];
        $mismatched = [];
        foreach ($byTag as $tag => $entries) {
            $kinds = array_values(array_unique(array_column($entries, 'kind')));
            if (!isset($catalog[$tag])) {
                $row = [
                    'tag' => $tag,
                    'kinds' => $kinds,
                    'sites' => array_map(fn(array $c): string => $c['file'] . ':' . $c['line'], $entries),
                ];
                // 插件自有标签（调用点全部落在插件目录内）不算"未登记"，由插件自己维护
                if (self::ownedByPlugin($entries)) {
                    $pluginTags[] = $row;
                } else {
                    $undocumented[] = $row;
                }
                continue;
            }
            $expected = $catalog[$tag]['type'] === 'filter' ? 'applyFilters' : 'doAction';
            $wrong = array_values(array_filter($entries, fn(array $c): bool => $c['kind'] === $expected ? false : in_array($c['kind'], ['doAction', 'applyFilters'], true)));
            if ($wrong !== []) {
                $mismatched[] = [
                    'tag' => $tag,
                    'expected' => $catalog[$tag]['type'],
                    'kinds' => array_values(array_unique(array_column($entries, 'kind'))),
                    'sites' => array_map(fn(array $c): string => $c['file'] . ':' . $c['line'], $wrong),
                ];
            }
        }

        $unused = [];
        foreach ($catalog as $tag => $entry) {
            $hasTrigger = false;
            foreach ($byTag[$tag] ?? [] as $call) {
                if (in_array($call['kind'], ['doAction', 'applyFilters'], true)) {
                    $hasTrigger = true;
                    break;
                }
            }
            if (!$hasTrigger) {
                $unused[] = ['tag' => $tag, 'source' => $entry['source']];
            }
        }

        $listeners = Hook::manager()->listeners();
        $runtime = [];
        foreach (['action', 'filter'] as $type) {
            foreach ($listeners[$type] ?? [] as $listener) {
                $runtime[] = [
                    'type' => $type,
                    'tag' => $listener['tag'],
                    'priority' => $listener['priority'],
                    'source' => $listener['source'],
                    'callback' => $listener['callback'],
                ];
            }
        }

        self::$cache = [
            'catalog' => array_values($catalog),
            'calls' => $calls,
            'runtime' => $runtime,
            'undocumented' => $undocumented,
            'pluginTags' => $pluginTags,
            'unused' => $unused,
            'mismatched' => $mismatched,
            'healthy' => $undocumented === [] && $mismatched === [],
        ];

        return self::$cache;
    }

    /**
     * 判断一组调用点是否全部位于某个插件模块目录内（app/<Plugin>/...）。
     */
    private static function ownedByPlugin(array $entries): bool
    {
        $modules = [];
        foreach ($entries as $entry) {
            $segments = explode('/', (string)$entry['file']);
            if (($segments[0] ?? '') !== 'app' || !isset($segments[1])) {
                return false;
            }
            $modules[strtolower($segments[1])] = true;
        }

        if (count($modules) !== 1) {
            return false;
        }

        $key = array_key_first($modules);
        $module = \PHPEMS\Lib\Plugin\Module\ModuleRegistry::find($key);

        return $module !== null && !$module->isSystem();
    }
}