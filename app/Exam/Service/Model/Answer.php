<?php

namespace PHPEMS\App\Exam\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Answer 模型：练习答题明细（用户 + 考场 + 知识点 + 题目 唯一）。
 *
 * 表名: x2_exam_answer
 *
 * @property int $eanswerid
 * @property int $eansweruserid
 * @property int $eanswerbasicid
 * @property int $eanswerpointid
 * @property int $eanswerquestionid
 * @property int $eanswermaterialid
 * @property string $eanswerlasttext
 * @property int|null $eanswerlastcorrect
 * @property int|null $eanswerfirstcorrect
 * @property int $eanswertimes
 * @property int $eanswerrightcount
 * @property int $eanswerwrongcount
 * @property int $eanswerfirsttime
 * @property int $eanswerlasttime
 */
class Answer extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'exam_answer';
    protected static $primaryKeys = ["eanswerid"];
}