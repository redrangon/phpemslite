<?php

namespace PHPEMS\App\Exam\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Questype 模型
 * 表名: x2_questype
 */
/**
 * QuestionType 模型的字段注解。
 *
 * 由 `php cli/model_doc.php` 按 information_schema 生成，改表结构后重跑即可。
 *
 * @property int $questid
 * @property string $questype
 * @property int $questsort
 * @property int $questchoice
 */
class QuestionType extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'exam_question_type';
    protected static $primaryKeys = ["questid"];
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
        return self::getQuery()->whereIn('questid', $ids)->get();
    }

}
