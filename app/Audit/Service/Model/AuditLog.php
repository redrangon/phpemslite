<?php

namespace PHPEMS\App\Audit\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 安全审计日志模型。
 *
 * 审计写入使用 QueryBuilder 直接插入，不调用 save()，避免再次触发
 * model.save.after 形成递归。
 *

 */
class AuditLog extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'audit_log';
    protected static $primaryKeys = ['logid'];

    public $logid;
    public $logtraceid;
    public $loguserid;
    public $logusername;
    public $logrole;
    public $logip;
    public $logua;
    public $logmodule;
    public $logaction;
    public $logtargettype;
    public $logtargetid;
    public $logresult;
    public $logrisk;
    public $logdetail;
    public $logprevhash;
    public $loghash;
    public $loghashalgo;
    public $logtime;

    public static function findById($id): ?self
    {
        return self::find($id);
    }
}
