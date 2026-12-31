<?php

namespace PHPEMS\Lib\Utils;

use Exception;
use finfo;
use PHPEMS\Lib\Config\Site\Attach;
use PHPEMS\Lib\Utils\FileService\FileStream;
use PHPEMS\Lib\Utils\FileService\FileUploader;
use RuntimeException;

/**
 * 附件落盘
 *
 * 白名单、大小上限、扩展名映射全部来自 AttachPolicy（唯一数据源），
 * 本类只负责检测、校验目录归属、生成随机文件名与搬运。
 */
class FileProvider
{
    private AttachPolicy $policy;

    private string $scope;

    private string $storagePath;

    /**
     * @param bool|string $scope true = private（兼容旧调用），否则 public|private
     */
    public function __construct(bool|string $scope = 'public')
    {
        if ($scope === true) {
            $scope = 'private';
        } elseif ($scope === false || $scope === '') {
            $scope = 'public';
        }
        $scope = AttachPolicy::isScope($scope) ? $scope : 'public';

        $config = DI(Attach::class, 'default');
        $storagePath = $scope === 'private' ? $config->privateSavePath : $config->publicSavePath;
        $this->scope = $scope;
        $this->policy = new AttachPolicy($scope);
        // 目录可能尚未创建，realpath 会返回 false，此时先用配置原值
        $real = realpath((string)$storagePath);
        $this->storagePath = rtrim($real !== false ? $real : (string)$storagePath, DIRECTORY_SEPARATOR);
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    /**
     * 设置允许的 MIME 类型（走策略对象，保持旧调用语义）
     *
     * @param array<int, string> $mimes
     */
    public function setAllowedMimes(array $mimes): self
    {
        $this->policy->setMimes($mimes);
        return $this;
    }

    /**
     * 设置最大文件大小（字节）
     */
    public function setMaxSize(int $bytes): self
    {
        $this->policy->setMaxSize($bytes);
        return $this;
    }

    /**
     * 上传文件
     *
     * 检查顺序：上传错误 → 大小 → MIME → 扩展名一致性 → 目录 → 搬运
     *
     * @return array{success:bool,error?:string,path?:string,targetPath?:string,scope?:string,name?:string,ext?:string,mime?:string,size?:int,hash?:string}
     */
    public function upload(FileUploader $file, ?string $subDir = null): array
    {
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return $this->handleUploadError($file->getError());
        }

        if ($file->getSize() > $this->policy->maxSize()) {
            return ['success' => false, 'error' => 'File too large'];
        }

        $originalName = (string)$file->getClientFilename();
        $mime = $this->detectMimeType(DI(FileStream::class, $file->getTempFilePath()), $originalName);
        $extension = $this->validateMime($mime, $originalName);
        if ($extension === null) {
            return ['success' => false, 'error' => 'Invalid file type ' . $mime];
        }

        $targetDir = $this->resolveTargetDir($subDir);
        $safeFilename = $this->generateSafeFilename($extension);
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $safeFilename;

        $file->moveTo($targetPath);

        $hash = hash_file('sha256', $targetPath) ?: '';

        return [
            'success' => true,
            'path' => $this->relativePath($targetPath),
            'targetPath' => $targetPath,
            'scope' => $this->scope,
            'name' => $originalName,
            'ext' => $extension,
            'mime' => $mime,
            'size' => (int)filesize($targetPath),
            'hash' => $hash,
        ];
    }

    /**
     * 把服务器上已有文件收纳到当前级别目录（迁移用）
     *
     * @return array{path:string,targetPath:string,scope:string,name:string,ext:string,mime:string,size:int,hash:string}
     */
    public function transferWithMeta(string $sourcePath, ?string $subDir = null): array
    {
        if (!is_file($sourcePath)) {
            throw new Exception('源文件不存在');
        }
        $originalName = basename($sourcePath);
        $mime = $this->detectMimeType(DI(FileStream::class, $sourcePath), $originalName);
        $extension = $this->validateMime($mime, $originalName);
        if ($extension === null) {
            throw new Exception('文件格式错误');
        }

        $targetDir = $this->resolveTargetDir($subDir);
        $safeFilename = $this->generateSafeFilename($extension);
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $safeFilename;

        if (!@rename($sourcePath, $targetPath)) {
            // 跨盘（临时目录与 storage 不在同一卷）时 rename 会失败，退化为复制后删除
            if (!@copy($sourcePath, $targetPath)) {
                throw new RuntimeException('附件搬移失败');
            }
            @unlink($sourcePath);
        }

        return [
            'path' => $this->relativePath($targetPath),
            'targetPath' => $targetPath,
            'scope' => $this->scope,
            'name' => $originalName,
            'ext' => $extension,
            'mime' => $mime,
            'size' => (int)filesize($targetPath),
            'hash' => hash_file('sha256', $targetPath) ?: '',
        ];
    }

    /**
     * 搬运已有文件，保持旧返回语义（相对路径）
     */
    public function transfer(string $originalName): string
    {
        return $this->transferWithMeta($originalName)['path'];
    }

    /**
     * 校验 MIME 与扩展名，返回落盘扩展名；不通过返回 null
     */
    private function validateMime(string $mime, string $originalName): ?string
    {
        if (!$this->policy->allows($mime)) {
            return null;
        }
        $extension = $this->policy->extensionFor($mime);
        if ($extension === null) {
            return null;
        }
        $originalExt = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $normalizedOriginalExt = $this->policy->normalizeExtension($originalExt);
        if ($originalExt !== '' && $normalizedOriginalExt !== $extension) {
            return null;
        }
        return $extension;
    }

    /**
     * 解析并创建目标目录，返回其真实路径
     */
    private function resolveTargetDir(?string $subDir): string
    {
        $subDir = $subDir ?: date('Ymd');
        $subDir = preg_replace('/[^a-zA-Z0-9_-]/', '', $subDir);
        if ($subDir === '' || $subDir === null) {
            $subDir = 'default';
        }

        if ($this->storagePath === '' || !is_dir($this->storagePath)) {
            if (!mkdir($this->storagePath, 0755, true) && !is_dir($this->storagePath)) {
                throw new RuntimeException('附件目录创建失败');
            }
            $this->storagePath = rtrim((string)realpath($this->storagePath), DIRECTORY_SEPARATOR);
        }

        $targetDir = $this->storagePath . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new RuntimeException("Failed to create directory: {$targetDir}");
            }
        }

        $realDir = realpath($targetDir);
        if ($realDir === false || !str_starts_with($realDir, $this->storagePath . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('附件目录越界');
        }
        return $realDir;
    }

    /**
     * 相对项目根目录的路径（统一正斜杠）
     */
    private function relativePath(string $absolutePath): string
    {
        $root = rtrim((string)realpath(PEPATH), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $real = (string)realpath($absolutePath);
        $path = str_starts_with($real, $root) ? substr($real, strlen($root)) : $real;
        return str_replace(DIRECTORY_SEPARATOR, '/', $path);
    }

    /**
     * @return array{success:false,error:string}
     */
    private function handleUploadError(int $errorCode): array
    {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds upload_max_filesize',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds MAX_FILE_SIZE',
            UPLOAD_ERR_PARTIAL => 'File partially uploaded',
            UPLOAD_ERR_NO_FILE => 'No file uploaded',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by extension',
        ];
        $msg = $messages[$errorCode] ?? 'Unknown upload error';
        return ['success' => false, 'error' => $msg];
    }

    /**
     * 检测文件的 MIME 类型（只读文件头部 16KB）
     */
    private function detectMimeType(FileStream $stream, ?string $originalName = null, int $sampleSize = 16384): string
    {
        $stream->rewind();
        $header = $stream->read($sampleSize);
        $fInfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $fInfo->buffer($header);

        // 对 JSON 进行特殊处理：finfo 对文本型 JSON 的判定不稳定
        // （同样内容按 LF / CRLF 换行时可能被判为 text/plain 甚至 application/x-wine-extension-ini），
        // 因此只要扩展名是 .json 且内容以 { 或 [ 开头、不含二进制空字节，一律视为 application/json，
        // 内容是否合法交给后续 json_decode 校验。
        if ($originalName !== null && strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) === 'json') {
            $trimmed = ltrim($header);
            if ((str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) && !str_contains($header, "\0")) {
                return 'application/json';
            }
        }
        return $mime ?: 'application/octet-stream';
    }

    /**
     * 生成安全文件名（避免冲突和特殊字符）
     */
    private function generateSafeFilename(string $extension): string
    {
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }
}