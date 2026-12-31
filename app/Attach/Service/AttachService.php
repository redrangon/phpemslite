<?php

namespace PHPEMS\App\Attach\Service;

use PHPEMS\App\Attach\Service\Model\Attach;
use PHPEMS\App\Attach\Service\Model\AttachLog;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Rules\ApiException;
use PHPEMS\Lib\Utils\FileProvider;
use PHPEMS\Lib\Utils\FileService\FileUploader;

/**
 * 附件服务：落盘 + 登记 + 鉴权 + 访问审计
 */
class AttachService
{
    /**
     * 通用上传接口允许的级别（face 由人脸通道内部写入，不对外开放）
     */
    public const SCOPES = ['public', 'private'];

    /**
     * 上传文件并登记附件
     *
     * @return array{key:string,scope:string,name:string,size:int,mime:string,path:string,url:string}
     *
     * @throws ApiException
     */
    public static function upload(
        FileUploader $file,
        string $scope = 'public',
        string $owner = '',
        string $refType = '',
        string $refId = ''
    ): array {
        if (!in_array($scope, self::SCOPES, true)) {
            throw new ApiException('不支持的附件级别', 400, 'attach.scope_invalid');
        }
        if ($scope === 'private' && $owner === '') {
            throw new ApiException('缺少附件归属人', 400, 'attach.owner_required');
        }

        $provider = new FileProvider($scope);
        $result = $provider->upload($file);
        if (!($result['success'] ?? false)) {
            throw new ApiException((string)($result['error'] ?? '上传失败'), 400, 'attach.upload_failed');
        }

        $attach = self::register($result, $scope, $owner, $refType, $refId);

        return [
            'key' => (string)$attach->attachkey,
            'scope' => $scope,
            'name' => (string)$attach->attachname,
            'size' => (int)$attach->attachsize,
            'mime' => (string)$attach->attachmime,
            'path' => (string)$attach->attachpath, // 兼容旧前端：public 可直接使用
            'url' => self::url((string)$attach->attachkey),
        ];
    }

    /**
     * 把已有文件收纳到指定级别目录并登记（迁移用）
     *
     * @return array{key:string,path:string,url:string}
     *
     * @throws ApiException
     */
    public static function adopt(
        string $sourcePath,
        string $scope = 'private',
        string $owner = '',
        string $refType = '',
        string $refId = '',
        ?string $displayName = null,
        ?string $subDir = null
    ): array {
        if (!in_array($scope, self::SCOPES, true)) {
            throw new ApiException('不支持的附件级别', 400, 'attach.scope_invalid');
        }
        $provider = new FileProvider($scope);
        $result = $provider->transferWithMeta($sourcePath, $subDir);
        if ($displayName !== null && $displayName !== '') {
            $result['name'] = $displayName;
        }
        $attach = self::register($result, $scope, $owner, $refType, $refId);

        return [
            'key' => (string)$attach->attachkey,
            'path' => (string)$attach->attachpath,
            'url' => self::url((string)$attach->attachkey),
        ];
    }

    /**
     * 生成私有附件下载地址（绝对路径，前端可直接使用）
     */
    public static function url(string $key): string
    {
        $script = (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php');
        return rtrim($script, '/') . '/attach/app/download/index?key=' . rawurlencode($key);
    }

    /**
     * 把库里的引用值转成浏览器可访问地址
     *
     * 支持：32 位 key、key:xxx、含 ?key= 的下载地址、站点相对路径；
     * 无法识别的（如 Windows 绝对路径、外链）一律返回空串，避免把不可控地址输出到页面。
     */
    public static function refToUrl(?string $value): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }
        $key = self::extractKey($value);
        if ($key !== '') {
            return self::url($key);
        }
        if (preg_match('#^(storage|public)/#i', $value)) {
            return '/' . ltrim(str_replace('\\', '/', $value), '/');
        }
        if (str_starts_with($value, '/') && !str_starts_with($value, '//')) {
            return $value;
        }
        return '';
    }

    /**
     * 解析前端提交的图片值，拆成附件 key 与本地路径（两者只保留一个）
     *
     * @return array{key:string,path:string}
     */
    public static function parseRef(?string $value): array
    {
        $value = trim((string)$value);
        if ($value === '') {
            return ['key' => '', 'path' => ''];
        }
        $key = self::extractKey($value);
        if ($key !== '') {
            return ['key' => $key, 'path' => ''];
        }
        // 站内相对路径才落库；外链、绝对路径一律丢弃
        $normalized = ltrim(str_replace('\\', '/', $value), '/');
        if (preg_match('#^(storage|public)/#i', $normalized)) {
            return ['key' => '', 'path' => $normalized];
        }
        return ['key' => '', 'path' => ''];
    }

    /**
     * 从多种形态的引用值里提取 32 位 key，取不到返回空串
     */
    public static function extractKey(string $value): string
    {
        if (preg_match('/[?&]key=([a-f0-9]{32})/i', $value, $m) === 1) {
            return strtolower($m[1]);
        }
        if (str_starts_with($value, 'key:')) {
            $value = substr($value, 4);
        }
        return preg_match('/^[a-f0-9]{32}$/i', $value) === 1 ? strtolower($value) : '';
    }

    /**
     * 取附件物理路径（校验必须落在对应级别目录内）
     */
    public static function localPath(Attach $attach): ?string
    {
        $relative = ltrim(str_replace('\\', '/', (string)$attach->attachpath), '/');
        if ($relative === '') {
            return null;
        }

        $config = DI(\PHPEMS\Lib\Config\Site\Attach::class, 'default');
        $base = (string)$attach->attachscope === 'private'
            ? (string)$config->privateSavePath
            : (string)$config->publicSavePath;
        $baseReal = realpath($base);
        if ($baseReal === false) {
            return null;
        }
        $baseReal = rtrim($baseReal, DIRECTORY_SEPARATOR);

        $real = realpath(PEPATH . DIRECTORY_SEPARATOR . $relative);
        if ($real === false || !is_file($real)) {
            return null;
        }
        if (!str_starts_with($real, $baseReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $real;
    }

    /**
     * 按 key 取物理路径，取不到返回 null
     */
    public static function localPathByKey(string $key): ?string
    {
        $key = self::extractKey($key);
        if ($key === '') {
            return null;
        }
        $attach = Attach::findByKey($key);
        if (!(int)$attach->attachid) {
            return null;
        }
        return self::localPath($attach);
    }

    /**
     * 批量把附件 key 映射为下载地址
     *
     * @param array<int, string> $keys
     * @return array<string, string> key => url
     */
    public static function urlsForKeys(array $keys): array
    {
        $keys = array_values(array_unique(array_filter($keys, static fn($k) => is_string($k) && $k !== '')));
        if (!$keys) {
            return [];
        }
        $rows = Attach::getQuery()
            ->select(['attachkey', 'attachscope'])
            ->whereIn('attachkey', $keys)
            ->where('attachstatus', 1)
            ->get();
        $map = [];
        foreach ((array)$rows as $row) {
            $map[(string)$row['attachkey']] = self::url((string)$row['attachkey']);
        }
        return $map;
    }

    /**
     * 判断当前用户是否有权读取该附件
     */
    public static function canRead(Attach $attach, ?User $user): bool
    {
        if ((string)$attach->attachscope === 'public') {
            return true;
        }
        if (!$user || !(int)$user->userid) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }
        return (string)$attach->attachowner !== ''
            && (string)$attach->attachowner === (string)$user->userpassport;
    }

    /**
     * 记录私有附件访问（public 量大且无审计价值，不记录）
     */
    public static function logAccess(Attach $attach, ?User $user, string $action = 'open'): void
    {
        if ((string)$attach->attachscope === 'public') {
            return;
        }
        $log = AttachLog::fillWithInit([
            'logattachid' => (int)$attach->attachid,
            'logkey' => (string)$attach->attachkey,
            'logpassport' => $user ? (string)$user->userpassport : '',
            'logip' => self::clientIp(),
            'logaction' => $action,
            'logtime' => TIME,
        ]);
        $log->save();
    }

    /**
     * 落库一条附件记录
     *
     * @param array<string, mixed> $result FileProvider 返回体
     *
     * @throws ApiException
     */
    private static function register(
        array $result,
        string $scope,
        string $owner,
        string $refType,
        string $refId
    ): Attach {
        $key = bin2hex(random_bytes(16));
        if (Attach::getQuery()->where('attachkey', $key)->first()) {
            $key = bin2hex(random_bytes(16));
        }

        $attach = Attach::fillWithInit([
            'attachkey' => $key,
            'attachscope' => $scope,
            'attachpath' => (string)($result['path'] ?? ''),
            'attachname' => (string)($result['name'] ?? ''),
            'attachext' => (string)($result['ext'] ?? ''),
            'attachmime' => (string)($result['mime'] ?? ''),
            'attachsize' => (int)($result['size'] ?? 0),
            'attachhash' => (string)($result['hash'] ?? ''),
            'attachowner' => $owner,
            'attachreftype' => $refType,
            'attachrefid' => $refId,
            'attachstatus' => 1,
            'attachtime' => TIME,
            'attachupdatetime' => TIME,
        ]);
        if (!$attach->save()) {
            throw new ApiException('附件登记失败', 500, 'attach.registry_failed');
        }
        return $attach;
    }

    private static function clientIp(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        return mb_substr($ip, 0, 45);
    }
}