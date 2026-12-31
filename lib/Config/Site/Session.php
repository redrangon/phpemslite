<?php

namespace PHPEMS\Lib\Config\Site;

use PHPEMS\Lib\Config\Config;

/**
 * Session 配置
 *
 * `lifetime` 是服务端会话有效期（Redis TTL / gc_maxlifetime），
 * `cookie.lifetime` 是浏览器 Cookie 有效期，0 表示浏览器会话 Cookie。
 *
 * `driver` 可选 `native`（文件存储，单机默认）或 `redis`（多机部署）。
 */
class Session extends Config
{
    public array $config = [
        'default' => [
            'driver' => 'native',
            'lifetime' => 3600,
            'prefix' => 'sess:',
            'cookie' => [
                'lifetime' => 3600,
                'path' => '/',
                'domain' => '',
                'secure' => null,
                'httponly' => true,
                'samesite' => 'Lax',
            ],
        ],
    ];
}