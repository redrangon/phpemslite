<?php

namespace PHPEMS\App\ScriptCourse\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * 云 TTS 用量与缓存记录。
 *
 * 只记录“实际合成”的字符数；命中缓存时 stlchars=0、stlcached=1。
 *
 * @property int $stlid
 * @property string $stlpassport
 * @property string $stlcontext
 * @property int $stlscriptid
 * @property string $stlstepid
 * @property string $stlprovider
 * @property string $stlmodel
 * @property string $stlvoice
 * @property int $stlchars
 * @property int $stlcached
 * @property int $stlcreatedat
 */
class TtsLog extends Model
{
    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'scriptcourse_tts';
    protected static $primaryKeys = ['stlid'];

    protected static $defaultValues = [
        'stlpassport' => '',
        'stlcontext' => '',
        'stlscriptid' => 0,
        'stlstepid' => '',
        'stlprovider' => 'aliyun',
        'stlmodel' => '',
        'stlvoice' => '',
        'stlchars' => 0,
        'stlcached' => 0,
        'stlcreatedat' => 0,
    ];

    protected static $rules = [
        'stlpassport' => 'string',
        'stlcontext' => 'string',
        'stlscriptid' => 'integer',
        'stlstepid' => 'string',
        'stlprovider' => 'string',
        'stlmodel' => 'string',
        'stlvoice' => 'string',
        'stlchars' => 'integer',
        'stlcached' => 'integer',
        'stlcreatedat' => 'integer',
    ];
}
