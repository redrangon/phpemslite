<?php

namespace PHPEMS\App\Audit\Service;

use PHPEMS\App\Audit\Service\Model\AuditChain;
use PHPEMS\App\Audit\Service\Model\AuditLog;
use PHPEMS\Lib\Config\Audit\Audit;
use PHPEMS\Lib\Core\Request\RequestInterface;
use Throwable;

/**
 * 安全审计门面。
 *
 * 业务只调用 record() 或发送 audit.event；本类负责缓冲、补全用户上下文、
 * 统一脱敏、落库和链路校验。
 */
final class AuditService
{
    private static ?Audit $config = null;

    private static bool $writing = false;

    private static bool $shutdownRegistered = false;

    public static function config(): Audit
    {
        if (self::$config === null) {
            self::$config = new Audit();
        }
        return self::$config;
    }

    public static function enabled(): bool
    {
        return self::config()->isEnabled();
    }

    public static function mode(): string
    {
        return self::config()->getMode();
    }

    public static function isWriting(): bool
    {
        return self::$writing;
    }

    public static function begin(string $controller, string $action, array $route): void
    {
        if (!self::enabled()) {
            return;
        }

        AuditContext::start($controller, $action, $route);
        if (!self::$shutdownRegistered) {
            self::$shutdownRegistered = true;
            register_shutdown_function(static function (): void {
                if (AuditContext::started() && !AuditContext::flushed()) {
                    self::flush();
                }
            });
        }

        try {
            $request = \DI(RequestInterface::class);
            AuditContext::setUser($request->getUser());
        } catch (Throwable) {
            // 匿名请求或 CLI 下没有请求对象，保持 guest 上下文。
        }
    }

    /**
     * 控制器正常返回时调用。
     *
     * @param mixed $result
     */
    public static function finish(mixed $result): void
    {
        if (!self::enabled() || !AuditContext::started()) {
            return;
        }

        if (self::config()->shouldLogAdminAccess()) {
            $route = AuditContext::route();
            $endpoint = (string)($route[1] ?? '');
            if (in_array($endpoint, ['master', 'teach'], true)) {
                AuditContext::add([
                    'module' => (string)($route[0] ?? 'core'),
                    'action' => 'request.access',
                    'target_type' => 'route',
                    'target_id' => implode('/', array_filter($route, static fn($v) => is_string($v) && $v !== '')),
                    'result' => 'success',
                    'risk' => 'low',
                    'detail' => [
                        'method' => (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                        'controller' => AuditContext::controller(),
                        'action' => AuditContext::action(),
                    ],
                ]);
            }
        }

        self::flush();
    }

    public static function fail(Throwable $e, string $controller, array $route): void
    {
        if (!self::enabled()) {
            return;
        }

        if (!AuditContext::started()) {
            AuditContext::start($controller, 'exception', $route);
        }

        $code = (int)$e->getCode();
        $risk = in_array($code, [401, 403], true) ? 'high' : 'medium';

        // 认证流程通常先发送 auth.denied，再通过异常中断请求；
        // 这里不再重复写一条 request.exception，保留权限拒绝本身的明确原因。
        $events = AuditContext::events();
        $last = $events === [] ? null : $events[array_key_last($events)];
        $lastAction = is_array($last) ? (string)($last['action'] ?? '') : '';
        if (in_array($code, [401, 403], true) && $lastAction === 'auth.denied') {
            self::flush();
            return;
        }
        if ($lastAction === 'auth.login.failed') {
            self::flush();
            return;
        }

        AuditContext::add([
            'module' => (string)($route[0] ?? 'core'),
            'action' => 'request.exception',
            'target_type' => 'exception',
            'target_id' => get_class($e),
            'result' => $code === 403 ? 'denied' : 'error',
            'risk' => $risk,
            'detail' => [
                'code' => $code,
                'class' => get_class($e),
                'message' => mb_substr($e->getMessage(), 0, 500),
                'controller' => $controller,
            ],
        ]);

        self::flush();
    }

    /**
     * 业务事件入口。
     *
     * @param array<string, mixed> $event
     */
    public static function record(array $event): void
    {
        if (!self::enabled()) {
            return;
        }

        if (!AuditContext::started()) {
            AuditContext::start('', 'event', []);
        }

        AuditContext::add(self::normalizeEvent($event));
    }

    /**
     * @param array<string, mixed> $event
     * @return array<string, mixed>
     */
    private static function normalizeEvent(array $event): array
    {
        $user = AuditContext::user();
        $event['userid'] = $event['userid'] ?? ($user['userid'] ?? 0);
        $event['username'] = $event['username'] ?? ($user['username'] ?? '');
        $event['role'] = $event['role'] ?? ($user['role'] ?? 'guest');
        $event['module'] = mb_substr((string)($event['module'] ?? 'core'), 0, 64);
        $event['action'] = mb_substr((string)($event['action'] ?? 'unknown'), 0, 96);
        $event['target_type'] = mb_substr((string)($event['target_type'] ?? ''), 0, 64);
        $event['target_id'] = mb_substr((string)($event['target_id'] ?? ''), 0, 64);
        $event['result'] = in_array((string)($event['result'] ?? 'success'), ['success', 'failure', 'denied', 'error', 'unknown'], true)
            ? (string)$event['result']
            : 'unknown';
        $event['risk'] = in_array((string)($event['risk'] ?? 'low'), ['low', 'medium', 'high', 'critical'], true)
            ? (string)$event['risk']
            : 'medium';
        $event['detail_max_length'] = (int)($event['detail_max_length'] ?? (self::config()->getRaw()['detailMaxLength'] ?? 4096));

        return $event;
    }

    public static function flush(): void
    {
        if (!self::enabled() || !AuditContext::started() || AuditContext::flushed()) {
            return;
        }

        $events = AuditContext::consume();
        AuditContext::markFlushed();

        if ($events === []) {
            return;
        }

        self::$writing = true;
        try {
            foreach ($events as $event) {
                AuditWriter::write($event);
            }
        } finally {
            self::$writing = false;
        }
    }

    /**
     * 后台状态，不查审计表。
     *
     * @return array<string, mixed>
     */
    public static function status(): array
    {
        $raw = self::config()->getRaw();
        return [
            'enabled' => self::enabled(),
            'mode' => self::mode(),
            'retentionDays' => (int)($raw['retentionDays'] ?? 365),
            'logAdminAccess' => self::config()->shouldLogAdminAccess(),
            'logModelChanges' => (bool)($raw['logModelChanges'] ?? true),
        ];
    }

    /**
     * 校验整条哈希链。返回首个异常和统计，不抛异常。
     *
     * @return array<string, mixed>
     */
    public static function verifyChain(): array
    {
        $rows = AuditLog::getQuery()->orderBy('logid', 'asc')->get();
        $prev = AuditHasher::GENESIS_HASH;
        $checked = 0;
        $bad = [];
        $last = null;

        foreach ($rows as $row) {
            $checked++;
            $last = $row;
            if ((string)($row['logprevhash'] ?? '') !== $prev) {
                $bad[] = ['logid' => (int)$row['logid'], 'reason' => '前序哈希不连续'];
            }
            if (!hash_equals((string)($row['loghash'] ?? ''), AuditHasher::hash($row))) {
                $bad[] = ['logid' => (int)$row['logid'], 'reason' => '当前哈希不匹配'];
            }
            $prev = (string)($row['loghash'] ?? '');
            if (count($bad) >= 20) {
                break;
            }
        }

        $head = AuditChain::getQuery()->where('chainid', 1)->first();
        if ($bad === []) {
            if (!$head) {
                $bad[] = ['logid' => 0, 'reason' => '链头记录缺失'];
            } else {
                if ((int)$head['chaincount'] !== $checked) {
                    $bad[] = ['logid' => 0, 'reason' => '链头计数与日志数量不一致'];
                }
                $headHash = (string)$head['chainhash'];
                $lastHash = $last ? (string)($last['loghash'] ?? '') : AuditHasher::GENESIS_HASH;
                if (!hash_equals($headHash, $lastHash)) {
                    $bad[] = ['logid' => 0, 'reason' => '链头哈希与末条日志不一致'];
                }
                if ($last && (int)$head['chainlastid'] !== (int)$last['logid']) {
                    $bad[] = ['logid' => 0, 'reason' => '链头编号与末条日志不一致'];
                }
            }
        }

        return [
            'checked' => $checked,
            'bad' => $bad,
            'status' => $bad === [] ? 'ok' : 'broken',
            'head' => $head ? [
                'lastid' => (int)$head['chainlastid'],
                'hash' => (string)$head['chainhash'],
                'count' => (int)$head['chaincount'],
            ] : null,
        ];
    }

    /**
     * 单条日志哈希自检。
     *
     * @param array<string, mixed> $row
     */
    public static function verifyRow(array $row): bool
    {
        return hash_equals((string)($row['loghash'] ?? ''), AuditHasher::hash($row));
    }
}
