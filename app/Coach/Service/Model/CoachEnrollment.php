<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachEnrollment 模型：报名。
 *
 * 表名: x2_coach_enrollment
 *
 * @property int $ceid
 * @property int $ceprojectid
 * @property string $cepassport
 * @property int $ceuserid
 * @property int $ceprojectversion
 * @property int $cestarttime
 * @property int $ceendtime
 * @property int $cestatus
 * @property int $cecreatetime
 * @property int $ceupdatetime
 */
class CoachEnrollment extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_enrollment';
    protected static $primaryKeys = ["ceid"];
}
