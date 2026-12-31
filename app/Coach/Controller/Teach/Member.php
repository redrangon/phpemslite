<?php

namespace PHPEMS\App\Coach\Controller\Teach;

use PHPEMS\App\Coach\Controller\Master\Member as MasterMember;
use PHPEMS\App\Coach\Service\CoachProjectTeacherService;
use PHPEMS\App\Coach\Service\Model\CoachEnrollment;

class Member extends MasterMember
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data', 'stages' => 'Stages'];
    }

    public function Index(): array { return ['msg' => '辅导学员']; }

    public function Data(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::Data();
    }

    public function Stages(): array
    {
        $enrollment = CoachEnrollment::find((int)($this->request->enrollId ?? 0));
        if ((int)$enrollment->ceid <= 0) {
            error(['error' => '报名记录不存在', 'code' => 404, 'errcode' => 'exam.coach_enrollment_not_found']);
        }
        CoachProjectTeacherService::assertProject((int)$enrollment->ceprojectid);
        return parent::Stages();
    }
}
