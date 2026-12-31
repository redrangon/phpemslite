<?php

namespace PHPEMS\Lib\Config\DataBase;

use PHPEMS\Lib\Config\Config;

class MySql extends Config
{
    public array $config = [
        'default' => [
            'type' => 'mysql',
            'name' => 'mysqlDefault',
            'host' => '127.0.0.1',
            'port' => '3306',
            'user' => 'root',
            'password' => 'Zdr5NSqnyjAPwNvL',
            'database' => 'phpemsvue',
            'charset' => 'utf8mb4',
            'tablePrefix' => 'x2_'
        ]
    ];

    /**
     * 允许用环境变量覆盖连接参数，供集成测试指向 phpemsvue_test。
     *
     * 未设置任何环境变量时行为与原来完全一致。
     * 映射：PE_DB_HOST / PE_DB_PORT / PE_DB_USER / PE_DB_PASSWORD / PE_DB_DATABASE / PE_DB_CHARSET
     */
    public function __construct($name = 'default')
    {
        parent::__construct($name);

        $map = [
            'PE_DB_HOST' => 'host',
            'PE_DB_PORT' => 'port',
            'PE_DB_USER' => 'user',
            'PE_DB_PASSWORD' => 'password',
            'PE_DB_DATABASE' => 'database',
            'PE_DB_CHARSET' => 'charset',
        ];

        foreach ($map as $env => $key) {
            $value = getenv($env);
            if ($value !== false && $value !== '') {
                $this->config[$name][$key] = $value;
            }
        }
    }
}