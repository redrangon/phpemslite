<?php

namespace PHPEMS\App\Core\Controller\Teach;

use PHPEMS\App\Coach\Service\CoachProjectTeacherService;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\Exam\Service\Model\Subject as ExamSubject;
use PHPEMS\App\User\Service\TeacherScopeService;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data'];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    public function Index(): array
    {
        return $this->Data();
    }

    public function Data(): array
    {
        $courseIds = TeacherScopeService::courseSubjectIds();
        $examIds = TeacherScopeService::examSubjectIds();
        $projectIds = CoachProjectTeacherService::projectIds();
        $courses = $courseIds ? CourseSubject::getQuery()->whereIn('csid', $courseIds)->get() : [];
        $exams = $examIds ? ExamSubject::getQuery()->whereIn('subjectid', $examIds)->get() : [];
        $projects = $projectIds ? CoachProject::getQuery()->whereIn('cpid', $projectIds)->get() : [];
        return [
            'counts' => ['course' => count($courses), 'exam' => count($exams), 'coach' => count($projects)],
            'courses' => array_map(static fn(array $r): array => ['id' => (int)$r['csid'], 'title' => (string)$r['cstitle']], $courses),
            'exams' => array_map(static fn(array $r): array => ['id' => (int)$r['subjectid'], 'title' => (string)$r['subject']], $exams),
            'coaches' => array_map(static fn(array $r): array => ['id' => (int)$r['cpid'], 'title' => (string)$r['cpname']], $projects),
        ];
    }
}
