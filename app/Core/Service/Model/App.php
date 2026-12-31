<?php

namespace PHPEMS\App\Core\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * App 模型
 * 表名: x2_app
 */
/**
 * App 模型的字段注解。
 *
 * 由 `php cli/model_doc.php` 按 information_schema 生成，改表结构后重跑即可。
 *
 * @property int $appid
 * @property string $appcode
 * @property string $appname
 * @property string $appthumb
 * @property int $appstatus
 * @property string $appsetting
 */
class App extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'system_app';
    protected static $primaryKeys = ["appid"];
    protected static $defaultValues = [
        "appcode" => null,
        "appname" => "",
        "appstatus" => 1,
        "appsetting" => 0
    ];

    // ========== 常用查询方法 ==========

    public static function getAppByCode(string $appCode): static
    {
        return new static(self::getQuery()->where('appcode', $appCode)->first()??[]);
    }

}
