<?php

namespace PHPEMS\App\User\Controller\Teach;

use PHPEMS\App\Coach\Service\CoachProjectTeacherService;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\App\User\Service\TeacherScopeService;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'getuser' => 'GetUser', 'data' => 'Data'];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    public function Index(): array
    {
        return $this->Data();
    }

    public function GetUser(): array
    {
        $user = User::find((int)Auth::id());
        if(!$user) error(['error' => '用户不存在', 'code' => 404, 'errcode' => 'auth.required']);
        return [
            'userid' => (int)$user->userid,
            'username' => (string)$user->username,
            'userphoto' => (string)($user->userphoto ?? ''),
            'usergroupid' => (int)$user->usergroupid,
            'isteacher' => (int)$user->isTeacher(),
        ];
    }

    public function Data(): array
    {
        $user = $this->GetUser();
        $scopes = TeacherScopeService::forUser();
        $user['scopes'] = $scopes;
        $user['projectIds'] = CoachProjectTeacherService::projectIds();
        return $user;
    }
}
