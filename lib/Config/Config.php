<?php

namespace PHPEMS\Lib\Config;

/**
 * 配置基类。
 *
 * `getConfig()` 里用了 `new static()`，因此要求所有子类构造函数与基类兼容
 * （不得在子类里加必填参数或改变签名），由 PHPStan 注解固化这条约定。
 *
 * @phpstan-consistent-constructor
 */
abstract class Config
{
    protected array $config = array();
    protected string $name = 'default';
    protected static self|null $instance = null;

    public function __construct($name = 'default')
    {
        $this->name = $name;
    }

    public function __get($key)
    {
        return $this->config[$this->name][$key]??null;
    }

    public function getRaw():array
    {
        return $this->config[$this->name];
    }

    static public function getConfig($key)
    {
        if(self::$instance == null)
        {
            self::$instance = new static();
        }
        return self::$instance->$key;
    }
}