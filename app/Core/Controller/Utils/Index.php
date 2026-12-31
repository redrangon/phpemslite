<?php

namespace PHPEMS\App\Core\Controller\Utils;

use PHPEMS\App\Core\Service\Model\App;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

use PHPEMS\Lib\Utils\Captcha;
use PHPEMS\Lib\Utils\Messenger\MessengerProvider;

class Index extends Controller implements ControllerInterface
{
    static public function getRoutes():array
    {
        return [
            'captcha' => 'Captcha',
            'send' => 'SendMessage',
        ];
    }

    static public function withFlows($action = 'index'):array
    {
        return ['Json'];
    }

    static public function withOutFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action]??[];
    }

    public function SendMessage():array
    {
        $to = $this->request->email??null;
        $message = [
            'subject' => '',
            'content' => '',
        ];
        // 失败由 sendMessage 抛 ApiException，这里只有成功一种出口
        MessengerProvider::sendMessage($to,$message);
        return [];
    }

    public function captcha():array
    {
        $captcha = new Captcha();
        $image = $captcha->create();
        $id = $captcha->getId();
        return ['id' => $id, 'image' => $image];
    }

    public function index(): array
    {
        return [];
    }
}