<?php

namespace PHPEMS\Lib\Tpl;

use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\DI\DI;
use PHPEMS\Lib\Plugin\Module\ModulePathResolver;

class TplProvider
{
    public $tpl;

    private function __construct($tpl)
    {
        $this->tpl = $tpl;
    }
    public function render($tpl, $data = [])
    {
        $this->tpl->display($tpl, $data);
    }

    /**
     * 按当前路由解析模板目录。
     *
     * 目录大小写交给 ModulePathResolver 从文件系统匹配，避免 ucfirst() 猜错
     * CoursePlan 这类多词目录；解析失败时给空目录，由模板层抛"模板不存在"。
     */
    public static function Create():self
    {
        $route = DI(RequestInterface::class)->getRoute();
        $paths = ModulePathResolver::templatePaths(
            (string)($route[0] ?? ''),
            (string)($route[1] ?? '')
        );
        $config = $paths ?? [
            'template_dir' => PEPATH . '/storage/templates/empty/',
            'compile_dir' => PEPATH . '/storage/templates/empty/',
        ];
        $tpl = Tpl::getInstance($config);
        return new self($tpl);
    }
}