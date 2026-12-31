<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachStageExam 模型：阶段考试配置。
 *
 * 表名: x2_coach_stage_exam
 *
 * @property int $cseid
 * @property int $csestageid
 * @property int $csesubjectid
 * @property int $csepapermode
 * @property int $csepaperid
 * @property string|null $csepointset
 * @property int $csepointversion
 * @property string|null $cseblueprint
 * @property int $cserequiredpass
 * @property int $csemaxattempts
 * @property int $csecooldown
 * @property float $csepassmark
 * @property int $cseduration
 * @property int $csestatus
 * @property int $csecreatetime
 * @property int $cseupdatetime
 */
class CoachStageExam extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_stage_exam';
    protected static $primaryKeys = ["cseid"];
}
