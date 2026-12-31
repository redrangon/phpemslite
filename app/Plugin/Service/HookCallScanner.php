<?php

namespace PHPEMS\App\Plugin\Service;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * 静态扫描代码里所有 Hook 调用点。
 *
 * 只做文本匹配，不执行任何代码；用于后台"钩滤清单"核对
 * "代码里真实存在哪些触发点/注册点"。
 */
final class HookCallScanner
{
    private const PATTERN = '/Hook::(doAction|applyFilters|addAction|addFilter)\s*\(\s*[\'"]([A-Za-z0-9_.\-]+)[\'"]/';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function scan(): array
    {
        $calls = [];
        foreach (['lib', 'app'] as $root) {
            $dir = PEPATH . '/' . $root;
            if (!is_dir($dir)) {
                continue;
            }
            foreach (self::files($dir) as $file) {
                $content = @file_get_contents($file['path']);
                if ($content === false || !str_contains($content, 'Hook::')) {
                    continue;
                }
                if (!preg_match_all(self::PATTERN, $content, $matches, PREG_OFFSET_CAPTURE)) {
                    continue;
                }
                foreach ($matches[0] as $index => $whole) {
                    $calls[] = [
                        'file' => str_replace('\\', '/', substr($file['path'], strlen(PEPATH) + 1)),
                        'line' => substr_count(substr($content, 0, $whole[1]), "\n") + 1,
                        'kind' => $matches[1][$index][0],
                        'tag' => $matches[2][$index][0],
                    ];
                }
            }
        }

        usort($calls, static function (array $a, array $b): int {
            return [$a['file'], $a['line']] <=> [$b['file'], $b['line']];
        });

        return $calls;
    }

    /**
     * @return array<int, array{path: string}>
     */
    private static function files(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }
            $files[] = ['path' => $file->getPathname()];
        }
        return $files;
    }
}