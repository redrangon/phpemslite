<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Price as MasterPrice;
use PHPEMS\App\User\Service\TeacherScopeService;

/**
 * 教师端考场价格：只读。
 * 教师可以查看授权考场下已配置的价格，新增/修改/删除仍只在后台。
 */
class Price extends MasterPrice
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data'];
    }

    public function Data(): array
    {
        TeacherScopeService::assertExamBasic((int)($this->request->basicId ?? 0));
        return parent::Data();
    }

    public function Add(): array
    {
        error(['error' => '教师端不允许添加价格', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    public function Modify(): array
    {
        error(['error' => '教师端不允许修改价格', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    public function Delete(): array
    {
        error(['error' => '教师端不允许删除价格', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }
}