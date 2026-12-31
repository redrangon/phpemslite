<?php

namespace PHPEMS\App\Plugin\Service;

/**
 * 插件安装信息状态计算（纯函数，不访问数据库）。
 */
class PluginMigrationStatus
{
    /**
     * @param array<int,object{name:string,checksum:string}> $files
     * @param array<string,array<string,mixed>> $rows
     * @param array<int,string> $schemaTables
     * @param callable(string):bool $tableExists
     * @return array<string,mixed>
     */
    public static function build(
        string $scope,
        array $files,
        array $rows,
        array $schemaTables,
        callable $tableExists
    ): array {
        $migrations = [];
        $pending = 0;
        $failed = 0;
        $running = 0;

        foreach ($files as $file) {
            $row = $rows[$scope . '/' . $file->name] ?? null;
            $status = $row === null ? 0 : (int)$row['migrationstatus'];
            $drift = $status === 2 && (string)$row['migrationchecksum'] !== $file->checksum;
            $pending += $status !== 2 ? 1 : 0;
            $failed += $status === 3 ? 1 : 0;
            $running += $status === 1 ? 1 : 0;
            $migrations[] = [
                'name' => $file->name,
                'status' => $status,
                'statusText' => self::statusText($status),
                'appliedAt' => $row === null ? 0 : (int)$row['migrationendtime'],
                'drift' => $drift,
            ];
        }

        $missing = self::missingTables($schemaTables, $tableExists);
        [$state, $stateText] = self::resolveState($failed, $running, $pending, $missing, $files, $schemaTables);

        return [
            'state' => $state,
            'stateText' => $stateText,
            'total' => count($files),
            'pending' => $pending,
            'failed' => $failed,
            'running' => $running,
            'missing' => $missing,
            'migrations' => $migrations,
        ];
    }

    /**
     * @param array<int,string> $schemaTables
     * @param callable(string):bool $tableExists
     * @return array<int,string>
     */
    public static function missingTables(array $schemaTables, callable $tableExists): array
    {
        $missing = [];
        foreach ($schemaTables as $table) {
            $table = trim((string)$table);
            if ($table === '' || !preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                continue;
            }
            if (!$tableExists($table)) {
                $missing[] = $table;
            }
        }
        return $missing;
    }

    /**
     * @param array<int,object> $files
     * @param array<int,string> $schemaTables
     * @return array{0:string,1:string}
     */
    public static function resolveState(
        int $failed,
        int $running,
        int $pending,
        array $missing,
        array $files,
        array $schemaTables
    ): array {
        if ($failed > 0) {
            return ['failed', '安装失败'];
        }
        if ($running > 0) {
            return ['running', '安装中'];
        }
        if ($pending > 0) {
            return ['pending', '待安装'];
        }
        if ($missing !== []) {
            return ['missing', '缺表'];
        }
        if ($files === [] && $schemaTables === []) {
            return ['none', '无数据库'];
        }
        return ['ready', '已就绪'];
    }

    public static function statusText(int $status): string
    {
        return match ($status) {
            0 => '待执行',
            1 => '执行中',
            2 => '已完成',
            3 => '失败',
            default => '未知',
        };
    }
}
