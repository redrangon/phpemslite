<?php

namespace PHPEMS\App\ScriptCourse\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 脚本课件学员步骤进度。
 *
 * 只保存“看到哪一步”和“是否到达末步”，课程/辅导的课时完成标识仍由各自模块维护。
 *
 * @property int $scpid
 * @property string $scppassport
 * @property string $scpcontext
 * @property int $scpcourseid
 * @property int $scpstageid
 * @property int $scpscriptid
 * @property int $scpversion
 * @property string $scpstepid
 * @property int $scpstepindex
 * @property int $scpmaxstepindex
 * @property int $scpstepcount
 * @property int $scppercent
 * @property int $scpstatus
 * @property int $scpcreatedat
 * @property int $scpupdatedat
 */
class Progress extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'scriptcourse_progress';
    protected static $primaryKeys = ['scpid'];

    protected static $defaultValues = [
        'scppassport' => '',
        'scpcontext' => 'course',
        'scpcourseid' => 0,
        'scpstageid' => 0,
        'scpscriptid' => 0,
        'scpversion' => 0,
        'scpstepid' => '',
        'scpstepindex' => 0,
        'scpmaxstepindex' => 0,
        'scpstepcount' => 0,
        'scppercent' => 0,
        'scpstatus' => 0,
        'scpcreatedat' => 0,
        'scpupdatedat' => 0,
    ];

    protected static $rules = [
        'scppassport' => 'required|string',
        'scpcontext' => 'required|string',
        'scpcourseid' => 'integer',
        'scpstageid' => 'integer',
        'scpscriptid' => 'integer',
        'scpversion' => 'integer',
        'scpstepid' => 'string',
        'scpstepindex' => 'integer',
        'scpmaxstepindex' => 'integer',
        'scpstepcount' => 'integer',
        'scppercent' => 'integer',
        'scpstatus' => 'integer',
        'scpcreatedat' => 'integer',
        'scpupdatedat' => 'integer',
    ];

    protected static $ruleMessages = [];

    public static function findByScope(
        string $passport,
        string $context,
        int $courseId,
        int $stageId,
        int $scriptId
    ): static {
        if ($passport === '' || $scriptId <= 0) {
            return new static([]);
        }
        $row = static::getQuery()
            ->where('scppassport', $passport)
            ->where('scpcontext', $context)
            ->where('scpcourseid', $courseId)
            ->where('scpstageid', $stageId)
            ->where('scpscriptid', $scriptId)
            ->first();
        return new static($row ?? []);
    }
}
