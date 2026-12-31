<?php
// Core/Session/SessionManager.php

namespace PHPEMS\Lib\Session;

use PHPEMS\Lib\Config\Site\Session;
use PHPEMS\Lib\Session\Drivers\NativeSessionDriver;
use PHPEMS\Lib\Session\Drivers\RedisSessionDriver;

/**
 * 会话入口（单例 + 静态转发）。
 *
 * 实例方法一律通过 `__callStatic` 转发给具体驱动，这里用 `@method` 把契约声明出来，
 * 让静态分析和 IDE 都能看到，而不是把驱动接口再抄一遍。
 *
 * 初始化分两步：`init()` 只固定配置并注册处理器（Redis 场景），不启动 Session；
 * 第一次读写时才 `session_start()`，避免在响应头已发之后才启动。
 *
 * @method static void start()
 * @method static mixed get(string $key, mixed $default = null)
 * @method static void set(string $key, mixed $value)
 * @method static void delete(string $key)
 * @method static void clear()
 * @method static void regenerateId()
 * @method static void destroy()
 */
class SessionProvider
{
    protected static ?self $instance = null;
    /** @var array<string, mixed> */
    protected static array $config = [];
    protected SessionDriverInterface $driver;

    /**
     * @param array<string, mixed> $config
     */
    private function __construct(string $driver, array $config = [])
    {
        $lifetime = (int)($config['lifetime'] ?? 3600);
        if ($lifetime > 0 && session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', (string)$lifetime);
        }

        $this->driver = match ($driver) {
            'native' => new NativeSessionDriver($config),
            'redis' => new RedisSessionDriver($config),
            default => throw new \InvalidArgumentException("Unsupported session driver: {$driver}"),
        };
    }

    /**
     * 在请求早期固定配置并注册处理器；不启动 Session。
     * 必须早于任何 session_start() 调用。
     *
     * @param array<string, mixed> $config
     */
    public static function init(array $config = []): void
    {
        if (self::$instance !== null) {
            return;
        }
        self::$config = $config;
        self::getInstance();
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function getInstance(?string $driver = null, array $config = []): self
    {
        if (self::$instance === null) {
            $config = $config ?: (self::$config ?: (array)DI(Session::class)->getRaw());
            $driver = $driver ?? (string)($config['driver'] ?? 'native');
            self::$instance = new self($driver, $config);
        }
        return self::$instance;
    }

    public static function has(string $key): bool
    {
        $instance = self::getInstance();
        return $instance->driver->get($key) !== null;
    }

    // 静态快捷方法（可选）
    public static function __callStatic($name, $arguments)
    {
        $instance = self::getInstance();
        if (!method_exists($instance->driver, $name)) {
            throw new \BadMethodCallException("Method [{$name}] not exists on session driver.");
        }
        return $instance->driver->$name(...$arguments);
    }
}