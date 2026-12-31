<?php

namespace PHPEMS\Lib\Plugin\Module;

use RuntimeException;

/**
 * 把路由中的小写模块段解析成真实文件系统大小写。
 *
 * 路由段由 Request 统一转成小写，但 app 下的模块、控制器和模板目录保留
 * StudlyCaps 命名。这里以 ModuleRegistry 的真实模块路径为起点，再按实际目录
 * 项匹配 endpoint / controller，避免用 ucfirst() 猜测 ScriptCourse 这类目录名。
 */
final class ModulePathResolver
{
    /** @var array<string, string|null> */
    private static array $modulePaths = [];

    /** @var array<string, array<string, string>> */
    private static array $entries = [];

    public static function reset(): void
    {
        self::$modulePaths = [];
        self::$entries = [];
    }

    public static function moduleDir(string $key): ?string
    {
        $path = self::modulePath($key);

        return $path === null ? null : basename($path);
    }

    public static function modulePath(string $key): ?string
    {
        $key = strtolower(trim($key));
        if (!self::isSegment($key)) {
            return null;
        }
        if (array_key_exists($key, self::$modulePaths)) {
            return self::$modulePaths[$key];
        }

        $module = ModuleRegistry::find($key);
        if ($module === null || $module->path === '' || !is_dir($module->path)) {
            return self::$modulePaths[$key] = null;
        }

        return self::$modulePaths[$key] = rtrim(str_replace('\\', '/', $module->path), '/');
    }

    public static function moduleConfigClass(string $key): ?string
    {
        $dir = self::moduleDir($key);
        if ($dir === null) {
            return null;
        }

        $class = 'PHPEMS\\App\\' . $dir . '\\Service\\ModuleConfig';

        return class_exists($class) ? $class : null;
    }

    public static function controllerClass(string $key, string $endpoint, string $controller): ?string
    {
        $modulePath = self::modulePath($key);
        $moduleDir = self::moduleDir($key);
        if ($modulePath === null || $moduleDir === null) {
            return null;
        }

        $endpoint = strtolower(trim($endpoint));
        $controller = strtolower(trim($controller));
        if (!self::isSegment($endpoint) || !self::isSegment($controller)) {
            return null;
        }

        $endpointDir = self::matchDirectory($modulePath . '/Controller', $endpoint);
        if ($endpointDir === null) {
            return null;
        }

        $controllerFile = self::matchFile($modulePath . '/Controller/' . $endpointDir, $controller);
        if ($controllerFile === null) {
            return null;
        }

        $class = 'PHPEMS\\App\\' . $moduleDir . '\\Controller\\' . $endpointDir . '\\' . $controllerFile;

        return class_exists($class) ? $class : null;
    }

    /**
     * @return array{template_dir: string, compile_dir: string}|null
     */
    public static function templatePaths(string $key, string $endpoint): ?array
    {
        $modulePath = self::modulePath($key);
        $moduleDir = self::moduleDir($key);
        if ($modulePath === null || $moduleDir === null) {
            return null;
        }

        $endpoint = strtolower(trim($endpoint));
        if (!self::isSegment($endpoint)) {
            return null;
        }

        $endpointDir = self::matchDirectory($modulePath . '/Tpls', $endpoint);
        if ($endpointDir === null) {
            return null;
        }

        return [
            'template_dir' => $modulePath . '/Tpls/' . $endpointDir . '/',
            'compile_dir' => self::projectRoot()
                . '/storage/templates/app/' . $moduleDir . '/' . $endpointDir . '/',
        ];
    }

    private static function isSegment(string $segment): bool
    {
        return $segment !== '' && preg_match('/^[a-z][a-z0-9_]*$/', $segment) === 1;
    }

    private static function matchDirectory(string $base, string $segment): ?string
    {
        $entries = self::entries($base, 'dir');

        return $entries[$segment] ?? null;
    }

    private static function matchFile(string $base, string $segment): ?string
    {
        $entries = self::entries($base, 'file');

        return $entries[$segment] ?? null;
    }

    /**
     * @return array<string, string>
     */
    private static function entries(string $base, string $type): array
    {
        $cacheKey = $type . ':' . $base;
        if (isset(self::$entries[$cacheKey])) {
            return self::$entries[$cacheKey];
        }
        if (!is_dir($base)) {
            return self::$entries[$cacheKey] = [];
        }

        $map = [];
        foreach (scandir($base) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $base . '/' . $entry;
            if ($type === 'dir') {
                if (!is_dir($path)) {
                    continue;
                }
                $actual = $entry;
            } else {
                if (!is_file($path) || strtolower(pathinfo($entry, PATHINFO_EXTENSION)) !== 'php') {
                    continue;
                }
                $actual = pathinfo($entry, PATHINFO_FILENAME);
            }

            $lower = strtolower($actual);
            if (isset($map[$lower])) {
                throw new RuntimeException(sprintf(
                    '目录或文件名存在仅大小写不同的冲突：%s（%s / %s）',
                    $base,
                    $map[$lower],
                    $entry
                ));
            }
            $map[$lower] = $actual;
        }

        return self::$entries[$cacheKey] = $map;
    }

    private static function projectRoot(): string
    {
        $root = defined('PEPATH') ? PEPATH : dirname(__DIR__, 3);

        return rtrim(str_replace('\\', '/', $root), '/');
    }
}
