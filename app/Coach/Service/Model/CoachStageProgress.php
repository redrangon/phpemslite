<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachStageProgress 模型：阶段学习进度。
 *
 * 表名: x2_coach_stage_progress
 *
 * @property int $cspid
 * @property int $cspenrollid
 * @property int $cspstageid
 * @property int $csplessoncompleted
 * @property int $csplessontotal
 * @property int $csppasscount
 * @property int $cspattemptcount
 * @property string $cspstatus
 * @property int $cspstartedat
 * @property int $cspdeadline
 * @property int $csppassedat
 * @property int $cspupdatetime
 */
class CoachStageProgress extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_stage_progress';
    protected static $primaryKeys = ["cspid"];
}
