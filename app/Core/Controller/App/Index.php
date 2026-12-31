<?php

namespace PHPEMS\App\Core\Controller\App;

use PHPEMS\App\Core\Service\Model\App;
use PHPEMS\Lib\Core\ErrorPage;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use PHPEMS\Lib\Utils\Office\Xlsx\Reader;
use PHPEMS\Lib\Utils\Office\Xlsx\Writer;

class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Tpl'];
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

    public function Index(): array
    {
        $mainJs = vite();
        if (!$mainJs) {
            // 前端构建产物缺失时给出可执行的提示，避免白屏
            ErrorPage::render(500, [
                'message' => '前端资源未找到，请在项目根目录执行 npm run build 后刷新页面',
                'public' => true,
                'forceHtml' => true,
            ]);
        }

        return [
            'tpl' => 'Index',
            'data' => [
                'mainJs' => $mainJs
            ]
        ];
    }
}