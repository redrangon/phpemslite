<?php

namespace PHPEMS\App\Audit\Service;

/**
 * 审计日志规范化与哈希计算。
 *
 * 当前使用 SHA-256，表里保留 loghashalgo；后续切换 SM3 时只需要替换
 * hash() 的实现，不影响数据结构与校验入口。
 */
final class AuditHasher
{
    public const ALGORITHM = 'sha256';

    public const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    /**
     * 固定字段顺序，避免 JSON 键顺序变化导致同一事件哈希不一致。
     *
     * @param array<string, mixed> $row
     */
    public static function canonical(array $row): string
    {
        $fields = [
            'logid',
            'logtraceid',
            'loguserid',
            'logusername',
            'logrole',
            'logip',
            'logua',
            'logmodule',
            'logaction',
            'logtargettype',
            'logtargetid',
            'logresult',
            'logrisk',
            'logdetail',
            'logprevhash',
            'logtime',
            'loghashalgo',
        ];

        $values = [];
        foreach ($fields as $field) {
            $value = $row[$field] ?? '';
            if ($field === 'logdetail' && is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $values[] = (string)$value;
        }

        return implode("\x1f", $values);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function hash(array $row): string
    {
        $algo = (string)($row['loghashalgo'] ?? self::ALGORITHM);
        $algo = in_array($algo, hash_algos(), true) ? $algo : self::ALGORITHM;

        return hash($algo, self::canonical($row));
    }
}
