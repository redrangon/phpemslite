<?php

namespace PHPEMS\App\Exam\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * ReviewLog 模型：强化训练复习记录。
 *
 * 表名: x2_exam_review_log
 *
 * @property int $reviewlogid
 * @property int $reviewloguserid
 * @property int $reviewlogbasicid
 * @property int $reviewlogpointid
 * @property int $reviewlogquestionid
 * @property int $reviewlogresult 1 对 0 错
 * @property int $reviewlogstagebefore
 * @property int $reviewlogstageafter
 * @property int $reviewlognexttime
 * @property int $reviewlogtime
 */
class ReviewLog extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'exam_review_log';
    protected static $primaryKeys = ["reviewlogid"];
}