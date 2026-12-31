<?php

namespace PHPEMS\App\ScriptCourse\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 脚本课程发布快照
 * 表名: scriptcourse_version
 *
 * @property int $scvid
 * @property int $scvscriptid
 * @property int $scvversion
 * @property string $scvsourceformat
 * @property string $scvsource
 * @property string $scvast
 * @property string $scvmanifest
 * @property string $scvchecksum
 * @property int $scvoperatorid
 * @property int $scvcreatetime
 */
class Version extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'scriptcourse_version';
    protected static $primaryKeys = ['scvid'];

    protected static $defaultValues = [
        'scvscriptid' => 0,
        'scvversion' => 0,
        'scvsourceformat' => 'json',
        'scvsource' => '',
        'scvast' => '',
        'scvmanifest' => '',
        'scvchecksum' => '',
        'scvoperatorid' => 0,
        'scvcreatetime' => 0,
    ];

    protected static $rules = [
        'scvscriptid' => 'required|integer',
        'scvversion' => 'required|integer',
        'scvsourceformat' => 'required|string',
        'scvsource' => 'string',
        'scvast' => 'string',
        'scvmanifest' => 'string',
        'scvchecksum' => 'string',
        'scvoperatorid' => 'integer',
        'scvcreatetime' => 'integer',
    ];
}
