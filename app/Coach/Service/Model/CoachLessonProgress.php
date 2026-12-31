<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachLessonProgress 模型：课时学习进度。
 *
 * 表名: x2_coach_lesson_progress
 *
 * @property int $clspid
 * @property int $clspenrollid
 * @property int $clspstageid
 * @property int $clspcourseid
 * @property int $clspstatus
 * @property int $clspprogress
 * @property int $clspfinishtime
 * @property int $clspcourselogid
 * @property int $clspcreatetime
 * @property int $clspupdatetime
 */
class CoachLessonProgress extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_lesson_progress';
    protected static $primaryKeys = ["clspid"];
}
