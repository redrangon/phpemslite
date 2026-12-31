<?php

namespace PHPEMS\App\Trade\Service;

use PHPEMS\App\Core\Service\Model\App;
use PHPEMS\Lib\Config\Pay\Pay;

/**
 * 支付设置：非敏感参数存 system_app，密钥/证书仍放在 secret/pay。
 *
 * 支付宝同时支持公钥模式和证书模式：
 * - 公钥模式：商户私钥 + 支付宝公钥；
 * - 证书模式：商户私钥 + 商户公钥证书 + 支付宝公钥证书 + 支付宝根证书。
 */
final class PaySettingService
{
    public const SIGN_PUBLIC_KEY = 'public_key';
    public const SIGN_CERT = 'cert';
    public const ENV_NORMAL = 'NORMAL';
    public const ENV_SANDBOX = 'SANDBOX';

    private static ?array $cached = null;

    public static function defaults(): array
    {
        $alipay = new Pay('default');
        $wechat = new Pay('wechat');
        $alipayRaw = $alipay->getRaw();
        $wechatRaw = $wechat->getRaw();
        $alipayAccount = is_array($alipayRaw['account'] ?? null) ? $alipayRaw['account'] : [];
        $wechatAccount = is_array($wechatRaw['account'] ?? null) ? $wechatRaw['account'] : [];

        $env = strtoupper(trim((string)($alipayAccount['mode'] ?? self::ENV_NORMAL)));
        if (!in_array($env, [self::ENV_NORMAL, self::ENV_SANDBOX], true)) {
            $env = self::ENV_NORMAL;
        }

        return [
            'alipay' => [
                'enable' => (bool)($alipayRaw['enable'] ?? false),
                'signMode' => self::SIGN_PUBLIC_KEY,
                'env' => $env,
                'appId' => trim((string)($alipayAccount['appId'] ?? '')),
            ],
            'wechat' => [
                'enable' => (bool)($wechatRaw['enable'] ?? false),
                'appId' => trim((string)($wechatAccount['appId'] ?? '')),
                'mchId' => trim((string)($wechatAccount['mchId'] ?? '')),
                'mchSerialNo' => trim((string)($wechatAccount['mchSerialNo'] ?? '')),
                'platformCertSerial' => trim((string)($wechatAccount['platformCertSerial'] ?? '')),
            ],
        ];
    }

    public static function getSettings(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $settings = self::defaults();
        try {
            $app = App::getAppByCode('trade');
            $raw = $app->getRaw();
            if (!empty($raw['appid'])) {
                $saved = json_decode((string)($raw['appsetting'] ?? ''), true);
                if (is_array($saved)) {
                    $settings = self::merge($settings, $saved);
                }
            }
        } catch (\Throwable) {
            // 数据库暂不可用时使用代码默认值，后台随后可见错误并重试。
        }

        return self::$cached = self::normalize($settings);
    }

    /**
     * 后台展示数据：只含非敏感字段。
     */
    public static function publicSettings(): array
    {
        return self::getSettings();
    }

    /**
     * 根据当前设置检查并返回状态。
     *
     * @return array{alipay:array<string,mixed>,wechat:array<string,mixed>}
     */
    public static function status(): array
    {
        return self::statusFor(self::getSettings());
    }

    /**
     * 用表单值做一次预检查，不写入数据库。
     */
    public static function check(array $input): array
    {
        $next = self::normalize(self::merge(self::getSettings(), $input));
        return self::statusFor($next);
    }

    /**
     * @return array{settings:array<string,mixed>,status:array{alipay:array<string,mixed>,wechat:array<string,mixed>}}
     */
    public static function save(array $input): array
    {
        $current = self::getSettings();
        $next = self::normalize(self::merge($current, $input));
        self::validate($next);
        self::persist($next);
        self::$cached = null;
        return [
            'settings' => self::publicSettings(),
            'status' => self::status(),
        ];
    }

    public static function isEnabled(string $payType): bool
    {
        $payType = strtolower($payType);
        $key = in_array($payType, ['wechat', 'wechatpay'], true) ? 'wechat' : ($payType === 'alipay' ? 'alipay' : null);
        if ($key === null) {
            return false;
        }

        try {
            $status = self::status();
            return (bool)($status[$key]['enabled'] ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 生成支付 SDK 所需的账户配置，只在服务端使用。
     *
     * @return array<string,mixed>
     */
    public static function accountFor(string $payType): array
    {
        $payType = strtolower($payType);
        $settings = self::getSettings();

        if ($payType === 'alipay') {
            $alipay = $settings['alipay'];
            $privatePath = self::alipayPath('merchantPrivateKey.pem');
            $publicPath = self::alipayPath('alipayPublicKey.pem');
            $merchantCertPath = self::alipayPath('appPublicCert.crt');
            $alipayCertPath = self::alipayPath('alipayPublicCert.crt');
            $rootCertPath = self::alipayPath('alipayRootCert.crt');
            $legacy = self::legacyAlipayAccount();
            $privateRaw = self::readKey($privatePath, (string)($legacy['merchantPrivateKey'] ?? ''));

            $account = [
                'enable' => $alipay['enable'],
                'appId' => $alipay['appId'],
                'mode' => $alipay['env'],
                'signMode' => $alipay['signMode'],
                'merchantPrivateKey' => $privateRaw,
                'merchantPrivateKeyPath' => $privatePath,
                'alipayPublicKey' => '',
                'alipayPublicKeyPath' => $publicPath,
            ];

            if ($alipay['signMode'] === self::SIGN_CERT) {
                $account['merchantCertPath'] = $merchantCertPath;
                $account['alipayCertPath'] = $alipayCertPath;
                $account['alipayRootCertPath'] = $rootCertPath;
            } else {
                $account['alipayPublicKey'] = self::readKey(
                    $publicPath,
                    (string)($legacy['alipayPublicKey'] ?? '')
                );
            }

            return $account;
        }

        if (in_array($payType, ['wechat', 'wechatpay'], true)) {
            $wechat = $settings['wechat'];
            $legacy = self::legacyWechatAccount();
            return [
                'enable' => $wechat['enable'],
                'appId' => $wechat['appId'],
                'mchId' => $wechat['mchId'],
                'mchSerialNo' => $wechat['mchSerialNo'],
                'platformCertSerial' => $wechat['platformCertSerial'],
                'apiV3Key' => self::readText(
                    self::wechatPath('apiV3Key.txt'),
                    (string)($legacy['apiV3Key'] ?? '')
                ),
                'mchPrivateKeyPath' => self::wechatPath('merchantPrivateKey.crt'),
                'platformCertPath' => self::wechatPath('wechatPublicCert.crt'),
            ];
        }

        throw new \InvalidArgumentException('不支持的支付方式');
    }

    /**
     * @param array<string,mixed> $settings
     * @return array<string,mixed>
     */
    public static function normalize(array $settings): array
    {
        $defaults = self::defaults();
        $alipay = is_array($settings['alipay'] ?? null) ? $settings['alipay'] : [];
        $wechat = is_array($settings['wechat'] ?? null) ? $settings['wechat'] : [];

        $alipay = array_replace($defaults['alipay'], $alipay);
        $wechat = array_replace($defaults['wechat'], $wechat);

        $alipay['enable'] = self::toBool($alipay['enable']);
        $signMode = strtolower(trim((string)$alipay['signMode']));
        $alipay['signMode'] = in_array($signMode, [self::SIGN_PUBLIC_KEY, self::SIGN_CERT], true)
            ? $signMode
            : self::SIGN_PUBLIC_KEY;
        $env = strtoupper(trim((string)$alipay['env']));
        $alipay['env'] = in_array($env, [self::ENV_NORMAL, self::ENV_SANDBOX], true)
            ? $env
            : self::ENV_NORMAL;
        $alipay['appId'] = mb_substr(trim((string)$alipay['appId']), 0, 64);

        $wechat['enable'] = self::toBool($wechat['enable']);
        foreach (['appId', 'mchId', 'mchSerialNo', 'platformCertSerial'] as $key) {
            $wechat[$key] = mb_substr(trim((string)$wechat[$key]), 0, 96);
        }
        $wechat['mchSerialNo'] = strtoupper($wechat['mchSerialNo']);
        $wechat['platformCertSerial'] = strtoupper($wechat['platformCertSerial']);

        return [
            'alipay' => $alipay,
            'wechat' => $wechat,
        ];
    }

    /**
     * @param array<string,mixed> $settings
     */
    public static function validate(array $settings): void
    {
        $status = self::statusFor($settings);
        foreach (['alipay', 'wechat'] as $provider) {
            if (!$settings[$provider]['enable']) {
                continue;
            }
            if (!($status[$provider]['ready'] ?? false)) {
                $reason = implode('；', $status[$provider]['issues'] ?? []);
                throw new \InvalidArgumentException(($provider === 'alipay' ? '支付宝' : '微信支付') . '配置不完整：' . ($reason ?: '请检查配置'));
            }
        }
    }

    /**
     * @param array<string,mixed> $base
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    private static function merge(array $base, array $input): array
    {
        $result = [
            'alipay' => is_array($base['alipay'] ?? null) ? $base['alipay'] : [],
            'wechat' => is_array($base['wechat'] ?? null) ? $base['wechat'] : [],
        ];

        $allowed = [
            'alipay' => ['enable', 'signMode', 'env', 'appId'],
            'wechat' => ['enable', 'appId', 'mchId', 'mchSerialNo', 'platformCertSerial'],
        ];
        foreach ($allowed as $provider => $keys) {
            $source = is_array($input[$provider] ?? null) ? $input[$provider] : [];
            foreach ($keys as $key) {
                if (array_key_exists($key, $source)) {
                    $result[$provider][$key] = $source[$key];
                }
            }
        }
        return $result;
    }

    /**
     * @param array<string,mixed> $settings
     */
    private static function persist(array $settings): void
    {
        $json = json_encode($settings, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new \RuntimeException('支付设置序列化失败');
        }

        $app = App::getAppByCode('trade');
        $raw = $app->getRaw();
        if (empty($raw['appid'])) {
            $data = App::fill([
                'appcode' => 'trade',
                'appname' => '交易',
                'appstatus' => 1,
                'appsetting' => $json,
            ]);
            App::getQuery()->insert($data);
            return;
        }

        App::getQuery()->where('appid', (int)$raw['appid'])->update(['appsetting' => $json]);
    }

    /**
     * @param array<string,mixed> $settings
     * @return array{alipay:array<string,mixed>,wechat:array<string,mixed>}
     */
    private static function statusFor(array $settings): array
    {
        $alipay = $settings['alipay'];
        $wechat = $settings['wechat'];
        $alipayMaterials = self::alipayMaterials($alipay['signMode']);
        $wechatMaterials = self::wechatMaterials();

        $alipayIssues = [];
        if ($alipay['appId'] === '') {
            $alipayIssues[] = '未填写 AppID';
        }
        foreach (self::requiredAlipayMaterials($alipay['signMode']) as $key) {
            $item = $alipayMaterials[$key];
            if (!$item['exists']) {
                $alipayIssues[] = $item['label'] . '文件不存在';
            } elseif (!$item['readable']) {
                $alipayIssues[] = $item['label'] . '文件不可读';
            } elseif (!$item['valid']) {
                $alipayIssues[] = $item['label'] . '格式无效';
            }
        }
        if ($alipay['signMode'] === self::SIGN_CERT && $alipayIssues === []
            && !self::merchantCertMatchesPrivateKey()) {
            $alipayIssues[] = '商户公钥证书与商户私钥不匹配';
        }

        $wechatIssues = [];
        foreach (['appId' => 'AppID', 'mchId' => '商户号', 'mchSerialNo' => '商户证书序列号', 'platformCertSerial' => '平台证书序列号'] as $key => $label) {
            if ($wechat[$key] === '') {
                $wechatIssues[] = '未填写 ' . $label;
            }
        }
        foreach (self::requiredWechatMaterials() as $key) {
            $item = $wechatMaterials[$key];
            if (!$item['exists']) {
                $wechatIssues[] = $item['label'] . '文件不存在';
            } elseif (!$item['readable']) {
                $wechatIssues[] = $item['label'] . '文件不可读';
            } elseif (!$item['valid']) {
                $wechatIssues[] = $item['label'] . '格式无效';
            }
        }

        return [
            'alipay' => self::providerStatus($alipay['enable'], $alipayIssues, $alipayMaterials, $alipay['signMode']),
            'wechat' => self::providerStatus($wechat['enable'], $wechatIssues, $wechatMaterials, ''),
        ];
    }

    /**
     * @param array<string,array<string,mixed>> $materials
     * @param array<int,string> $issues
     * @return array<string,mixed>
     */
    private static function providerStatus(bool $enable, array $issues, array $materials, string $signMode): array
    {
        $ready = $issues === [];
        $state = !$enable ? 'disabled' : ($ready ? 'enabled' : 'incomplete');
        return [
            'enable' => $enable,
            'ready' => $ready,
            'enabled' => $enable && $ready,
            'state' => $state,
            'label' => $state === 'enabled' ? '已启用' : ($state === 'disabled' ? '未启用' : '配置不完整'),
            'issues' => $issues,
            'materials' => $materials,
            'signMode' => $signMode,
        ];
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function alipayMaterials(string $signMode): array
    {
        $legacy = self::legacyAlipayAccount();
        $materials = [
            'merchantPrivateKey' => self::fileMaterial('商户私钥', self::alipayPath('merchantPrivateKey.pem'), 'private_key', (string)($legacy['merchantPrivateKey'] ?? '')),
            'alipayPublicKey' => self::fileMaterial('支付宝公钥', self::alipayPath('alipayPublicKey.pem'), 'public_key', (string)($legacy['alipayPublicKey'] ?? '')),
            'merchantCert' => self::fileMaterial('商户公钥证书', self::alipayPath('appPublicCert.crt'), 'cert', ''),
            'alipayCert' => self::fileMaterial('支付宝公钥证书', self::alipayPath('alipayPublicCert.crt'), 'cert', ''),
            'rootCert' => self::fileMaterial('支付宝根证书', self::alipayPath('alipayRootCert.crt'), 'cert', ''),
        ];
        $required = self::requiredAlipayMaterials($signMode);
        foreach ($materials as $key => &$item) {
            $item['used'] = in_array($key, $required, true);
        }
        return $materials;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private static function wechatMaterials(): array
    {
        $legacy = self::legacyWechatAccount();
        $materials = [
            'apiV3Key' => self::fileMaterial('APIv3 Key', self::wechatPath('apiV3Key.txt'), 'text', (string)($legacy['apiV3Key'] ?? ''), 32),
            'merchantPrivateKey' => self::fileMaterial('商户私钥', self::wechatPath('merchantPrivateKey.crt'), 'private_key', ''),
            'platformCert' => self::fileMaterial('平台证书', self::wechatPath('wechatPublicCert.crt'), 'cert', ''),
        ];
        foreach ($materials as &$item) {
            $item['used'] = true;
        }
        return $materials;
    }

    /**
     * @return array<int,string>
     */
    private static function requiredAlipayMaterials(string $signMode): array
    {
        return $signMode === self::SIGN_CERT
            ? ['merchantPrivateKey', 'merchantCert', 'alipayCert', 'rootCert']
            : ['merchantPrivateKey', 'alipayPublicKey'];
    }

    /**
     * @return array<int,string>
     */
    private static function requiredWechatMaterials(): array
    {
        return ['apiV3Key', 'merchantPrivateKey', 'platformCert'];
    }

    /**
     * @return array<string,mixed>
     */
    private static function fileMaterial(string $label, string $path, string $type, string $legacyValue, ?int $exactLength = null): array
    {
        $exists = is_file($path);
        $readable = $exists && is_readable($path);
        $contents = $readable ? (string)file_get_contents($path) : $legacyValue;
        $valid = self::validateMaterial($type, $contents, $exactLength);
        return [
            'label' => $label,
            'path' => $path,
            'exists' => $exists,
            'readable' => $readable,
            'valid' => $valid,
            'legacy' => !$exists && trim($legacyValue) !== '',
            'used' => false,
        ];
    }

    private static function validateMaterial(string $type, string $contents, ?int $exactLength = null): bool
    {
        $contents = trim($contents);
        if ($contents === '') {
            return false;
        }
        if ($type === 'text') {
            return $exactLength === null || mb_strlen($contents) === $exactLength;
        }
        if ($type === 'cert') {
            return self::certificateResource($contents) !== false;
        }
        $raw = self::stripPem($contents);
        if ($raw === '') {
            return false;
        }
        if ($type === 'public_key') {
            return @openssl_pkey_get_public(self::pem($raw, 'PUBLIC KEY')) !== false;
        }
        return self::privateKeyResource($raw) !== false;
    }

    private static function privateKeyResource(string $raw): \OpenSSLAsymmetricKey|false
    {
        foreach (['RSA PRIVATE KEY', 'PRIVATE KEY'] as $type) {
            $key = @openssl_pkey_get_private(self::pem($raw, $type));
            if ($key !== false) {
                return $key;
            }
        }
        return false;
    }

    private static function certificateResource(string $contents): \OpenSSLCertificate|false
    {
        $contents = trim($contents);
        if (!str_contains($contents, '-----BEGIN CERTIFICATE-----')) {
            $contents = self::pem(self::stripPem($contents), 'CERTIFICATE');
        }
        return @openssl_x509_read($contents);
    }

    private static function merchantCertMatchesPrivateKey(): bool
    {
        $certFile = self::alipayPath('appPublicCert.crt');
        $keyFile = self::alipayPath('merchantPrivateKey.pem');
        if (!is_file($certFile) || !is_file($keyFile)) {
            return false;
        }
        $cert = self::certificateResource((string)file_get_contents($certFile));
        $key = self::privateKeyResource(self::stripPem((string)file_get_contents($keyFile)));
        if ($cert === false || $key === false) {
            return false;
        }
        return (bool)@openssl_x509_check_private_key($cert, $key);
    }

    private static function pem(string $body, string $type): string
    {
        return "-----BEGIN {$type}-----\n"
            . chunk_split($body, 64, "\n")
            . "-----END {$type}-----\n";
    }

    private static function stripPem(string $value): string
    {
        $value = preg_replace('/-----BEGIN [^-]+-----|-----END [^-]+-----|\s+/', '', $value);
        return is_string($value) ? trim($value) : '';
    }

    private static function readKey(string $path, string $legacy): string
    {
        $value = self::readText($path, $legacy);
        return self::stripPem($value);
    }

    private static function readText(string $path, string $legacy = ''): string
    {
        if (is_file($path) && is_readable($path)) {
            $value = file_get_contents($path);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }
        return trim($legacy);
    }

    private static function legacyAlipayAccount(): array
    {
        $pay = new Pay('default');
        $raw = $pay->getRaw();
        return is_array($raw['account'] ?? null) ? $raw['account'] : [];
    }

    private static function legacyWechatAccount(): array
    {
        $pay = new Pay('wechat');
        $raw = $pay->getRaw();
        return is_array($raw['account'] ?? null) ? $raw['account'] : [];
    }

    private static function alipayPath(string $file): string
    {
        return PEPATH . '/secret/pay/alipay/' . $file;
    }

    private static function wechatPath(string $file): string
    {
        return PEPATH . '/secret/pay/wechat/' . $file;
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) return $value;
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'on', 'yes'], true);
    }
}
