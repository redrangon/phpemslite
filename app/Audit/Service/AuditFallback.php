<?php

namespace PHPEMS\App\Audit\Service;

/**
 * 审计数据库不可用时的降级文件。
 *
 * 文件放在 storage/audit 下，Web 访问已被 storage 拒绝规则拦截。
 */
final class AuditFallback
{
    /**
     * @param array<string, mixed> $event
     */
    public static function write(array $event, string $error = ''): void
    {
        $root = defined('PEPATH') ? PEPATH : dirname(__DIR__, 4);
        $dir = $root . '/storage/audit';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $safeEvent = AuditMasker::detail($event, 65536);
        $decoded = json_decode($safeEvent, true);
        $safeEvent = is_array($decoded) ? $decoded : ['text' => $safeEvent];

        $payload = [
            'error' => $error,
            'event' => $safeEvent,
            'time' => date('c'),
            'fallbackhash' => hash('sha256', json_encode($safeEvent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        ];
        $line = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($line === false) {
            $line = '{"error":"audit fallback encode failed"}';
        }

        @file_put_contents(
            $dir . '/fallback-' . date('Ymd') . '.log',
            $line . "\n",
            FILE_APPEND | LOCK_EX
        );
    }
}
