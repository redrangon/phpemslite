<?php

namespace PHPEMS\Lib\Private;

use PHPEMS\Lib\Config\Site\License as LicenseConfig;
use PHPEMS\Lib\Config\Site\Site as SiteConfig;

/**
 * 构建元信息读取器（授权描述）。
 *
 * 契约（冻结）：对外只暴露 status(): array，返回结构见下；后续只允许"加字段"，
 * 不得改键名或语义，api 常量随结构升级。商业版可把本文件整体加密替换，
 * 只要保持同名类、同签名、同返回结构，业务侧零改动。
 *
 * @phpstan-type BuildStatus array{
 *     api: int,
 *     edition: string,
 *     valid: bool,
 *     reason: string,
 *     customer: string,
 *     domains: array<int, string>,
 *     domain: string,
 *     domainMatch: bool,
 *     issuedAt: string,
 *     expiresAt: string,
 *     daysLeft: int,
 *     features: array<int, string>,
 *     fingerprint: string,
 *     coreHash: string,
 *     checkedAt: int
 * }
 */
final class BuildMeta
{
    public const API = 1;

    /** 描述文件（JSON 明文数据） */
    private string $licenseFile;

    /** 描述文件签名（base64 文本） */
    private string $signatureFile;

    /** 验签公钥（PEM，可公开） */
    private string $publicKeyFile;

    /** 运行状态（记录最后见到的时间，用于回拨判断） */
    private string $stateFile;

    /** 允许的系统时间回拨容忍（秒） */
    private int $clockSkew;

    /** 域名覆盖（CLI 或特殊场景可显式指定，留空则自动识别） */
    private string $domainOverride = '';

    /** 是否在导出文件上打水印 */
    private bool $watermarkEnabled = true;

    /** 允许的生产域名数（授权描述文件里的 sites 优先，缺省取配置） */
    private int $sitesQuota = 1;

    /** 免费域名白名单（本地/测试/内网，不占额度） */
    private array $devDomains = [];

    /** 站点台账文件（记录本机见过的 域名+指纹） */
    private string $sitesFile = '';

    /**
     * @param array<string, mixed>|null $options 覆盖配置（测试/自建场景用）
     */
    public function __construct(?array $options = null)
    {
        // 注意：Config 基类的静态实例在子类间共享，跨子类 getConfig() 会取到错误实例，
        // 这里直接实例化本模块配置，避免受其它配置类先初始化影响。
        $config = (new LicenseConfig())->getRaw();
        $options = array_merge($config, $options ?? []);

        $this->licenseFile = (string)($options['licenseFile'] ?? '');
        $this->signatureFile = (string)($options['signatureFile'] ?? '');
        $this->publicKeyFile = (string)($options['publicKeyFile'] ?? '');
        $this->stateFile = (string)($options['stateFile'] ?? '');
        $this->clockSkew = (int)($options['clockSkew'] ?? 259200);
        $this->domainOverride = (string)($options['domain'] ?? '');
        $this->watermarkEnabled = (bool)($options['watermark'] ?? true);
        $this->sitesQuota = max(1, (int)($options['sites'] ?? 1));
        $devDomains = $options['devDomains'] ?? null;
        $this->devDomains = is_array($devDomains) ? array_values(array_map('strval', $devDomains)) : [];
        $this->sitesFile = (string)($options['sitesFile'] ?? (dirname($this->stateFile) . '/sites.json'));
    }

    /**
     * 读取并判定当前构建的授权状态。任何异常都不得向上抛，业务不受影响。
     *
     * @return BuildStatus
     */
    public function status(): array
    {
        $now = defined('TIME') ? (int)TIME : time();
        $state = $this->readState();
        $status = $this->baseStatus($now, $state);

        if (!is_file($this->licenseFile) || !is_file($this->signatureFile)) {
            $status['reason'] = 'missing';

            return $this->finish($status, $state, $now);
        }

        $raw = (string)@file_get_contents($this->licenseFile);
        $signature = (string)@file_get_contents($this->signatureFile);
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $status['reason'] = 'malformed';

            return $this->finish($status, $state, $now);
        }

        $status['customer'] = (string)($payload['customer'] ?? '');
        $status['edition'] = (string)($payload['edition'] ?? 'commercial');
        $status['issuedAt'] = (string)($payload['issuedAt'] ?? '');
        $status['expiresAt'] = (string)($payload['expiresAt'] ?? '');
        $status['features'] = $this->normalizeList($payload['features'] ?? []);
        $status['domains'] = $this->normalizeList($payload['domains'] ?? ($payload['domain'] ?? []));
        $status['domainMatch'] = $this->matchDomain($status['domains'], $status['domain']);
        $status['daysLeft'] = $this->daysLeft($status['expiresAt'], $now);

        // 额度：显式 sites 优先，否则"列了几个授权域名就是几站"
        $this->sitesQuota = $this->resolveQuota($payload, $status['domains']);

        if (!$this->verify($raw, $signature)) {
            $status['reason'] = 'signature';

            return $this->finish($status, $state, $now);
        }

        // 免费白名单（localhost / *.test / 内网 IP 等）不占额度，也不参与域名比对
        if ($status['domains'] !== [] && !$status['domainMatch'] && $status['domainKind'] !== 'dev') {
            $status['reason'] = 'domain';

            return $this->finish($status, $state, $now);
        }

        $daysLeft = $status['daysLeft'];
        $status['daysLeft'] = $daysLeft;

        if ($status['expiresAt'] !== '' && $daysLeft < 0) {
            $status['reason'] = 'expired';

            return $this->finish($status, $state, $now);
        }

        if ($this->clockSuspicious($state, $now)) {
            $status['reason'] = 'clock';

            return $this->finish($status, $state, $now);
        }

        $status['valid'] = true;
        $status['reason'] = 'ok';

        return $this->finish($status, $state, $now);
    }

    /**
     * 当前文件的指纹（加密替换后即为加密产物的哈希，可用于发现被替换）。
     */
    public function coreHash(): string
    {
        $hash = @hash_file('sha256', __FILE__);

        return is_string($hash) ? $hash : '';
    }

    /**
     * 站点指纹：域名 + 站点根路径，用于心跳/留痕的稳定标识（不含任何用户数据）。
     */
    public function fingerprint(): string
    {
        $seed = $this->currentDomain() . '|' . str_replace('\\', '/', (string)PEPATH);

        return substr(hash('sha256', $seed), 0, 32);
    }

    /**
     * 导出文件水印文本：客户名 + 副本编号，用于文件流出后溯源。
     *
     * 不调用 status()，只读描述文件，避免导出时反复落状态文件；判定是否合法
     * 由调用方决定（未授权副本同样打水印，这正是溯源需要的）。
     * 返回空串表示不打水印（配置关闭或读取失败）。
     */
    public function watermark(): string
    {
        if (!$this->watermarkEnabled) {
            return '';
        }

        $customer = '';
        $note = '';
        $domains = [];
        $quota = $this->sitesQuota;
        if (is_file($this->licenseFile)) {
            $payload = json_decode((string)@file_get_contents($this->licenseFile), true);
            if (is_array($payload)) {
                $customer = trim((string)($payload['customer'] ?? ''));
                $note = trim((string)($payload['note'] ?? ''));
                $domains = $this->normalizeList($payload['domains'] ?? ($payload['domain'] ?? []));
                $quota = $this->resolveQuota($payload, $domains);
            }
        }

        $code = $note !== '' ? $note : substr($this->fingerprint(), 0, 8);
        $label = $customer !== '' ? '授权使用：' . $customer : '未授权副本';

        // 站点维度：生产域名不在授权列表，或本机台账里的生产站点数超额度
        $host = $this->currentDomain();
        $kind = $this->isDevDomain($host) ? 'dev' : 'production';
        $productionSites = 0;
        foreach ($this->readSites() as $site) {
            if (($site['kind'] ?? 'production') === 'production') {
                $productionSites++;
            }
        }
        $domainUnauthorized = $kind === 'production' && $domains !== [] && !$this->matchDomain($domains, $host);
        if ($domainUnauthorized || $productionSites > $quota) {
            $label .= ' · 站点未授权';
        }

        return $label . ' · 副本 #' . $code;
    }

    /**
     * @param array<string, mixed> $state
     * @return BuildStatus
     */
    private function baseStatus(int $now, array $state): array
    {
        $domain = $this->currentDomain();

        return [
            'api' => self::API,
            'edition' => 'commercial',
            'valid' => false,
            'reason' => 'missing',
            'customer' => '',
            'domains' => [],
            'domain' => $domain,
            'domainKind' => $this->isDevDomain($domain) ? 'dev' : 'production',
            'domainMatch' => false,
            'issuedAt' => '',
            'expiresAt' => '',
            'daysLeft' => -1,
            'features' => [],
            'sites' => $this->sitesQuota,
            'sitesSeen' => 0,
            'overQuota' => false,
            'fingerprint' => $this->fingerprint(),
            'coreHash' => $this->coreHash(),
            'checkedAt' => $now,
        ];
    }

    /**
     * 落状态文件（记录最后见到的时间），并回写 returns。
     *
     * @param BuildStatus $status
     * @param array<string, mixed> $state
     * @return BuildStatus
     */
    private function finish(array $status, array $state, int $now): array
    {
        $lastSeen = (int)($state['lastSeen'] ?? 0);
        $state['lastSeen'] = max($lastSeen, $now);
        $state['lastReason'] = $status['reason'];
        $state['lastFingerprint'] = $status['fingerprint'];
        $this->writeState($state);

        // 站点台账：记录本机见过的 域名+指纹，超过额度只标记不阻断
        $ledger = $this->recordSite((string)$status['domain'], (string)$status['fingerprint'], (string)$status['domainKind'], $now);
        $production = 0;
        foreach ($ledger as $site) {
            if (($site['kind'] ?? 'production') === 'production') {
                $production++;
            }
        }
        $status['sites'] = $this->sitesQuota;
        $status['sitesSeen'] = $production;
        $status['overQuota'] = $production > $this->sitesQuota;

        return $status;
    }

    /**
     * 站点额度：描述文件显式写 sites 就用它；否则"列了几个授权域名就是几个站"。
     *
     * @param array<string, mixed> $payload
     * @param array<int, string> $domains
     */
    private function resolveQuota(array $payload, array $domains): int
    {
        if (isset($payload['sites']) && (int)$payload['sites'] > 0) {
            return (int)$payload['sites'];
        }

        // 没有显式额度时：只数"生产域名"，白名单域名不计（否则 localhost+127.0.0.1 会算出 2 站）
        $production = 0;
        foreach ($domains as $domain) {
            if (!$this->isDevDomain($domain)) {
                $production++;
            }
        }

        return max(1, $production);
    }

    /**
     * 当前域名是否属于免费白名单（本地/测试/内网），不占授权额度。
     */
    public function isDevDomain(string $domain): bool
    {
        $domain = strtolower(trim($domain));
        if ($domain === '') {
            return false;
        }
        $host = $domain;
        if (str_contains($host, ':')) {
            $host = (string)strtok($host, ':');
        }
        foreach ($this->devDomains as $pattern) {
            $pattern = strtolower(trim($pattern));
            if ($pattern === '') {
                continue;
            }
            if ($pattern === $host) {
                return true;
            }
            if (str_starts_with($pattern, '*.')) {
                $suffix = substr($pattern, 1); // .example.com
                if (str_ends_with($host, $suffix) || $host === substr($pattern, 2)) {
                    return true;
                }
            }
            if (str_ends_with($pattern, '*') && str_starts_with($host, rtrim($pattern, '*'))) {
                return true;
            }
        }

        // IP 访问：回环与内网视为本地环境；公网 IP 算生产站点（须在授权域名里）
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
        }
        // 单段主机名（无点）是内网机器名
        if (!str_contains($host, '.')) {
            return true;
        }

        return false;
    }

    /**
     * 站点台账（本机视角），用于发现"一套代码装多站"。
     *
     * @return array<int, array{domain:string, fingerprint:string, kind:string, firstAt:int, lastAt:int}>
     */
    public function siteLedger(): array
    {
        return $this->readSites();
    }

    /**
     * 当前授权允许的生产站点数（只读描述文件，不落状态、不记台账）。
     */
    public function quota(): int
    {
        $payload = [];
        if (is_file($this->licenseFile)) {
            $decoded = json_decode((string)@file_get_contents($this->licenseFile), true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }
        $domains = $this->normalizeList($payload['domains'] ?? ($payload['domain'] ?? []));

        return $this->resolveQuota($payload, $domains);
    }

    /**
     * @return array<int, array{domain:string, fingerprint:string, kind:string, firstAt:int, lastAt:int}>
     */
    private function readSites(): array
    {
        if ($this->sitesFile === '' || !is_file($this->sitesFile)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($this->sitesFile), true);
        if (!is_array($data) || !is_array($data['sites'] ?? null)) {
            return [];
        }
        $list = [];
        foreach ($data['sites'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $list[] = [
                'domain' => (string)($item['domain'] ?? ''),
                'fingerprint' => (string)($item['fingerprint'] ?? ''),
                'kind' => (string)($item['kind'] ?? 'production'),
                'firstAt' => (int)($item['firstAt'] ?? 0),
                'lastAt' => (int)($item['lastAt'] ?? 0),
            ];
        }

        return $list;
    }

    /**
     * 记录一次"这个站点在用"，同 域名+指纹 只更新 lastAt。
     *
     * @return array<int, array{domain:string, fingerprint:string, kind:string, firstAt:int, lastAt:int}>
     */
    private function recordSite(string $domain, string $fingerprint, string $kind, int $now): array
    {
        $list = $this->readSites();
        $key = $domain . '|' . $fingerprint;
        $found = false;
        foreach ($list as $index => $site) {
            if ($site['domain'] . '|' . $site['fingerprint'] === $key) {
                $list[$index]['lastAt'] = $now;
                $list[$index]['kind'] = $kind;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $list[] = [
                'domain' => $domain,
                'fingerprint' => $fingerprint,
                'kind' => $kind,
                'firstAt' => $now,
                'lastAt' => $now,
            ];
        }

        // 只保留最近 20 个，避免长期运行无限增长
        if (count($list) > 20) {
            usort($list, static fn(array $a, array $b): int => $b['lastAt'] <=> $a['lastAt']);
            $list = array_slice($list, 0, 20);
        }

        if ($this->sitesFile !== '') {
            $dir = dirname($this->sitesFile);
            if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
                return $list;
            }
            @file_put_contents(
                $this->sitesFile,
                (string)json_encode(['sites' => $list], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                LOCK_EX
            );
        }

        return $list;
    }

    private function verify(string $raw, string $signature): bool
    {
        if (!is_file($this->publicKeyFile) || $signature === '') {
            return false;
        }
        $publicKey = @openssl_pkey_get_public((string)@file_get_contents($this->publicKeyFile));
        if ($publicKey === false) {
            return false;
        }
        $binary = base64_decode(trim($signature), true);
        if ($binary === false || $binary === '') {
            return false;
        }
        $ok = openssl_verify($raw, $binary, $publicKey, OPENSSL_ALGO_SHA256);

        return $ok === 1;
    }

    /**
     * @param array<int, string> $domains
     */
    private function matchDomain(array $domains, string $current): bool
    {
        if ($current === '') {
            return false;
        }
        $current = $this->normalizeDomain($current);
        foreach ($domains as $domain) {
            $domain = $this->normalizeDomain($domain);
            if ($domain === '') {
                continue;
            }
            if ($domain === $current) {
                return true;
            }
            // www 与裸域名等价；通配 *.example.com
            if ('www.' . $domain === $current || $domain === 'www.' . $current) {
                return true;
            }
            if (str_starts_with($domain, '*.') && str_ends_with($current, substr($domain, 1))) {
                return true;
            }
        }

        return false;
    }

    private function normalizeDomain(string $domain): string
    {
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
        $domain = preg_replace('#/.*$#', '', $domain) ?? $domain;
        $domain = preg_replace('#:\d+$#', '', $domain) ?? $domain;

        return $domain;
    }

    private function daysLeft(string $expiresAt, int $now): int
    {
        if ($expiresAt === '') {
            return 36500; // 未设到期视为长期有效
        }
        $ts = strtotime($expiresAt . ' 23:59:59');

        return $ts === false ? -1 : (int)floor(($ts - $now) / 86400);
    }

    /**
     * 系统时间是否被回拨（当前时间明显早于历史记录的最后时间）。
     *
     * @param array<string, mixed> $state
     */
    private function clockSuspicious(array $state, int $now): bool
    {
        $lastSeen = (int)($state['lastSeen'] ?? 0);
        if ($lastSeen <= 0) {
            return false;
        }

        return $now + $this->clockSkew < $lastSeen;
    }

    private function currentDomain(): string
    {
        if ($this->domainOverride !== '') {
            return $this->normalizeDomain($this->domainOverride);
        }
        $host = (string)($_SERVER['HTTP_HOST'] ?? '');
        if ($host === '') {
            $baseUri = (string)((new SiteConfig())->baseUri ?? '');
            $host = (string)(parse_url($baseUri, PHP_URL_HOST) ?? '');
        }

        return $this->normalizeDomain($host);
    }

    /**
     * @param mixed $value
     * @return array<int, string>
     */
    private function normalizeList(mixed $value): array
    {
        if (is_string($value)) {
            $value = $value === '' ? [] : [$value];
        }
        if (!is_array($value)) {
            return [];
        }
        $list = [];
        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $list[] = trim($item);
            }
        }

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    private function readState(): array
    {
        if (!is_file($this->stateFile)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($this->stateFile), true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string, mixed> $state
     */
    private function writeState(array $state): void
    {
        $dir = dirname($this->stateFile);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        @file_put_contents(
            $this->stateFile,
            json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }
}
