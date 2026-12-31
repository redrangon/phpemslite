<?php

namespace PHPEMS\App\ScriptCourse\Service;

use RuntimeException;

/**
 * 脚本课程解析/校验异常。
 *
 * errors 保留字段路径，便于后台直接定位到具体场景、步骤或内容块。
 */
final class ScriptCourseException extends RuntimeException
{
    /** @var array<int, array{path:string,message:string}> */
    private array $errors;

    /**
     * 指定错误码，用于前端按 code 做差异化处理（如语音未开启时降级到本机朗读）。
     * 为空时由控制器按 HTTP 状态映射默认错误码。
     */
    private ?string $errcode;

    /**
     * @param array<int, array{path:string,message:string}> $errors
     */
    public function __construct(string $message, array $errors = [], int $code = 400, ?string $errcode = null)
    {
        parent::__construct($message, $code);
        $this->errors = $errors;
        $this->errcode = $errcode;
    }

    /**
     * @return array<int, array{path:string,message:string}>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function errcode(): ?string
    {
        return $this->errcode;
    }
}
