<?php

namespace PHPEMS\App\Discuss\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Post 模型：课后练习讨论留言。
 *
 * 表名: x2_discuss_post
 *
 * @property int $discussid
 * @property int $discussbasicid 考场 ID
 * @property int $discussquestionid 题目 ID
 * @property int $discusspointid 知识点 ID
 * @property int $discussuserid 作者 ID
 * @property int $discussparentid 父留言 ID，0 为一级留言
 * @property string|null $discusscontent 留言正文
 * @property int $discussstatus 0 待审核 1 已通过 2 已拒绝 3 已删除
 * @property int $discussaudituserid 审核人 ID
 * @property int $discussaudittime 审核时间
 * @property string $discussauditnote 审核备注 / 拒绝原因
 * @property string $discussip 留言 IP
 * @property string $discussua User-Agent
 * @property int $discusscreatetime
 * @property int $discussupdatetime
 * @property int $discussdeletetime 作者删除时间
 */
class Post extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'discuss_post';
    protected static $primaryKeys = ["discussid"];
}