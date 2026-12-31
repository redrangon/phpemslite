<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachExamHistory 模型：考试成绩。
 *
 * 表名: x2_coach_exam_history
 *
 * @property int $cehid
 * @property int $cehattemptid
 * @property int $cehenrollid
 * @property int $cehstageid
 * @property int $cehpaperid
 * @property string $cehpassport
 * @property string $cehexam
 * @property float $cehscore
 * @property int $cehispass
 * @property int $cehstatus
 * @property int $cehneedresit
 * @property string $cehteacher
 * @property int $cehdecidetime
 * @property int $cehstarttime
 * @property int $cehendtime
 * @property int $cehtime
 * @property string|null $cehstats
 * @property string $cehstartip
 * @property string $cehendip
 * @property string $cehstartclient
 * @property string $cehendclient
 * @property int $cehcreatetime
 * @property int $cehupdatetime
 */
class CoachExamHistory extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_exam_history';
    protected static $primaryKeys = ["cehid"];
}
