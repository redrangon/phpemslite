<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachProjectTeacher 模型：项目教师授权。
 *
 * 表名: x2_coach_project_teacher
 *
 * @property int $cptid
 * @property int $cptprojectid
 * @property int $cptuserid
 * @property int $cptoperatorid
 * @property int $cptcreatetime
 */
class CoachProjectTeacher extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_project_teacher';
    protected static $primaryKeys = ["cptid"];
}
