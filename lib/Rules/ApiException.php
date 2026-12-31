<?php

namespace PHPEMS\Lib\Rules;

use Exception;
use Throwable;

/**
 * 统一业务异常。
 *
 * - 继承 Exception，既有 catch (Exception $e) / catch (Throwable $e) 不受影响；
 * - getCode() 返回 HTTP 语义码（400/401/403/404/409/422/429/500）；
 * - 额外携带机器可读 errcode 与可选 data，供前端定点处理。
 */
class ApiException extends Exception
{
    protected int $status = 400;
    protected string $errcode = '';
    protected mixed $data = null;

    public function __construct(
        string $message = '请求失败',
        int $status = 400,
        string $errcode = '',
        mixed $data = null,
        ?Throwable $previous = null
    ) {
        $this->status = ($status >= 100 && $status < 600) ? $status : 400;
        $this->errcode = $errcode;
        $this->data = $data;

        parent::__construct($message === '' ? '请求失败' : $message, $this->status, $previous);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getErrcode(): string
    {
        return $this->errcode;
    }

    public function getData(): mixed
    {
        return $this->data;
    }
}