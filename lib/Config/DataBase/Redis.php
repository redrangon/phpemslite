<?php

namespace PHPEMS\Lib\Config\DataBase;

use PHPEMS\Lib\Config\Config;

class Redis extends Config
{
    public array $config = [
        'default' => [
            'name' => 'redisDefault',
            'host' => '127.0.0.1',
            'port' => 6379,
            'password' => '',
            'database' => 0,
            'timeout' => 0.0,
            'retry_interval' => 0,
            'read_timeout' => 0.0
        ]
    ];

    /**
     * 允许用环境变量覆盖，供集成测试挑一个独立 db 索引，避免冲掉开发环境的会话。
     *
     * 映射：PE_REDIS_HOST / PE_REDIS_PORT / PE_REDIS_PASSWORD / PE_REDIS_DATABASE
     */
    public function __construct($name = 'default')
    {
        parent::__construct($name);

        $map = [
            'PE_REDIS_HOST' => 'host',
            'PE_REDIS_PORT' => 'port',
            'PE_REDIS_PASSWORD' => 'password',
            'PE_REDIS_DATABASE' => 'database',
        ];

        foreach ($map as $env => $key) {
            $value = getenv($env);
            if ($value !== false && $value !== '') {
                $this->config[$name][$key] = in_array($key, ['port', 'database'], true) ? (int) $value : $value;
            }
        }
    }
}