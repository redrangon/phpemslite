<?php

namespace PHPEMS\Lib\Session;

/**
 * Session Cookie 参数统一入口
 *
 * 所有驱动在 session_start() 之前调用，避免 Native / Redis 各写一套导致
 * HttpOnly、SameSite 只在某一个驱动下生效。
 */
final class SessionCookie
{
    /**
     * @param array<string, mixed> $cookie lifetime/path/domain/secure/httponly/samesite
     */
    public static function apply(array $cookie = []): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        if (headers_sent($file, $line)) {
            error_log("SessionCookie: headers already sent at {$file}:{$line}, cookie params skipped");
            return;
        }

        $secure = $cookie['secure'] ?? null;
        if ($secure === null) {
            $https = $_SERVER['HTTPS'] ?? '';
            $secure = $https !== '' && strtolower((string)$https) !== 'off';
        }

        session_set_cookie_params([
            'lifetime' => (int)($cookie['lifetime'] ?? 0),
            'path' => (string)($cookie['path'] ?? '/'),
            'domain' => (string)($cookie['domain'] ?? ''),
            'secure' => (bool)$secure,
            'httponly' => (bool)($cookie['httponly'] ?? true),
            'samesite' => (string)($cookie['samesite'] ?? 'Lax'),
        ]);
    }
}