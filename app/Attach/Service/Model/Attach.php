<?php

namespace PHPEMS\App\Attach\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 附件登记
 * 表名: attach
 *
 * @property int $attachid
 * @property string $attachkey
 * @property string $attachscope
 * @property string $attachpath
 * @property string $attachname
 * @property string $attachext
 * @property string $attachmime
 * @property int $attachsize
 * @property string $attachhash
 * @property string $attachowner
 * @property string $attachreftype
 * @property string $attachrefid
 * @property int $attachstatus
 * @property int $attachtime
 * @property int $attachupdatetime
 * @property int $attachdeletetime
 */
class Attach extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'attach';
    protected static $primaryKeys = ['attachid'];

    protected static $defaultValues = [
        'attachkey' => '',
        'attachscope' => 'public',
        'attachpath' => '',
        'attachname' => '',
        'attachext' => '',
        'attachmime' => '',
        'attachsize' => 0,
        'attachhash' => '',
        'attachowner' => '',
        'attachreftype' => '',
        'attachrefid' => '',
        'attachstatus' => 1,
        'attachtime' => 0,
        'attachupdatetime' => 0,
        'attachdeletetime' => 0,
    ];

    protected static $rules = [
        'attachkey' => 'required|string',
        'attachscope' => 'required|string',
        'attachpath' => 'required|string',
        'attachstatus' => 'integer',
    ];

    /**
     * 按对外 key 取未删除的附件；找不到返回空模型（attachid 为 0）。
     */
    public static function findByKey(string $key): static
    {
        if ($key === '') {
            return new static();
        }
        $row = static::getQuery()
            ->where('attachkey', $key)
            ->where('attachstatus', 1)
            ->first();
        return new static(is_array($row) ? $row : []);
    }
}