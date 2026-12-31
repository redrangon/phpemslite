<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachStageLesson 模型：阶段课时编排。
 *
 * 表名: x2_coach_stage_lesson
 *
 * @property int $cslid
 * @property int $cslstageid
 * @property int $cslcourseid
 * @property int $cslsourcesubjectid
 * @property int $cslsequence
 * @property int $cslrequired
 * @property string $csltitle
 * @property string $cslmodule
 * @property int $csltime
 * @property int $cslstatus
 * @property int $cslcreatetime
 * @property int $cslupdatetime
 */
class CoachStageLesson extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_stage_lesson';
    protected static $primaryKeys = ["cslid"];
}
