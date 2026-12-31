<?php

namespace PHPEMS\Lib\Core\Flow;

use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Plugin\Hook\Hook;


class Auth {

    public function __construct(
        private readonly RequestInterface $request
    ){}
    public function handle(callable $next)
    {
        $this->check();
		$userid = \PHPEMS\Lib\Auth\Auth::id();
		if($userid)
		{
			$user = User::find($userid);
			$this->request->setUser($user);
			Hook::doAction('auth.after_user', $user);
		}
		return $next();
    }

    public function admin(callable $next)
    {
        $this->check();
		$userid = \PHPEMS\Lib\Auth\Auth::id();
		if($userid)
		{
			$user = User::find($userid);
			if($user->isAdmin())
			{
				$this->request->setUser($user);
				Hook::doAction('auth.after_user', $user);
			}
			else
			{
				Hook::doAction('auth.denied', $user, 'admin');
				error(['error' => '当前账号没有后台权限','code' => 403,'errcode' => 'auth.admin_required']);
			}
		}
		return $next();
    }

    public function teacher(callable $next)
    {
        $this->check();
        $userid = \PHPEMS\Lib\Auth\Auth::id();
        if($userid)
        {
            $user = User::find($userid);
            if($user->isTeacher())
            {
                $this->request->setUser($user);
                Hook::doAction('auth.after_user', $user);
            }
            else
            {
                Hook::doAction('auth.denied', $user, 'teacher');
                error(['error' => '当前账号没有教师权限','code' => 403,'errcode' => 'auth.teacher_required']);
            }
        }
        return $next();
    }

    protected function check()
    {
        // 2. 检查登录状态
        if (!\PHPEMS\Lib\Auth\Auth::check()) {
            Hook::doAction('auth.denied', null, 'login');
            error(['error' => '请您先登录','code' => 401,'errcode' => 'auth.required']);
        }

        // 3. 验证 AuthToken（防止 Session ID 单独被盗用）
        $token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? null;
        //$token = $_COOKIE['token'];
        if (!$token || !\PHPEMS\Lib\Auth\Auth::validateRequestToken($token)) {
            // token 失配只拒绝本次请求，不再销毁会话：
            // 同一 session 下的其他标签页/请求可能持有合法 token，销毁会连带把它们踢下线。
            // 会话保留后，前端重新登录即可恢复（见 doc/401修复与UI收敛任务清单.md 并发会话一节）。
            Hook::doAction('auth.logout', 'token_invalid');
            error(['error' => '登录状态已失效，请重新登录','code' => 401,'errcode' => 'auth.token_invalid']);
        }
        return true;
    }
}