<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Subject as MasterSubject;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\Subject as SubjectModel;
use PHPEMS\App\User\Service\TeacherScopeService;

class Subject extends MasterSubject
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'all' => 'All', 'data' => 'Data', 'subject' => 'Subject', 'refresh' => 'RefreshCache'];
    }

    public function All(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $rows = SubjectModel::getQuery()->select(['subjectid', 'subject'])->whereIn('subjectid', $ids ?: [0])->orderBy('subjectid', 'DESC')->get();
        $out = [];
        foreach ($rows as $row) $out[$row['subjectid']] = $row['subject'];
        return $out;
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $query = SubjectModel::getQuery()->orderBy('subjectid', 'DESC');
        $query->whereIn('subjectid', $ids ?: [0]);
        $page = $this->request->page ?? 1;
        $limit = $this->request->limit ?? 20;
        $search = $this->request->search;
        if($search && ($search['keyword'] ?? false)) $query->where('subject', 'like', '%' . $search['keyword'] . '%');
        $data = $query->paginate($page, $limit);
        array_walk($data['data'], function (&$item) {
            $item['subjectsetting'] = json_decode($item['subjectsetting'], true) ?? [];
            $item['questionnumber'] = ExamService::getSubjectQuestionNumber($item['subjectid']);
            $item['papernumber'] = ExamService::getSubjectPaperNumber($item['subjectid']);
        });
        return $data;
    }

    public function Subject(): array
    {
        TeacherScopeService::assertExamSubject((int)($this->request->subjectid ?? 0));
        return parent::subject();
    }

    public function RefreshCache(): array
    {
        $ids = $this->request->ids ?? [];
        if (!is_array($ids)) $ids = [$ids];
        foreach ($ids as $id) TeacherScopeService::assertExamSubject((int)$id);
        return parent::RefreshCache();
    }
}
