<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachExamHistoryDetail 模型：考试成绩明细。
 *
 * 表名: x2_coach_exam_history_detail
 *
 * @property int $cehdid
 * @property int $cehdehid
 * @property string|null $cehdscores
 * @property string|null $cehdsetting
 * @property string|null $cehdquestion
 * @property string|null $cehdanswer
 * @property string|null $cehdtimes
 * @property int $cehdcreatetime
 * @property int $cehdupdatetime
 */
class CoachExamHistoryDetail extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_exam_history_detail';
    protected static $primaryKeys = ["cehdid"];
}
