<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Paper as MasterPaper;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\User\Service\TeacherScopeService;

class Paper extends MasterPaper
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    private function assertPaper(int $paperId): void
    {
        $paper = ExamPaper::find($paperId);
        if ((int)$paper->examid <= 0) error(['error' => '试卷不存在', 'code' => 404]);
        TeacherScopeService::assertExamSubject((int)$paper->examsubject);
    }

    public function All(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->subjectid ?? 0));
        return parent::All();
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $subjectId = (int)($this->request->subjectid ?? 0);
        if ($subjectId > 0) TeacherScopeService::assertExamSubject($subjectId);
        $query = ExamService::getPaperQueryWithSubject()->select(['examid', 'exam', 'examtotalscore', 'examsubject', 'examtype', 'examtime', 'subject']);
        if ($subjectId > 0) $query->where('examsubject', $subjectId);
        else $query->whereIn('examsubject', $ids ?: [0]);
        $search = $this->request->search;
        if($search) {
            if($search['keyword'] ?? false) $query->where('exam', 'like', '%' . $search['keyword'] . '%');
            if($search['subjectid'] ?? false) {
                TeacherScopeService::assertExamSubject((int)$search['subjectid']);
                $query->where('examsubject', $search['subjectid']);
            }
        }
        $data = $query->paginate($this->request->page ?? 1, $this->request->limit ?? 20);
        array_walk($data['data'], function (&$item) { $item['examtime'] = date('Y-m-d', (int)$item['examtime']); });
        return $data;
    }

    public function Paper(): array
    {
        $this->assertPaper((int)($this->request->paperid ?? 0));
        return parent::Paper();
    }

    public function Question(): array
    {
        $this->assertPaper((int)($this->request->paperid ?? 0));
        return parent::Question();
    }

    public function Export(): void
    {
        $this->assertPaper((int)($this->request->paperid ?? 0));
        parent::Export();
    }

    public function Add(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->examsubject ?? 0));
        return parent::Add();
    }

    public function Modify(): array
    {
        $this->assertPaper((int)($this->request->examid ?? 0));
        if ((int)($this->request->examsubject ?? 0) > 0) TeacherScopeService::assertExamSubject((int)$this->request->examsubject);
        return parent::Modify();
    }

    public function Delete(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) $this->assertPaper((int)$id);
        return parent::Delete();
    }
}
