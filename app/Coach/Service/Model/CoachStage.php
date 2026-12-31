<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachStage 模型：辅导阶段。
 *
 * 表名: x2_coach_stage
 *
 * @property int $csid
 * @property int $csprojectid
 * @property string $csname
 * @property string|null $csgoal
 * @property int $cssequence
 * @property int $csdays
 * @property int $csallowoverdue
 * @property int $csstatus
 * @property int $cscreatetime
 * @property int $csupdatetime
 */
class CoachStage extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_stage';
    protected static $primaryKeys = ["csid"];
}
