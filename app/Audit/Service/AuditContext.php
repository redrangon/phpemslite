<?php

namespace PHPEMS\App\Audit\Service;

use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Utils\Env;

/**
 * 单请求审计上下文。
 *
 * 业务事件先进入缓冲区，等控制器返回后统一落库，避免业务事务回滚时
 * 连带把审计记录回滚，也避免审计写入失败打断正常业务。
 */
final class AuditContext
{
    private static bool $started = false;

    private static string $traceId = '';

    private static array $route = [];

    private static string $controller = '';

    private static string $action = '';

    private static int $startedAt = 0;

    /** @var array<int, array<string, mixed>> */
    private static array $events = [];

    private static ?array $user = null;

    private static bool $flushed = false;

    public static function start(string $controller, string $action, array $route): void
    {
        if (self::$started) {
            // 认证/业务事件可能先于路由钩子触发；保留已积累的事件和用户，
            // 只补全后续拿到的路由上下文。
            self::$route = $route !== [] ? $route : self::$route;
            self::$controller = $controller !== '' ? $controller : self::$controller;
            self::$action = $action !== '' ? $action : self::$action;
            return;
        }

        self::$started = true;
        self::$flushed = false;
        self::$traceId = bin2hex(random_bytes(16));
        self::$route = $route;
        self::$controller = $controller;
        self::$action = $action;
        self::$startedAt = defined('TIME') ? (int)TIME : time();
        self::$events = [];
    }

    public static function started(): bool
    {
        return self::$started;
    }

    public static function traceId(): string
    {
        return self::$traceId;
    }

    public static function route(): array
    {
        return self::$route;
    }

    public static function controller(): string
    {
        return self::$controller;
    }

    public static function action(): string
    {
        return self::$action;
    }

    public static function startedAt(): int
    {
        return self::$startedAt;
    }

    public static function setUser(?User $user): void
    {
        if ($user === null) {
            return;
        }

        $raw = $user->getRaw();
        $userid = (int)($raw['userid'] ?? 0);
        if ($userid <= 0) {
            return;
        }

        self::$user = [
            'userid' => $userid,
            'username' => (string)($raw['username'] ?? ''),
            'role' => $user->isAdmin() ? 'admin' : ($user->isTeacher() ? 'teacher' : 'user'),
        ];
    }

    public static function user(): ?array
    {
        return self::$user;
    }

    /**
     * @param array<string, mixed> $event
     */
    public static function add(array $event): void
    {
        $event['trace_id'] = $event['trace_id'] ?? self::$traceId;
        $event['route'] = $event['route'] ?? self::$route;
        $event['controller'] = $event['controller'] ?? self::$controller;
        $event['request_action'] = $event['request_action'] ?? self::$action;
        $event['ip'] = $event['ip'] ?? Env::getClientIp();
        $event['ua'] = $event['ua'] ?? substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $event['time'] = $event['time'] ?? (defined('TIME') ? (int)TIME : time());
        self::$events[] = $event;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function events(): array
    {
        return self::$events;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function consume(): array
    {
        $events = self::$events;
        self::$events = [];
        return $events;
    }

    public static function markFlushed(): void
    {
        self::$flushed = true;
    }

    public static function flushed(): bool
    {
        return self::$flushed;
    }

    public static function reset(): void
    {
        self::$started = false;
        self::$flushed = false;
        self::$traceId = '';
        self::$route = [];
        self::$controller = '';
        self::$action = '';
        self::$startedAt = 0;
        self::$events = [];
        self::$user = null;
    }
}
