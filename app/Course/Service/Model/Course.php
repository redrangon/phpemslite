<?php

namespace PHPEMS\App\Course\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Course 模型的字段注解。
 *
 * 由 `php cli/model_doc.php` 按 information_schema 生成，改表结构后重跑即可。
 *
 * @property int $courseid
 * @property string|null $coursetitle
 * @property string|null $coursemodule
 * @property int|null $coursecsid
 * @property int|null $coursedirid
 * @property string|null $coursethumb
 * @property int|null $courseuserid
 * @property int|null $courseinputtime
 * @property int|null $coursemodifytime
 * @property int|null $coursesequence
 * @property string|null $coursedescribe
 * @property string $coursepath
 * @property int $coursepasstime
 */
class Course extends Model
{
    protected static $dbName = 'mysql.default'; // 连接名
    protected static $dbTable = 'course'; // 表名
    protected static $primaryKeys = ['courseid']; // 主键名

    /**
     * 默认值（不含主键字段）
     * 字符串类型默认值为空字符串 ""
     * 整数类型默认值为 0
     * 可空字段默认值为 null
     */
    protected static $defaultValues = [
        'coursetitle' => "",
        'coursemodule' => null,
        'coursecsid' => null,
        'coursedirid' => 0,
        'coursethumb' => "",
        'courseuserid' => 0,
        'courseinputtime' => TIME,
        'coursemodifytime' => 0,
        'coursesequence' => 0,
        'coursedescribe' => "",
        'coursepath' => "",
        'coursepasstime' => 0,
    ];

    /**
     * 字段校验规则（不含主键字段）
     * required: 必填（NOT NULL 且无默认值的字段）
     * integer: 整数类型
     * float: 浮点数类型
     * string: 字符串类型
     * date: 日期类型
     */
    protected static $rules = [
        'coursetitle' => 'required|string',
        'coursemodule' => 'required|string',
        'coursecsid' => 'integer',
        'coursedirid' => 'integer',
        'coursethumb' => 'string',
        'courseuserid' => 'integer',
        'courseinputtime' => 'integer',
        'coursemodifytime' => 'integer',
        'coursesequence' => 'integer',
        'coursedescribe' => 'string',
        'coursepath' => 'string',
        'coursepasstime' => 'integer',
    ];

    /**
     * 字段校验规则失败后的提示信息
     */
    protected static $ruleMessages = [
        'coursetitle' => '请填写标题',
    ];
}
