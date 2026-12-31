<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\History as MasterHistory;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\History as ExamHistory;
use PHPEMS\App\User\Service\TeacherScopeService;

class History extends MasterHistory
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return array_merge(parent::getRoutes(), ['review' => 'Review']);
    }

    public function Index(): array
    {
        $basicId = (int)($_GET['basicId'] ?? $this->request->basicId ?? 0);
        if ($basicId <= 0) {
            error(['error' => '缺少考场参数', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
        TeacherScopeService::assertExamBasic($basicId);
        $basic = Basic::find($basicId);
        if (!$basic->getRaw()) {
            error(['error' => '考场不存在', 'code' => 404]);
        }
        return [
            'tpl' => 'History',
            'data' => ['basic' => $basic->getRaw()],
        ];
    }

    public function Data(): array
    {
        TeacherScopeService::assertExamBasic((int)($this->request->basicId ?? 0));
        return parent::Data();
    }

    public function Detail(): array
    {
        $this->assertHistory((int)($this->request->ehId ?? 0));
        return parent::Detail();
    }

    public function Face(): array
    {
        $this->assertHistory((int)($this->request->ehId ?? 0));
        return parent::Face();
    }

    public function Log(): array
    {
        $this->assertHistory((int)($this->request->ehId ?? 0));
        return parent::Log();
    }

    public function Export(): void
    {
        TeacherScopeService::assertExamBasic((int)($this->request->basicId ?? 0));
        parent::Export();
    }

    public function Delete(): array
    {
        error(['error' => '教师端不允许撤销成绩', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    public function Review(): array
    {
        error(['error' => '教师端不提供阅卷详情页', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    private function assertHistory(int $ehId): void
    {
        if ($ehId <= 0) {
            error(['error' => '缺少成绩记录参数', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
        $history = ExamHistory::find($ehId);
        $raw = $history->getRaw();
        if (empty($raw['ehid'])) {
            error(['error' => '成绩记录不存在', 'code' => 404]);
        }
        TeacherScopeService::assertExamBasic((int)($raw['ehbasicid'] ?? 0));
    }
}
