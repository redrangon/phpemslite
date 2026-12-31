<?php

namespace PHPEMS\App\Exam\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Review 模型：强化训练复习排期。
 *
 * 表名: x2_exam_review
 *
 * @property int $reviewid
 * @property int $reviewuserid
 * @property int $reviewbasicid
 * @property int $reviewpointid
 * @property int $reviewquestionid
 * @property int $reviewstage 连续答对阶段，0 表示刚答错重置
 * @property int $reviewnexttime 下次复习时间
 * @property int $reviewstreak 连续答对次数
 * @property int $reviewwrongcount 累计答错次数
 * @property int $reviewlastresult 最近一次结果：1 对 0 错
 * @property int $reviewfirsttime
 * @property int $reviewlasttime
 * @property int $reviewcreatetime
 * @property int $reviewupdatetime
 */
class Review extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'exam_review';
    protected static $primaryKeys = ["reviewid"];
}