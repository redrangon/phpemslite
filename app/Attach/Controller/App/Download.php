<?php

namespace PHPEMS\App\Attach\Controller\App;

use PHPEMS\App\Attach\Service\AttachService;
use PHPEMS\App\Attach\Service\Model\Attach;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use PHPEMS\Lib\Utils\AttachPolicy;
use PHPEMS\Lib\Utils\FileResponse;

/**
 * 附件统一下载入口
 *
 * 不挂 Auth flow：public 附件允许匿名/直链访问（文章封面、课程图片等），
 * private 附件在本控制器内部按 session 登录态 + 归属/管理员校验。
 */
class Download extends Controller implements ControllerInterface
{
    static protected array $publicFlows = [];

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
     * GET /attach/app/download/index?key=<attachkey>
     */
    public function Index():void
    {
        $key = strtolower(trim((string)($_GET['key'] ?? '')));
        if(!preg_match('/^[a-f0-9]{32}$/', $key))
        {
            error(['error' => '附件不存在', 'code' => 404, 'errcode' => 'attach.not_found']);
        }

        $attach = Attach::findByKey($key);
        if(!(int)$attach->attachid)
        {
            error(['error' => '附件不存在', 'code' => 404, 'errcode' => 'attach.not_found']);
        }

        $user = Auth::check() ? User::find((int)Auth::id()) : null;
        if(!AttachService::canRead($attach, $user))
        {
            $status = $user ? 403 : 401;
            error([
                'error' => $user ? '没有权限访问该附件' : '请您先登录',
                'code' => $status,
                'errcode' => $user ? 'attach.forbidden' : 'auth.required',
            ]);
        }

        $realPath = AttachService::localPath($attach);
        if($realPath === null)
        {
            error(['error' => '文件已不存在', 'code' => 404, 'errcode' => 'attach.missing']);
        }

        AttachService::logAccess($attach, $user);

        $mime = AttachPolicy::outputMime((string)$attach->attachmime);
        $name = (string)$attach->attachname ?: basename($realPath);
        FileResponse::send(
            $realPath,
            $mime,
            $name,
            (string)$attach->attachext,
            $_SERVER['HTTP_RANGE'] ?? null
        );
    }
}