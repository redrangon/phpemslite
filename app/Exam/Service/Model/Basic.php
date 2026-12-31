<?php

namespace PHPEMS\App\Exam\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Basic 模型
 * 表名: x2_basic
 */
/**
 * Basic 模型的字段注解。
 *
 * 由 `php cli/model_doc.php` 按 information_schema 生成，改表结构后重跑即可。
 *
 * @property int $basicid
 * @property string $basic
 * @property int|null $basiccatid
 * @property int $basicsubjectid
 * @property int|null $basicnumber
 * @property int|null $basicfacetime
 * @property string $basicpoint
 * @property string $basicexam
 * @property string $basicthumb
 * @property string $basicdescribe
 * @property string|null $basictext
 */
class Basic extends Model
{
    // 非表字段：intime 由 Lib\Core\Flow\Exam 在请求期挂载（1=在考试时间段，0=不在），不落库，不要写进 $defaultValues
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'exam_basic';
    protected static $primaryKeys = ["basicid"];

    protected static $defaultValues = [
        'basic' => null,
        'basiccatid' => null,
        'basicsubjectid' => null,
        'basicnumber' => 0,
        'basicpoint' => "",
        'basicexam' => "",
        'basicthumb' => "",
        'basicdescribe' => "",
        'basictext' => ''
    ];

    protected static $rules = [
        'basic' => 'required|string',
        'basiccatid' => 'required|integer',
        'basicsubjectid' => 'required|integer',
        'basicnumber' => 'integer',
        'basicpoint' => 'string',
        'basicexam' => 'string',
        'basicthumb' => 'string',
        'basicdescribe' => 'string',
        'basictext' => 'string'
    ];

    /**
     * 字段校验规则失败后的提示信息
     */
    protected static $ruleMessages = [
        'basic' => '请填写考场名',
        'basicsubjectid' => '请填写科目名',
    ];

    /**
     * 取考场配置数组。
     *
     * `basicexam` 在库里是 JSON 串，`lib/Core/Flow/Exam.php` 会在请求进入控制器前
     * 把它就地解码成数组并在 store 里传递。这里再兜一层，保证未经流程直接使用
     * 模型时也不会把字符串当数组下标切（PHP 8 对 string 用非数字下标会告警）。
     *
     * @return array<string,mixed>
     */
    public function examConfig(): array
    {
        $raw = $this->properties['basicexam'] ?? [];
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    // ========== 常用查询方法 ==========
    /**
     * 获取所有记录
     * @return array
     */
    public static function getAll(): array
    {
        return self::getQuery()->get();
    }

    /**
     * 根据主键列表查找
     * @param array $ids
     * @return array
     */
    public static function findByIds(array $ids): array
    {
        return self::getQuery()->whereIn('basicid', $ids)->get();
    }

}
