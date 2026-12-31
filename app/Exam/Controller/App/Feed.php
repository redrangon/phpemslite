<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\Model\FeedBack;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;


class Feed extends Controller implements ControllerInterface
{
    
    static protected array $publicFlows = ['Auth','Json'];
    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'add' => 'Add'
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

    public function Data(): array
    {
        return [];
    }

    public function Add(): array
    {
        $user = $this->request->getUser();
        $fbType = $this->request->fbtype??null;
        $fbContent = $this->request->fbcontent??null;
        $fbQuestionId = $this->request->fbquestionid??null;
        if($fbType && $fbContent && $fbQuestionId)
        {
            $data = [
                'fbtype' => $fbType,
                'fbcontent' => $fbContent,
                'fbquestionid' => $fbQuestionId,
                'fbuserid' => $user->userid,
                'fbtime' => TIME
            ];
            $feed = FeedBack::fillWithInit($data);
            // 校验失败会抛 422，走到这里一定是通过的
            $feed->toValidate();
            $feed->save();
            return ['msg' => '添加成功'];
        }
        else error(['error' => '错误的参数']);
    }

    public function Index():array
    {
        return [];
    }
}