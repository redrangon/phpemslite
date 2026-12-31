<?php

namespace PHPEMS\App\User\Controller\App;

use PHPEMS\App\User\Service\Model\User;
use PHPEMS\App\User\Service\Model\UserGroup;
use PHPEMS\App\User\Service\Model\UserLog;
use PHPEMS\App\User\Service\Model\UserRandCode;
use PHPEMS\App\User\Service\UserService;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Plugin\Hook\Hook;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

use PHPEMS\Lib\Utils\Captcha;
use PHPEMS\Lib\Utils\Env;
use PHPEMS\Lib\Utils\Messenger\MessengerProvider;


class Login extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Json'];

    static public function getRoutes():array
    {
        return [
            'register' => 'Register',
            'login' => 'Login',
            'logout' => 'Logout',
            'setting' => 'Setting',
            'regcode' => 'SendRegisterCode',
            'findcode' => 'SendFindPasswordCode',
            'findpassword' => 'FindPassWord',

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

    public function Setting():array
    {
        return UserService::getUserAppConfig();
    }

    public function SendFindPasswordCode(): array
    {
        $username = $this->request->username??null;
        $useremail = $this->request->useremail??null;
        $captchaId = $this->request->captchaId;
        $captcha = $this->request->captcha;
        if (empty($username) || empty($useremail) || empty($captchaId) || empty($captcha)) error(['error' => '错误的参数', 'errcode' => 'auth.params_invalid']);
        if(!Captcha::verify($captcha, $captchaId))error(['error' => '验证码错误', 'errcode' => 'auth.captcha_invalid']);
        $user = User::findByUserName($username);
        if(!$user->userId)error(['error' => '用户名不存在', 'errcode' => 'auth.user_not_found']);
        if($user->userEmail != $useremail)error(['error' => '用户名与邮箱不匹配', 'errcode' => 'auth.email_mismatch']);
        $randCode = UserRandCode::findByTargetAndType($user->userEmail,'findpassword');
        if($randCode->urcId && ($randCode->urcSendTime + 120 > TIME))error(['error' => '验证码发送过于频繁，请稍后再试', 'code' => 429, 'errcode' => 'auth.code_too_frequent']);
        $codeString = rand(100000,999999);
        $randCode = UserRandCode::fillWithInit([
            'urctarget' => $user->userEmail,
            'urctype' => 'findpassword',
            'urcsendtime' => TIME,
            'urcstring' => $codeString
        ]);
        $message = [
            'subject' => '找回密码验证码',
            'content' => "您的找回密码验证码是{$codeString},请在".date('Y-m-d H:i:s',TIME + 300)."前输入并验证！",
        ];
        // 失败由 sendMessage 抛 ApiException，这里只有成功一种出口
        MessengerProvider::sendMessage($user->userEmail,$message);
        $randCode->save();
        return ['msg' => '邮件发送成功'];
    }

    public function FindPassWord():array
    {
        $username = $this->request->username??null;
        $useremail = $this->request->useremail??null;
        $codeString = $this->request->randcode??null;
        $userpassword = $this->request->userpassword??null;
        if (empty($username) || empty($useremail) || empty($userpassword) || empty($codeString)) error(['error' => '错误的参数', 'errcode' => 'auth.params_invalid']);
        $user = User::findByUserName($username);
        if(!$user->userId)error(['error' => '用户名不存在', 'errcode' => 'auth.user_not_found']);
        if($user->userEmail != $useremail)error(['error' => '用户名与邮箱不匹配', 'errcode' => 'auth.email_mismatch']);
        $randCode = UserRandCode::findByTargetAndType($useremail,'findpassword');
        if($randCode->urcSendTime + 300 < TIME)error(['error' => '验证码已过期', 'errcode' => 'auth.code_expired']);
        if($randCode->urcString == $codeString)
        {
            $userpassword = password_hash($userpassword, PASSWORD_DEFAULT);
            if($userpassword == $user->userpassword)error(['error' => '密码不能与原密码一样', 'errcode' => 'auth.password_unchanged']);
            $user->userpassword = $userpassword;
            if($user->save())
            {
                $randCode->delete();
                return ['msg' => '密码修改成功'];
            }
            else error(['error' => '密码修改失败，请稍后尝试', 'errcode' => 'auth.reset_failed']);
        }
        else error(['error' => '验证码对比失败', 'errcode' => 'auth.code_mismatch']);
    }

    public function SendRegisterCode(): array
    {
        $username = $this->request->username??null;
        $useremail = $this->request->useremail??null;
        $captchaId = $this->request->captchaId;
        $captcha = $this->request->captcha;
        if (empty($username) || empty($useremail) || empty($captchaId) || empty($captcha)) error(['error' => '错误的参数', 'errcode' => 'auth.params_invalid']);
        if(!Captcha::verify($captcha, $captchaId))error(['error' => '验证码错误', 'errcode' => 'auth.captcha_invalid']);
        $user = User::findByUserName($username);
        if($user->userId)error(['error' => '用户名已存在', 'code' => 409, 'errcode' => 'auth.username_taken']);
        $user = User::findByUserEmail($useremail);
        if($user->userId)error(['error' => '邮箱已被注册', 'code' => 409, 'errcode' => 'auth.email_taken']);
        $randCode = UserRandCode::findByTargetAndType($useremail,'register');
        if($randCode->urcId && ($randCode->urcSendTime + 120 > TIME))error(['error' => '验证码发送过于频繁，请稍后再试', 'code' => 429, 'errcode' => 'auth.code_too_frequent']);
        $codeString = rand(100000,999999);
        $randCode = UserRandCode::fillWithInit([
            'urctarget' => $useremail,
            'urctype' => 'register',
            'urcsendtime' => TIME,
            'urcstring' => $codeString
        ]);
        $message = [
            'subject' => '注册验证码',
            'content' => "您的注册验证码是{$codeString},请在".date('Y-m-d H:i:s',TIME + 300)."前输入并验证！",
        ];
        $result = MessengerProvider::sendMessage($useremail,$message);
        if($result === true)
        {
            $randCode->save();
            return ['msg' => '邮件发送成功'];
        }
        else error(['error' => '短信发送失败，请稍后再试', 'code' => 500, 'errcode' => 'system.sms_failed']);
    }

    public function Register():array
    {
        $username = $this->request->username??null;
        $useremail = $this->request->useremail??null;
        $userpassword = $this->request->userpassword??null;
        $codeString = $this->request->randcode??null;
        if (empty($username) || empty($useremail) || empty($userpassword) || empty($codeString)) error(['error' => '错误的参数', 'errcode' => 'auth.params_invalid']);
        $user = User::findByUserName($username);
        if($user->userId)error(['error' => '用户名已存在', 'code' => 409, 'errcode' => 'auth.username_taken']);
        $user = User::findByUserEmail($useremail);
        if($user->userId)error(['error' => '邮箱已被注册', 'code' => 409, 'errcode' => 'auth.email_taken']);
        $randCode = UserRandCode::findByTargetAndType($useremail,'register');
        if($randCode->urcSendTime + 300 < TIME)error(['error' => '验证码已过期', 'errcode' => 'auth.code_expired']);
        if($randCode->urcString == $codeString)
        {
            $defaultGroup = UserGroup::findDefaultGroup();
            if(!$defaultGroup->groupId)error(['error' => '错误的配置', 'code' => 500, 'errcode' => 'system.config_invalid']);
            $user = User::fillWithInit([
                'username' => $username,
                'useremail' => $useremail,
                'userpassword' => password_hash($userpassword, PASSWORD_DEFAULT),
                'usergroupid' => $defaultGroup->groupId,
                'userregip' => Env::getClientIp(),
                'userregtime' => TIME,
                'userpassport' => User::generateUniqueId()
            ]);
            $user->toValidate();
            if($user->save()){
                $randCode->delete();
                return ['msg' => '注册成功'];
            }
            else error(['error' => '注册失败，请稍后尝试', 'errcode' => 'auth.register_failed']);
        }
        else error(['error' => '验证码对比失败', 'errcode' => 'auth.code_mismatch']);
    }

    public function Logout(): array
    {
        Auth::logout();
        Hook::doAction('auth.logout', 'user');
        return ['message' => '退出成功'];
    }

    public function Login(): array
    {
        $username = $this->request->username;
        $password = $this->request->password;
        $captchaId = $this->request->captchaId;
        $captcha = $this->request->captcha;
        if($username && $password && $captchaId && $captcha)
        {
            if(!Captcha::verify($captcha, $captchaId))error(['error' => '验证码错误', 'errcode' => 'auth.captcha_invalid']);
            $user = User::findByUserName($username);
            if($user->validatePassword($password))
            {
                $auth = Auth::login([
                    'userid' => $user->userid,
                ]);
                $token = $auth['token'];
                UserLog::fillWithInit([
                    'uluserid' => $user->userid,
                    'ulip' => Env::getClientIp(),
                    'ultime' => TIME,
                    'ulclient' => Env::getClientEnv()
                ])->save();
                Hook::doAction('auth.login.success', $user, $token);
                // kicked=true 表示本次登录顶掉了其他设备的会话，前端据此提示用户
                return ['token' => $token, 'kicked' => $auth['kicked']];
            }
            else
            {
                Hook::doAction('auth.login.failed', $username, 'password');
                error(['error' => '用户名或密码错误', 'errcode' => 'auth.login_failed']);
            }
        }
        else error(['error' => '缺少参数', 'errcode' => 'auth.params_invalid']);
    }

    public function index(): array
    {
        return [];
    }
}