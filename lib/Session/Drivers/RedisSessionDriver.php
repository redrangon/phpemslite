<?php
// Core/Session/Drivers/RedisSessionDriver.php

namespace PHPEMS\Lib\Session\Drivers;

use PHPEMS\Lib\Session\Handlers\RedisSessionHandler;
use PHPEMS\Lib\Session\SessionCookie;
use PHPEMS\Lib\Session\SessionDriverInterface;

/**
 * Redis 会话驱动
 *
 * 采用「Python 式」分工：本类只做应用层 API（get/set/delete/...），
 * PHP 的 SessionHandlerInterface 由 RedisSessionHandler 实现。
 * PHP 8.5 起 session_set_save_handler() 的多回调写法已弃用，
 * 必须传实现接口的对象，第二个参数 true 保证请求结束时 session_write_close()。
 */
class RedisSessionDriver implements SessionDriverInterface
{
    protected \Redis $redis;
    protected string $prefix;
    protected int $lifetime;

    /** @var array<string, mixed> */
    protected array $cookie;

    /**
     * @param array<string, mixed> $config
     *     prefix    Redis key 前缀，默认 sess:
     *     lifetime  服务端 TTL，默认 3600
     *     cookie    SessionCookie::apply() 的参数
     */
    public function __construct(array $config)
    {
        $redisClient = DI('redis.default');
        $this->redis = $redisClient->getClient();
        $this->prefix = (string)($config['prefix'] ?? 'sess:');
        $this->lifetime = (int)($config['lifetime'] ?? 3600);
        $this->cookie = (array)($config['cookie'] ?? []);
        $this->registerHandler();
    }

    protected function registerHandler(): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            throw new \RuntimeException('Session 已启动，无法注册 Redis 会话处理器');
        }
        if (headers_sent($file, $line)) {
            throw new \RuntimeException("响应已开始输出（{$file}:{$line}），无法注册 Redis 会话处理器");
        }

        $handler = new RedisSessionHandler($this->redis, $this->prefix, $this->lifetime);
        if (!session_set_save_handler($handler, true)) {
            throw new \RuntimeException('Redis 会话处理器注册失败');
        }
    }

    public function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            SessionCookie::apply($this->cookie);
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