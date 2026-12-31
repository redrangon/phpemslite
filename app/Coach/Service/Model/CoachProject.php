<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachProject 模型：辅导项目。
 *
 * 表名: x2_coach_project
 *
 * @property int $cpid
 * @property string $cpname
 * @property int $cpsubjectid
 * @property string $cpcover
 * @property string|null $cpintro
 * @property string|null $cpgoal
 * @property string $cpaudience
 * @property int $cpdays
 * @property int $cpversion
 * @property int $cpstatus
 * @property int $cpcreatetime
 * @property int $cpupdatetime
 */
class CoachProject extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_project';
    protected static $primaryKeys = ["cpid"];
}
