<?php

namespace PHPEMS\App\Core\Controller\App;

use PHPEMS\Lib\Config\Site\License;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * WASM 传输加密的门面接口。
 *
 * 只做一件事：按当前域名现算 wasm 授权码（HMAC-SHA256(lower(domain), secret)），
 * 避免把授权码硬编码进前端构建产物——客户换域名、加 www、用 IP 访问都不用重新打包。
 *
 * 注意：这不是"授权判定"，wasm 授权失败只让前端降级为明文；真正的判定在 BuildMeta。
 */
class Crypto extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'license' => 'License',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return $this->License();
    }

    public function License(): array
    {
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        $domain = strtolower(trim((string)strtok($host, ':')));

        // 开源版没有授权配置类：直接回 enabled=false，不影响任何业务
        if (!class_exists(License::class)) {
            return ['enabled' => false, 'domain' => $domain, 'license' => ''];
        }

        $config = (new License())->getRaw();
        $secret = (string)($config['wasmSecret'] ?? '');

        if (empty($config['wasmEnabled']) || $secret === '' || $domain === '') {
            return [
                'enabled' => false,
                'domain' => $domain,
                'license' => '',
            ];
        }

        return [
            'enabled' => true,
            'domain' => $domain,
            'license' => hash_hmac('sha256', $domain, $secret),
        ];
    }
}
