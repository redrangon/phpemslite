<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachExamAttempt 模型：考试尝试。
 *
 * 表名: x2_coach_exam_attempt
 *
 * @property int $ceaid
 * @property int $ceaenrollid
 * @property int $ceastageid
 * @property int $ceapapermode
 * @property int $ceapaperid
 * @property string $ceasessionid
 * @property int $ceaehid
 * @property float $ceascore
 * @property int $ceaispass
 * @property int $ceapassseq
 * @property int $ceastartedat
 * @property int $ceafinishedat
 * @property string $ceastatus
 * @property int $ceacreatetime
 * @property int $ceaupdatetime
 */
class CoachExamAttempt extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_exam_attempt';
    protected static $primaryKeys = ["ceaid"];
}
