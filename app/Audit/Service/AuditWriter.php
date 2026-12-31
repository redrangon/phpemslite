<?php

namespace PHPEMS\App\Audit\Service;

use PHPEMS\App\Audit\Service\Model\AuditChain;
use PHPEMS\App\Audit\Service\Model\AuditLog;
use PHPEMS\Lib\DataBase\DB;
use Throwable;

/**
 * 审计日志落库器。
 *
 * 每次写入都在链头行锁内分配 logid 并计算哈希，保证单条链路连续。
 */
final class AuditWriter
{
    private const SAVEPOINT = 'pe_audit_write';

    /**
     * @param array<string, mixed> $event
     */
    public static function write(array $event): bool
    {
        $db = AuditLog::getDB();
        $ownsTransaction = !$db->inTransaction();

        try {
            if ($ownsTransaction) {
                $db->beginTransaction();
            } else {
                $db->query('SAVEPOINT ' . self::SAVEPOINT);
            }

            $chain = AuditChain::getQuery()
                ->where('chainid', 1)
                ->lockForUpdate()
                ->first();

            if (!$chain) {
                AuditChain::getQuery()->insert([
                    'chainid' => 1,
                    'chainlastid' => 0,
                    'chainhash' => AuditHasher::GENESIS_HASH,
                    'chaincount' => 0,
                ]);
                $chain = [
                    'chainid' => 1,
                    'chainlastid' => 0,
                    'chainhash' => AuditHasher::GENESIS_HASH,
                    'chaincount' => 0,
                ];
            }

            $logId = (int)($chain['chainlastid'] ?? 0) + 1;
            $prevHash = (string)($chain['chainhash'] ?? AuditHasher::GENESIS_HASH);
            if ($prevHash === '') {
                $prevHash = AuditHasher::GENESIS_HASH;
            }

            $row = self::buildRow($event, $logId, $prevHash);
            AuditLog::getQuery()->insert($row);

            AuditChain::getQuery()->where('chainid', 1)->update([
                'chainlastid' => $logId,
                'chainhash' => $row['loghash'],
                'chaincount' => (int)($chain['chaincount'] ?? 0) + 1,
            ]);

            if ($ownsTransaction) {
                $db->commit();
            } else {
                $db->query('RELEASE SAVEPOINT ' . self::SAVEPOINT);
            }

            return true;
        } catch (Throwable $e) {
            try {
                if ($ownsTransaction && $db->inTransaction()) {
                    $db->rollBack();
                } elseif (!$ownsTransaction) {
                    $db->query('ROLLBACK TO SAVEPOINT ' . self::SAVEPOINT);
                    $db->query('RELEASE SAVEPOINT ' . self::SAVEPOINT);
                }
            } catch (Throwable) {
                // 回滚失败不覆盖原始错误。
            }

            try {
                AuditFallback::write($event, $e->getMessage());
            } catch (Throwable) {
                // 审计降级也不能打断正常业务。
            }
            return false;
        }
    }

    /**
     * @param array<string, mixed> $event
     * @return array<string, mixed>
     */
    private static function buildRow(array $event, int $logId, string $prevHash): array
    {
        $detail = $event['detail'] ?? [];
        if (is_array($detail) || is_object($detail)) {
            $detail = AuditMasker::detail($detail, (int)($event['detail_max_length'] ?? 4096));
        } else {
            $detail = AuditMasker::detail((string)$detail, (int)($event['detail_max_length'] ?? 4096));
        }

        $row = [
            'logid' => $logId,
            'logtraceid' => substr((string)($event['trace_id'] ?? ''), 0, 32),
            'loguserid' => (int)($event['userid'] ?? 0),
            'logusername' => substr((string)($event['username'] ?? ''), 0, 64),
            'logrole' => substr((string)($event['role'] ?? 'guest'), 0, 32),
            'logip' => substr((string)($event['ip'] ?? '0.0.0.0'), 0, 45),
            'logua' => substr((string)($event['ua'] ?? ''), 0, 255),
            'logmodule' => substr((string)($event['module'] ?? 'core'), 0, 64),
            'logaction' => substr((string)($event['action'] ?? 'unknown'), 0, 96),
            'logtargettype' => substr((string)($event['target_type'] ?? ''), 0, 64),
            'logtargetid' => substr((string)($event['target_id'] ?? ''), 0, 64),
            'logresult' => substr((string)($event['result'] ?? 'success'), 0, 16),
            'logrisk' => substr((string)($event['risk'] ?? 'low'), 0, 16),
            'logdetail' => $detail,
            'logprevhash' => $prevHash,
            'loghashalgo' => AuditHasher::ALGORITHM,
            'logtime' => (int)($event['time'] ?? (defined('TIME') ? TIME : time())),
        ];
        $row['loghash'] = AuditHasher::hash($row);

        return $row;
    }
}
