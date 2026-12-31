<?php

namespace PHPEMS\App\Discuss\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * Audit 模型：讨论留言审核流水。
 *
 * 表名: x2_discuss_audit
 *
 * @property int $auditid
 * @property int $auditpostid 留言 ID
 * @property int $auditadminid 审核人 ID
 * @property int $auditaction 1 通过 2 拒绝 3 删除 4 撤销审核
 * @property string $auditnote 审核备注
 * @property int $audittime 审核时间
 */
class Audit extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'discuss_audit';
    protected static $primaryKeys = ["auditid"];
}