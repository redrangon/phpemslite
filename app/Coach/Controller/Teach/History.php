<?php

namespace PHPEMS\App\Coach\Controller\Teach;

use PHPEMS\App\Coach\Controller\Master\History as MasterHistory;
use PHPEMS\App\Coach\Service\CoachProjectTeacherService;

class History extends MasterHistory
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data', 'result' => 'Result', 'review' => 'Review'];
    }

    public function Index(): array { return ['msg' => '辅导成绩']; }

    public function Data(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::Data();
    }

    public function Result(): array
    {
        CoachProjectTeacherService::assertHistory((int)($this->request->cehId ?? 0));
        return parent::Result();
    }

    public function Review(): array
    {
        CoachProjectTeacherService::assertHistory((int)($this->request->cehId ?? 0));
        return parent::Review();
    }
}
