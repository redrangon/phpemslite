<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachLessonPoint 模型：课时知识点映射。
 *
 * 表名: x2_coach_lesson_point
 *
 * @property int $clpid
 * @property int $clpcourseid
 * @property int $clppointid
 * @property int $clpweight
 * @property int $clprequired
 * @property int $clpversion
 * @property int $clpstatus
 * @property int $clpcreatetime
 * @property int $clpupdatetime
 */
class CoachLessonPoint extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_lesson_point';
    protected static $primaryKeys = ["clpid"];
}
