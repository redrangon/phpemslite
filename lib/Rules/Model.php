<?php

namespace PHPEMS\Lib\Rules;

use Exception;
use PHPEMS\Lib\DataBase\DB;
use PHPEMS\Lib\DataBase\QueryBuilder;
use PHPEMS\Lib\Plugin\Hook\Hook;
use PHPEMS\Lib\Utils\Validator;

/**
 * 模型基类：属性袋 + 查询转发 + 校验 + 持久化。
 *
 * `fillWithInit()` 与 `find()` 都用 `new static(...)` 返回子类实例，
 * 因此子类不得改动构造函数签名（统一 `__construct(array $properties = [])`）。
 *
 * @phpstan-consistent-constructor
 */
abstract class Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = '';
    protected static $primaryKeys = [];

    protected $properties = [];

    protected ?string $instanceDbName = null;

    protected static $defaultValues = [];

    protected static $rules = [];

    protected static $ruleMessages = [];
    protected $exists = false;

    public static function fill(array $attributes): array
    {
        if(empty(static::$defaultValues))return $attributes;
        foreach(static::$defaultValues as $key => $value)
        {
            if (!array_key_exists($key, $attributes)) {
                $attributes[$key] = $value;
            }
        }
        return $attributes;
    }

    public static function fillWithInit(array $attributes): static
    {
        return new static(static::fill($attributes));
    }

    /**
     * @throws ApiException
     */
    public static function validate(array $data): bool
    {
        $validator = new Validator( $data, static::$rules, static::$ruleMessages);
        if($validator->fails())
        {
            throw new ApiException($validator->firstError(), 422, 'model.validation_failed');
        }
        else return true;
    }

    public function __construct(array $properties = [])
    {
        $this->properties = $properties;
        if($properties[$this->getKeyName()]??false)$this->exists = true;
    }

    public function withDataBase(?string $dbName = null): static
    {
        $this->instanceDbName = $dbName??static::$dbName;
        return $this;
    }

    public function getInstanceQuery(): QueryBuilder
    {
        return static::getQuery($this->instanceDbName??static::$dbName);
    }

    public function __get($key)
    {
        $key = strtolower($key);
        return $this->properties[$key]??null;
    }

    public function __set($key, $value)
    {
        $key = strtolower($key);
        $this->properties[$key] = $value;
    }

    public function getRaw()
    {
        return $this->properties;
    }

    public function getKeyName(): string
    {
        return static::$primaryKeys[0] ?? 'id';
    }

    public function toValidate(): bool
    {
        return self::validate($this->properties);
    }

    // ===== 持久化 =====
    public function save(): bool
    {
        $isUpdate = $this->exists;
        $data = Hook::applyFilters('model.save.before', $this->properties, $this, $isUpdate);
        if (is_array($data)) {
            $this->properties = $data;
        }
        $query = $this->getInstanceQuery();
        $pk = $this->getKeyName();
        if ($this->exists) {
            // 更新：使用主键
            if (!isset($this->properties[$pk])) {
                Hook::doAction('model.save.after', $this, false, $isUpdate);
                return false;
            }
            // 只保留主键时无法生成合法 SET 子句，视为无需写入
            $fields = array_diff(array_keys($this->properties), [$pk]);
            if (empty($fields)) {
                $result = true;
            } else {
                // 以主键定位更新。这里不能用 rowCount 判定成败：
                // 新旧值完全一致时 MySQL 返回影响行数 0，属于正常情况。
                // 真正的写失败会由 DB(ERRMODE_EXCEPTION) 抛异常，不会走到这里。
                $query->where($pk, $this->properties[$pk]);
                $query->update($this->properties);
                $result = true;
            }
        } else {
            // 插入
            $id = $query->insert($this->properties);
            if ($id) {
                $this->properties[$pk] = $id;
            }
            $this->exists = true;
            $result = true;
        }
        Hook::doAction('model.save.after', $this, (bool)$result, $isUpdate);
        return (bool)$result;
    }

    public function delete(): bool
    {
        if (!$this->exists) return false;
        Hook::doAction('model.delete.before', $this);
        $pk = $this->getKeyName();
        $result = (bool)$this->getInstanceQuery()->where($pk, $this->properties[$pk])->delete();
        Hook::doAction('model.delete.after', $this, $result);
        return $result;
    }

    public static function getPrimaryKey()
    {
        return static::$primaryKeys[0];
    }

    public static function getTableName(): string
    {
        return static::$dbTable;
    }

    public function __call($method, $params)
    {
        $query = $this->getInstanceQuery();
        if(method_exists($query, $method))
        return $query->$method(...$params);
        else return null;
    }

    public static function find(mixed $id, ?string $dbName = null): static
    {
        $query = static::getQuery($dbName);
        $result = $query->where(static::getPrimaryKey(), $id)->first();
        $model = (new static($result ?? []))->withDataBase($dbName);
        Hook::doAction('model.found', $model, $id, $dbName);
        return $model;
    }


    public static function getQuery(?string $dbName = null): QueryBuilder
    {
        return new QueryBuilder(DI($dbName??static::$dbName), static::$dbTable);
    }

    public static function getDB(?string $dbName = null):DB
    {
        return DI($dbName??static::$dbName);
    }
}