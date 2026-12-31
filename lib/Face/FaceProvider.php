<?php

namespace PHPEMS\Lib\Face;

use PHPEMS\App\Attach\Service\AttachService;
use PHPEMS\Lib\Face\Drivers\TestFace;
use Exception;
/**
 * 人脸比对入口（单例）。
 *
 * `FaceComparison()` 用 `new static()` 延迟实例化；构造为 private，子类若要扩展
 * 必须保持同签名，由注解固化这条约定。
 *
 * @phpstan-consistent-constructor
 */
class FaceProvider
{
    protected static ?self $instance = null;
    protected ?FaceInterface $faceDriver = null;

    private function __construct()
    {
        $this->faceDriver = new TestFace();
    }

    public function compare(string $imageA, string $imageB):bool
    {
        return $this->faceDriver->FaceComparison($imageA, $imageB);
    }
    public static function FaceComparison(string $imageA, string $imageB):bool
    {
        if(self::$instance == null)
        {
            self::$instance = new static();
        }
        return self::$instance->compare($imageA, $imageB);
    }

    /**
     * 防止作弊并保存抓拍照片
     *
     * 照片统一落到 private 附件目录（storage/attach/private/face），
     * 返回附件 key，调用方把 key 存进 JSON 列表；读取时经
     * AttachService::refToUrl() 换成带鉴权的下载地址。
     *
     * @param array<int, string> $existingHashes
     * @throws Exception
     */
    public static function PreventCheatingAndSave(
        string $imageData,
        array $existingHashes = [],
        ?string $subDir = null,
        string $owner = '',
        string $refId = ''
    ): string
    {
        $imageData = (new FaceVerify($existingHashes))->validate($imageData);

        $tmp = tempnam(sys_get_temp_dir(), 'face_');
        if ($tmp === false) {
            throw new Exception("人脸信息保存失败");
        }
        $tmpPath = $tmp . '.png';
        try {
            if (file_put_contents($tmpPath, $imageData) === false) {
                throw new Exception("人脸信息保存失败");
            }
            $result = AttachService::adopt(
                $tmpPath,
                'private',
                $owner,
                'exam.face',
                $refId,
                'face.png',
                $subDir ?: 'face'
            );
            return $result['key'];
        } finally {
            foreach ([$tmp, $tmpPath] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }
}