<?php

namespace PHPEMS\App\Audit\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 审计链头模型。
 *

 */
class AuditChain extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'audit_chain';
    protected static $primaryKeys = ['chainid'];

    public $chainid;
    public $chainlastid;
    public $chainhash;
    public $chaincount;
    public $chainanchortime;
    public $chainanchorhash;
    public $chainanchorsig;

    public static function findHead(): ?self
    {
        return self::find(1);
    }
}
