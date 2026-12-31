<?php

namespace PHPEMS\App\Course\Controller\Teach;

use PHPEMS\App\Course\Controller\Master\Member as MasterMember;
use PHPEMS\App\User\Service\TeacherScopeService;

class Member extends MasterMember
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data', 'stats' => 'Stats', 'progress' => 'Progress', 'refresh' => 'RefreshNumber'];
    }

    public function Index(): array { return ['msg' => '课程学员']; }

    public function Data(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csId ?? 0));
        return parent::Data();
    }

    public function Stats(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csId ?? 0));
        return parent::Stats();
    }

    public function Progress(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csId ?? 0));
        return parent::Progress();
    }

    public function RefreshNumber(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csId ?? 0));
        return parent::RefreshNumber();
    }
}
