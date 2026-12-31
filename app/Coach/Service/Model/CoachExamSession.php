<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachExamSession 模型：考试答题会话。
 *
 * 表名: x2_coach_exam_session
 *
 * @property int $cesid
 * @property int $cesattemptid
 * @property int $cesenrollid
 * @property int $cesstageid
 * @property int $cespaperid
 * @property string $cespassport
 * @property string $cessessionid
 * @property string $cesexam
 * @property string|null $cesquestions
 * @property string|null $cessetting
 * @property string|null $cesanswers
 * @property string|null $cessigns
 * @property int $cesstarttime
 * @property string $cesstatus
 * @property string $cestoken
 * @property string $cesip
 * @property string $cesclient
 * @property int $cescreatetime
 * @property int $cesupdatetime
 */
class CoachExamSession extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_exam_session';
    protected static $primaryKeys = ["cesid"];
}
