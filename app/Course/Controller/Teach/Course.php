<?php

namespace PHPEMS\App\Course\Controller\Teach;

use PHPEMS\App\Course\Controller\Master\Course as MasterCourse;
use PHPEMS\App\Course\Service\Model\Course as CourseModel;
use PHPEMS\App\User\Service\TeacherScopeService;

class Course extends MasterCourse
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    public function Index(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csid ?? 0));
        return parent::Index();
    }

    public function Data(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csid ?? 0));
        return parent::Data();
    }

    public function All(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->csid ?? 0));
        return parent::All();
    }

    public function Add(): array
    {
        TeacherScopeService::assertCourseSubject((int)($this->request->coursecsid ?? 0));
        return parent::Add();
    }

    public function Modify(): array
    {
        $row = CourseModel::find((int)($this->request->courseid ?? 0));
        if ((int)$row->courseid <= 0) error(['error' => '记录不存在', 'code' => 404]);
        TeacherScopeService::assertCourseSubject((int)$row->coursecsid);
        if ((int)($this->request->coursecsid ?? 0) > 0) {
            TeacherScopeService::assertCourseSubject((int)$this->request->coursecsid);
        }
        return parent::Modify();
    }

    public function Delete(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) {
            $row = CourseModel::find((int)$id);
            if ((int)$row->courseid > 0) TeacherScopeService::assertCourseSubject((int)$row->coursecsid);
        }
        return parent::Delete();
    }
}
