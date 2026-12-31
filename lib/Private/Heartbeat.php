<?php

namespace PHPEMS\Lib\Private;

use PHPEMS\Lib\Config\Site\License as LicenseConfig;
use Throwable;

/**
 * 构建心跳（静默上报）。
 *
 * 设计约束（刻意如此）：
 *   1. 绝不阻断业务：任何异常、超时都吞掉；
 *   2. 绝不频繁：按 interval（默认 1 天）节流，管理员访问后台或 CLI status 时才检查；
 *   3. 断网可恢复：失败入本地队列（最多 20 条），下次检查时按间隔重试；
 *   4. 只上报非敏感信息：客户名、域名、指纹、内核哈希、状态；不含任何业务/用户数据。
 */
final class Heartbeat
{
    private const MAX_PENDING = 20;

    private bool $enabled;

    private string $url;

    private int $interval;

    private int $timeout;

    private string $stateFile;

    /**
     * @param array<string, mixed>|null $options
     */
    public function __construct(?array $options = null)
    {
        $config = (new LicenseConfig())->getRaw();
        $options = array_merge($config, $options ?? []);

        $this->enabled = (bool)($options['heartbeatEnabled'] ?? false);
        $this->url = trim((string)($options['heartbeatUrl'] ?? ''));
        $this->interval = max(300, (int)($options['heartbeatInterval'] ?? 86400));
        $this->timeout = max(1, (int)($options['heartbeatTimeout'] ?? 3));
        $this->stateFile = (string)($options['heartbeatFile'] ?? (dirname((string)($options['stateFile'] ?? '')) . '/heartbeat.json'));
    }

    /**
     * 按节流规则决定是否上报。
     *
     * @param array<string, mixed> $status BuildMeta::status() 的返回值
     * @return array{sent: bool, skipped: string, pending: int}
     */
    public function maybeSend(array $status): array
    {
        $result = ['sent' => false, 'skipped' => '', 'pending' => 0];
        if (!$this->enabled || $this->url === '') {
            $result['skipped'] = 'disabled';

            return $result;
        }

        $state = $this->readState();
        $now = time();
        $lastAt = (int)($state['lastAt'] ?? 0);
        $pending = $this->normalizePending($state['pending'] ?? []);
        $due = ($now - $lastAt) >= $this->interval;

        if (!$due && $pending === []) {
            $result['skipped'] = 'interval';
            $result['pending'] = 0;

            return $result;
        }

        $payload = $this->payload($status, $now);
        $ok = $this->post($payload);

        if ($ok) {
            $state['lastAt'] = $now;
            $state['lastOkAt'] = $now;
            // 补发历史积压
            $sentPending = [];
            foreach ($pending as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (!$this->post($item)) {
                    $sentPending[] = $item;
                }
            }
            $state['pending'] = $sentPending;
            $result['sent'] = true;
        } else {
            $pending[] = $payload;
            $state['pending'] = array_slice($pending, -self::MAX_PENDING);
            $state['lastFailAt'] = $now;
        }

        $this->writeState($state);
        $result['pending'] = is_array($state['pending'] ?? null) ? count($state['pending']) : 0;

        return $result;
    }

    /**
     * @param array<string, mixed> $status
     * @return array<string, mixed>
     */
    private function payload(array $status, int $now): array
    {
        $license = $this->readLicense();

        return [
            'customer' => (string)($status['customer'] ?? ''),
            'edition' => (string)($status['edition'] ?? ''),
            'valid' => (bool)($status['valid'] ?? false),
            'reason' => (string)($status['reason'] ?? ''),
            'domain' => (string)($status['domain'] ?? ''),
            'domainKind' => (string)($status['domainKind'] ?? ''),
            'sites' => (int)($status['sites'] ?? 0),
            'sitesSeen' => (int)($status['sitesSeen'] ?? 0),
            'overQuota' => (bool)($status['overQuota'] ?? false),
            'fingerprint' => (string)($status['fingerprint'] ?? ''),
            'coreHash' => (string)($status['coreHash'] ?? ''),
            'licenseId' => (string)($license['nonce'] ?? ''),
            'note' => (string)($license['note'] ?? ''),
            'php' => PHP_VERSION,
            'at' => date('Y-m-d H:i:s', $now),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function post(array $payload): bool
    {
        $body = (string)json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        try {
            if (function_exists('curl_init')) {
                $ch = curl_init($this->url);
                if ($ch === false) {
                    return false;
                }
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => $body,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_CONNECTTIMEOUT => $this->timeout,
                    CURLOPT_TIMEOUT => $this->timeout,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                ]);
                $response = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
                curl_close($ch);

                return $response !== false && $code >= 200 && $code < 300;
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => $body,
                    'timeout' => $this->timeout,
                    'ignore_errors' => true,
                ],
            ]);
            $response = @file_get_contents($this->url, false, $context);

            return $response !== false;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readLicense(): array
    {
        $config = (new LicenseConfig())->getRaw();
        $file = (string)($config['licenseFile'] ?? '');
        if ($file === '' || !is_file($file)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function readState(): array
    {
        if ($this->stateFile === '' || !is_file($this->stateFile)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($this->stateFile), true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeState(array $state): void
    {
        if ($this->stateFile === '') {
            return;
        }
        $dir = dirname($this->stateFile);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        @file_put_contents(
            $this->stateFile,
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    /**
     * @param mixed $pending
     * @return array<int, array<string, mixed>>
     */
    private function normalizePending(mixed $pending): array
    {
        if (!is_array($pending)) {
            return [];
        }
        $list = [];
        foreach ($pending as $item) {
            if (is_array($item)) {
                $list[] = $item;
            }
        }

        return array_slice($list, -self::MAX_PENDING);
    }
}
