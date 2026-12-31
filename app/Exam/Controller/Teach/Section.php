<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Section as MasterSection;
use PHPEMS\App\Exam\Service\Model\Section as SectionModel;
use PHPEMS\App\User\Service\TeacherScopeService;

class Section extends MasterSection
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    public function All(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->subjectid ?? 0));
        return parent::All();
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $subjectId = (int)($this->request->subjectid ?? 0);
        if ($subjectId > 0) {
            TeacherScopeService::assertExamSubject($subjectId);
        } else {
            $this->request->subjectid = 0;
        }
        $query = SectionModel::getQuery()->orderBy('sectionid', 'DESC');
        if ($subjectId > 0) $query->where('sectionsubjectid', $subjectId);
        else $query->whereIn('sectionsubjectid', $ids ?: [0]);
        $search = $this->request->search;
        if($search && ($search['keyword'] ?? false)) $query->where('section', 'like', '%' . $search['keyword'] . '%');
        return $query->paginate($this->request->page ?? 1, $this->request->limit ?? 20);
    }

    public function Index(): array
    {
        $row = SectionModel::find((int)($this->request->sectionid ?? 0));
        if ((int)$row->sectionid <= 0) error(['error' => '记录不存在', 'code' => 404]);
        TeacherScopeService::assertExamSubject((int)$row->sectionsubjectid);
        return parent::Index();
    }

    public function Add(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->sectionsubjectid ?? 0));
        return parent::Add();
    }

    public function Modify(): array
    {
        $row = SectionModel::find((int)($this->request->sectionid ?? 0));
        if ((int)$row->sectionid <= 0) error(['error' => '记录不存在', 'code' => 404]);
        TeacherScopeService::assertExamSubject((int)$row->sectionsubjectid);
        return parent::Modify();
    }

    public function Delete(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) {
            $row = SectionModel::find((int)$id);
            if ((int)$row->sectionid > 0) TeacherScopeService::assertExamSubject((int)$row->sectionsubjectid);
        }
        return parent::Delete();
    }

    public function Export(): void
    {
        TeacherScopeService::assertExamSubject((int)($this->request->subjectId ?? 0));
        parent::Export();
    }

    public function Import(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->subjectId ?? 0));
        return parent::Import();
    }

    public function RefreshCache(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) {
            $row = SectionModel::find((int)$id);
            if ((int)$row->sectionid > 0) TeacherScopeService::assertExamSubject((int)$row->sectionsubjectid);
        }
        return parent::RefreshCache();
    }
}
