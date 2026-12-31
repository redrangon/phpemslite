<?php

namespace PHPEMS\App\Attach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 私有附件访问日志
 * 表名: attach_log
 *
 * @property int $logid
 * @property int $logattachid
 * @property string $logkey
 * @property string $logpassport
 * @property string $logip
 * @property string $logaction
 * @property int $logtime
 */
class AttachLog extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'attach_log';
    protected static $primaryKeys = ['logid'];

    protected static $defaultValues = [
        'logattachid' => 0,
        'logkey' => '',
        'logpassport' => '',
        'logip' => '',
        'logaction' => 'open',
        'logtime' => 0,
    ];

    protected static $rules = [
        'logattachid' => 'integer',
        'logaction' => 'string',
    ];
}