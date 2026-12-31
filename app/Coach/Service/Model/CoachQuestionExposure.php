<?php

namespace PHPEMS\App\Coach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * CoachQuestionExposure 模型：题目曝光记录。
 *
 * 表名: x2_coach_question_exposure
 *
 * @property int $cqeid
 * @property int $cqeenrollid
 * @property int $cqequestionid
 * @property int $cqelaststageid
 * @property int $cqelastattemptid
 * @property int $cqeseencount
 * @property int $cqelastseenat
 */
class CoachQuestionExposure extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'coach_question_exposure';
    protected static $primaryKeys = ["cqeid"];
}
