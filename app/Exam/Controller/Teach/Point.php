<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Point as MasterPoint;
use PHPEMS\App\Exam\Service\Model\Point as PointModel;
use PHPEMS\App\Exam\Service\Model\Section as SectionModel;
use PHPEMS\App\User\Service\TeacherScopeService;

class Point extends MasterPoint
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    private function assertBySection(int $sectionId): void
    {
        $section = SectionModel::find($sectionId);
        if ((int)$section->sectionid <= 0) error(['error' => '章节不存在', 'code' => 404]);
        TeacherScopeService::assertExamSubject((int)$section->sectionsubjectid);
    }

    public function All(): array
    {
        $subjectId = (int)($this->request->subjectid ?? 0);
        if ($subjectId > 0) TeacherScopeService::assertExamSubject($subjectId);
        $sectionIds = $this->request->sectionid ?? null;
        if ($sectionIds) foreach ((array)$sectionIds as $sid) $this->assertBySection((int)$sid);
        if (!$subjectId && !$sectionIds) error(['error' => '缺少参数', 'code' => 422]);
        return parent::All();
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $sectionId = (int)($this->request->sectionid ?? 0);
        if ($sectionId > 0) $this->assertBySection($sectionId);
        $query = PointModel::getQuery()->orderBy('pointsequence', 'DESC')->orderBy('pointid', 'DESC');
        if ($sectionId > 0) $query->where('pointsectionid', $sectionId);
        else $query->whereIn('pointsectionid', array_column(SectionModel::getQuery()->select(['sectionid'])->whereIn('sectionsubjectid', $ids ?: [0])->get(), 'sectionid') ?: [0]);
        return $query->paginate($this->request->page ?? 1, $this->request->limit ?? 20);
    }

    public function Add(): array
    {
        $this->assertBySection((int)($this->request->pointsectionid ?? 0));
        return parent::Add();
    }

    public function Modify(): array
    {
        $row = PointModel::find((int)($this->request->pointid ?? 0));
        if ((int)$row->pointid <= 0) error(['error' => '记录不存在', 'code' => 404]);
        $this->assertBySection((int)$row->pointsectionid);
        if ((int)($this->request->pointsectionid ?? 0) > 0) $this->assertBySection((int)$this->request->pointsectionid);
        return parent::Modify();
    }

    public function Delete(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) {
            $row = PointModel::find((int)$id);
            if ((int)$row->pointid > 0) $this->assertBySection((int)$row->pointsectionid);
        }
        return parent::Delete();
    }

    public function RefreshCache(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) {
            $row = PointModel::find((int)$id);
            if ((int)$row->pointid > 0) $this->assertBySection((int)$row->pointsectionid);
        }
        return parent::RefreshCache();
    }
}
