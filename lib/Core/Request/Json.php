<?php

namespace PHPEMS\Lib\Core\Request;

use Exception;
use PHPEMS\Lib\Utils\Crypto\WasmCrypto;

class Json extends BaseRequest implements RequestInterface
{
    private string $type = 'json';

    /** 本次请求的参数是否来自 wasm 密文（供排障/日志使用） */
    private string $cryptoState = 'plain';

    public function __construct()
    {
        $jsonString = file_get_contents('php://input');
        $jsonData = json_decode($jsonString, true);
        $unwrapped = (is_array($jsonData) ? self::unwrap($jsonData) : ['data' => $jsonData, 'state' => 'plain']);
        $jsonData = $unwrapped['data'];
        $this->cryptoState = $unwrapped['state'];
        $route = $_SERVER['PATH_INFO'] ?? $_SERVER['ORIG_PATH_INFO'] ?? null;
        if($route !== null)
        {
            $route = explode('/', trim($route, '/'));
            $route = array_map(function($item){
                if(preg_match('/^\w+$/', $item))return strtolower($item);
                return null;
            }, $route);
        }
        $this->request['route'] = r($route);
        $this->request['data'] = $jsonData??$_POST;
        $this->request['raw'] = $jsonString;
        // 排障用：plain / wasm / wasm-failed（Controller 里用 $this->request->getStore('crypto') 读）
        $this->request['store']['crypto'] = $this->cryptoState;
        $this->request['files'] = $this->parseFiles($_FILES);
    }

    /**
     * 双栈解析：body 形如 {data, keyId} 时按 wasm 密文解，其余一律当明文。
     *
     * 兼容期硬要求：解不开就原样返回，让明文老客户端、CLI、微信/支付回调、
     * 集成测试、php -S 直连调试全部照旧工作。
     *
     * @param array<string, mixed> $payload
     * @return array{data: mixed, state: string}
     */
    public static function unwrap(array $payload): array
    {
        if (!isset($payload['data'], $payload['keyId']) || !is_string($payload['data'])) {
            return ['data' => $payload, 'state' => 'plain'];
        }

        try {
            $plain = (new WasmCrypto())->decrypt($payload['data'], (int)$payload['keyId']);
            $decoded = json_decode($plain, true);
            if (is_array($decoded)) {
                return ['data' => $decoded, 'state' => 'wasm'];
            }

            return ['data' => $payload, 'state' => 'wasm-decode-failed'];
        } catch (\Throwable) {
            // 密钥缺失、keyId 越界、密文损坏都走这里：不改请求，按明文继续
            return ['data' => $payload, 'state' => 'wasm-failed'];
        }
    }
}