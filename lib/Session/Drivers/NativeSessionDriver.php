<?php
// Core/Session/Drivers/NativeSessionDriver.php

namespace PHPEMS\Lib\Session\Drivers;

use PHPEMS\Lib\Session\SessionCookie;
use PHPEMS\Lib\Session\SessionDriverInterface;

/**
 * 原生文件会话驱动
 *
 * 构造期不启动 Session、不写 Cookie 参数；统一在 start() 前由 SessionCookie 设置，
 * 保证 HttpOnly / SameSite 在任何调用路径下都生效。
 */
class NativeSessionDriver implements SessionDriverInterface
{
    /** @var array<string, mixed> */
    protected array $config = [
        'lifetime' => 3600,
        'path' => '/',
        'domain' => '',
        'secure' => null,
        'samesite' => 'Lax',
    ];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(array $config = [])
    {
        $this->config = array_merge($this->config, $config);
        $lifetime = (int)($this->config['lifetime'] ?? 0);
        if ($lifetime > 0 && session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string)$lifetime);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function cookieOptions(): array
    {
        if (isset($this->config['cookie']) && is_array($this->config['cookie'])) {
            return $this->config['cookie'];
        }

        // 兼容旧配置键
        return [
            'lifetime' => (int)($this->config['lifetime'] ?? 0),
            'path' => (string)($this->config['path'] ?? '/'),
            'domain' => (string)($this->config['domain'] ?? ''),
            'secure' => $this->config['secure'] ?? null,
            'httponly' => true,
            'samesite' => (string)($this->config['samesite'] ?? 'Lax'),
        ];
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            SessionCookie::apply($this->cookieOptions());
            session_start();
        }
    }

    public function get(string $key, $default = null)
    {
        $this->start();
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, $value): void
    {
        $this->start();
        $_SESSION[$key] = $value;
    }

    public function delete(string $key): void
    {
        $this->start();
        unset($_SESSION[$key]);
    }

    public function clear(): void
    {
        $this->start();
        $_SESSION = [];
    }

    public function regenerateId(): void
    {
        $this->start();
        session_regenerate_id(true);
    }

    public function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $_SESSION = [];
    }
}