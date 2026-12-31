<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Member as MasterMember;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\User\Service\TeacherScopeService;

class Member extends MasterMember
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    public function Index(): array
    {
        $basicId = (int)($_GET['basicId'] ?? 0);
        if ($basicId <= 0) {
            error(['error' => '缺少考场参数', 'code' => 422]);
        }
        TeacherScopeService::assertExamBasic($basicId);

        return [
            'tpl' => 'Member',
            'data' => [
                'basic' => Basic::find($basicId)->getRaw() ?? [],
            ],
        ];
    }

    public function Data(): array
    {
        TeacherScopeService::assertExamBasic((int)($this->request->basicId ?? 0));
        return parent::Data();
    }

    public function Add(): array
    {
        error(['error' => '教师端不允许新增考场人员', 'code' => 403]);
    }

    public function Modify(): array
    {
        error(['error' => '教师端不允许修改考场人员', 'code' => 403]);
    }

    public function Delete(): array
    {
        error(['error' => '教师端不允许删除考场人员', 'code' => 403]);
    }

    public function AddByPassport(): array
    {
        error(['error' => '教师端不允许添加考场人员', 'code' => 403]);
    }

    public function RefreshNumber(): array
    {
        error(['error' => '教师端不允许刷新考场人数', 'code' => 403]);
    }

    public function Import(): array
    {
        error(['error' => '教师端不允许导入考场人员', 'code' => 403]);
    }
}
