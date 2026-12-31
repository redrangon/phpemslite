<?php

namespace PHPEMS\Lib\Core\Request;

use PHPEMS\App\User\Service\Model\User;

interface RequestInterface
{
    public function getFile($key);
    public function getFiles();
    public function get($key);
    public function getUser();
    public function setUser(User $user);
    public function getRoute();

    /**
     * 请求期暂存区（Flow 之间传值，如 Exam/Course 流程把 session/basic 放进去）。
     */
    public function getStore(string $key): mixed;

    public function setStore(string $key, mixed $value = null): void;

    /**
     * 原始请求体（JSON 解析后的数组 / 原始字符串）。
     */
    public function getRaw(): array;

    public function getRawInput(): string;
}