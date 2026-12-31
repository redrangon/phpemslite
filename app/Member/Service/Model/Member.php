<?php

namespace PHPEMS\App\Member\Service\Model;

use PHPEMS\App\Attach\Service\AttachService;
use PHPEMS\Lib\Rules\Model;

/**
 * Member 模型的字段注解。
 *
 * 由 `php cli/model_doc.php` 按 information_schema 生成，改表结构后重跑即可。
 *
 * @property int $mid
 * @property string|null $mname
 * @property string|null $mphoto
 * @property string|null $mphotokey
 * @property string|null $mphone
 * @property string|null $maddress
 * @property string|null $mpassport
 * @property string|null $mpassportimg
 * @property string|null $mpassportimgkey
 * @property string|null $msex
 * @property string|null $mbirthday
 * @property string|null $mpolitic
 * @property string|null $medu
 * @property string|null $munit
 * @property string|null $mcompany
 * @property string|null $mjobtime
 * @property string|null $mjob
 * @property string|null $mjobtitle
 * @property string|null $mteam
 * @property string|null $mtext
 * @property string|null $mresume
 * @property int|null $mtime
 */
class Member extends Model
{
    protected static $dbName = 'mysql.default'; // 连接名
    protected static $dbTable = 'member'; // 表名
    protected static $primaryKeys = ['mid']; // 主键名

    /**
     * 默认值（不含主键字段）
     * 字符串类型默认值为空字符串 ""
     * 整数类型默认值为 0
     * 可空字段默认值为 null
     */
    protected static $defaultValues = [
        'mname' => "",
        'mphoto' => "",
        'mphotokey' => "",
        'mpassport' => null,
        'mphone' => '',
        'maddress' => '',
        'mpassportimg' => "",
        'mpassportimgkey' => "",
        'msex' => "",
        'mbirthday' => "",
        'mpolitic' => "",
        'medu' => "",
        'munit' => "",
        'mcompany' => "",
        'mjobtime' => "",
        'mjob' => "",
        'mjobtitle' => "",
        'mteam' => "",
        'mtext' => "",
        'mresume' => "",
        'mtime' => 0,
    ];

    /**
     * 字段校验规则（不含主键字段）
     * required: 必填（NOT NULL 且无默认值的字段）
     * integer: 整数类型
     * float: 浮点数类型
     * string: 字符串类型
     * date: 日期类型
     */
    protected static $rules = [
        'mname' => 'string',
        'mphoto' => 'string',
        'mphotokey' => 'string',
        'mpassport' => 'required|string',
        'mphone' => 'string',
        'maddress' => 'string',
        'mpassportimg' => 'string',
        'mpassportimgkey' => 'string',
        'msex' => 'string',
        'mbirthday' => 'string',
        'mpolitic' => 'string',
        'medu' => 'string',
        'munit' => 'string',
        'mcompany' => 'string',
        'mjobtime' => 'string',
        'mjob' => 'string',
        'mjobtitle' => 'string',
        'mteam' => 'string',
        'mtext' => 'string',
        'mresume' => 'string',
        'mtime' => 'integer',
    ];

    /**
     * 字段校验规则失败后的提示信息
     */
    protected static $ruleMessages = [
        'mpassport' => '缺少身份证号'
    ];

    public static function findByPassport(string $passport): Member
    {
        $query = static::getQuery();
        $result = $query->where('mpassport',$passport)->first();
        return new static($result??[]);
    }

    /**
     * 证件照的物理路径：优先私有附件 key，回退历史存的路径
     */
    public function photoPath(): string
    {
        $key = (string)($this->mphotokey ?? '');
        if($key !== '')
        {
            $path = AttachService::localPathByKey($key);
            if($path !== null)return $path;
        }
        return (string)($this->mphoto ?? '');
    }

    /**
     * 身份证照片的物理路径：优先私有附件 key，回退历史存的路径
     */
    public function passportImagePath(): string
    {
        $key = (string)($this->mpassportimgkey ?? '');
        if($key !== '')
        {
            $path = AttachService::localPathByKey($key);
            if($path !== null)return $path;
        }
        return (string)($this->mpassportimg ?? '');
    }
}
