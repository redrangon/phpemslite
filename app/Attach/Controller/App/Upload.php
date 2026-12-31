<?php

namespace PHPEMS\App\Attach\Controller\App;

use Exception;
use PHPEMS\App\Attach\Service\AttachService;
use PHPEMS\Lib\Rules\ApiException;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

class Upload extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth','Json'];

    static public function getRoutes():array
    {
        return [
            'index' => 'Index'
        ];
    }

    static public function withFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action]??static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action]??[];
    }

    /**
     * 附件上传
     *
     * 参数：file（必填）、scope（public|private，默认 public）、refType、refId（可选，业务关联）
     */
    public function Index():array
    {
        $file = $this->request->getFile('file');
        if(!$file)
        {
            // 超过 post_max_size 时 PHP 会清空 $_FILES，此时应提示真实原因
            if((int)($_SERVER['CONTENT_LENGTH']??0) > 0)
            {
                error([
                    'error' => '文件超出服务器上传上限（upload_max_filesize='
                        . ini_get('upload_max_filesize') . '，post_max_size='
                        . ini_get('post_max_size') . '）',
                    'code' => 400,
                    'errcode' => 'attach.upload_too_large',
                ]);
            }
            error(['error' => '请选择要上传的文件', 'code' => 400, 'errcode' => 'attach.file_required']);
        }

        $scope = (string)($this->request->get('scope') ?? 'public');
        $refType = (string)($this->request->get('refType') ?? '');
        $refId = (string)($this->request->get('refId') ?? '');
        $user = $this->request->getUser();

        // 压缩包只允许管理员上传（人员批量导入等后台场景），
        // 普通用户不得把 ZIP/RAR 放进可直链的公共附件目录
        if(!($user && $user->isAdmin()))
        {
            $detectedMime = $this->detectMime($file->getTempFilePath());
            if(in_array($detectedMime, [
                'application/zip',
                'application/vnd.rar',
                'application/x-rar',
                'application/x-rar-compressed',
                'application/x-zip-compressed',
            ], true))
            {
                error(['error' => '当前账号不允许上传压缩包', 'code' => 403, 'errcode' => 'attach.archive_forbidden']);
            }
        }

        try{
            return AttachService::upload(
                $file,
                $scope,
                $user ? (string)$user->userpassport : '',
                $refType,
                $refId
            );
        }catch (ApiException $e){
            throw $e;
        }catch (Exception $e){
            error(['error' => $e->getMessage(), 'code' => 400, 'errcode' => 'attach.upload_failed']);
        }
    }

    private function detectMime(string $path):string
    {
        if(!is_file($path))return '';
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        return is_string($mime) ? $mime : '';
    }
}