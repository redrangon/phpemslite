<?php

namespace PHPEMS\App\ScriptCourse\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 脚本课程主记录
 * 表名: scriptcourse_library
 *
 * @property int $sclid
 * @property string $scltitle
 * @property int $sclsubjectid
 * @property string $sclsummary
 * @property string $sclsourceformat
 * @property string $sclsource
 * @property string $sclast
 * @property string $sclschemaversion
 * @property int $sclversion
 * @property int $sclstatus
 * @property int $sclscenecount
 * @property int $sclstepcount
 * @property int $sclblockcount
 * @property int $sclcreatorid
 * @property int $sclupdaterid
 * @property int $sclcreatetime
 * @property int $sclupdatetime
 * @property int $sclpublishtime
 * @property int $scldeletetime
 */
class Library extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'scriptcourse_library';
    protected static $primaryKeys = ['sclid'];

    protected static $defaultValues = [
        'scltitle' => '',
        'sclsubjectid' => 0,
        'sclsummary' => '',
        'sclsourceformat' => 'json',
        'sclsource' => '',
        'sclast' => '',
        'sclschemaversion' => 'course/v1',
        'sclversion' => 0,
        'sclstatus' => 0,
        'sclscenecount' => 0,
        'sclstepcount' => 0,
        'sclblockcount' => 0,
        'sclcreatorid' => 0,
        'sclupdaterid' => 0,
        'sclcreatetime' => 0,
        'sclupdatetime' => 0,
        'sclpublishtime' => 0,
        'scldeletetime' => 0,
    ];

    protected static $rules = [
        'scltitle' => 'required|string',
        'sclsubjectid' => 'integer',
        'sclsummary' => 'string',
        'sclsourceformat' => 'required|string',
        'sclsource' => 'string',
        'sclast' => 'string',
        'sclschemaversion' => 'string',
        'sclversion' => 'integer',
        'sclstatus' => 'integer',
        'sclscenecount' => 'integer',
        'sclstepcount' => 'integer',
        'sclblockcount' => 'integer',
        'sclcreatorid' => 'integer',
        'sclupdaterid' => 'integer',
        'sclcreatetime' => 'integer',
        'sclupdatetime' => 'integer',
        'sclpublishtime' => 'integer',
        'scldeletetime' => 'integer',
    ];

    protected static $ruleMessages = [
        'scltitle' => '脚本标题不能为空',
        'sclsourceformat' => '脚本源格式不能为空',
    ];
}
