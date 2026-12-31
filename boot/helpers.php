<?php

use PHPEMS\Lib\DI\DI;

if (!function_exists('r')) {
    function r($route)
    {
        $route[0] = $route[0]??'core';
        $route[1] = $route[1]??'app';
        $route[2] = $route[2]??'index';
        return $route;
    }
}

if(!function_exists('DI'))
{
    function DI($class,$args = null)
    {
        return DI::get($class,$args);
    }
}

if (!function_exists('e')) {
    function e($str): string
    {
        return htmlspecialchars($str ?: '', ENT_QUOTES, 'UTF-8');
    }
}

if(!function_exists('error'))
{
    /**
     * 抛出统一业务异常。
     *
     * error('请填写名称');                                                  // 400
     * error('考场记录不存在', 404, 'exam.basic_not_found');                   // 位置参数写法
     * error(['error' => '请先登录', 'code' => 401]);                         // 数组写法（优先，忽略位置参数）
     * error(['error' => '数据解密失败', 'code' => 400, 'errcode' => 'crypto.invalid']);
     *
     * 可用码：400/401/403/404/405/409/422/429/500（详见 doc/错误码表.md）
     *
     * @throws \PHPEMS\Lib\Rules\ApiException
     */
    function error(string | array $msg, int $code = 400, string $errcode = '', mixed $data = null): never
    {
        $payload = is_array($msg) ? $msg : [
            'error' => $msg,
            'code' => $code,
            'errcode' => $errcode,
            'data' => $data,
        ];
        $message = trim((string)($payload['error'] ?? $payload['msg'] ?? ''));

        throw new \PHPEMS\Lib\Rules\ApiException(
            $message,
            (int)($payload['code'] ?? 400),
            (string)($payload['errcode'] ?? ''),
            $payload['data'] ?? null
        );
    }
}

if (!function_exists('vite')) {
    function vite(string $baseDir = ''): ?string {
        // 如果未传入 baseDir，默认认为当前文件在项目根目录或子目录
        if ($baseDir === '') {
            $baseDir = PEPATH; // 假设此函数在 helpers/ 等子目录中
        }
        $assetsDir = $baseDir . '/public/assets';
        // 检查目录是否存在
        if (!is_dir($assetsDir)) {
            return null;
        }
        // 扫描目录中的所有 .js 文件
        $files = glob($assetsDir . '/main*.js');
        if (empty($files)) {
            return null;
        }
        // 取第一个匹配的文件（通常只有一个）
        $filePath = $files[0];
        // 返回文件名（不含路径）
        return basename($filePath);
    }
}
