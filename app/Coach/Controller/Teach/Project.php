<?php

namespace PHPEMS\App\Coach\Controller\Teach;

use PHPEMS\App\Coach\Controller\Master\Project as MasterProject;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\CoachProjectTeacherService;
use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachProject;

class Project extends MasterProject
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index', 'data' => 'Data', 'detail' => 'Detail',
            'stages' => 'Stages', 'savestage' => 'SaveStage', 'deletestage' => 'DeleteStage',
            'lessons' => 'Lessons', 'savelessons' => 'SaveLessons',
            'exam' => 'Exam', 'saveexam' => 'SaveExam', 'validate' => 'Validate', 'options' => 'Options',
        ];
    }

    public function Index(): array { return $this->Data(); }

    public function Data(): array
    {
        $ids = CoachProjectTeacherService::projectIds();
        if (!$ids) return ['items' => [], 'total' => 0, 'page' => 1, 'limit' => 20];
        $keyword = trim((string)($this->request->keyword ?? ''));
        $status = $this->request->status ?? '';
        $query = CoachProject::getQuery()->whereIn('cpid', $ids);
        if ($keyword !== '') $query->where('cpname', 'like', '%' . $keyword . '%');
        if ($status !== '' && $status !== null) $query->where('cpstatus', (int)$status);
        $total = (clone $query)->count();
        $page = max(1, (int)($this->request->page ?? 1));
        $limit = max(1, min(100, (int)($this->request->limit ?? 20)));
        $rows = $query->orderBy('cpid', 'DESC')->offset(($page - 1) * $limit)->limit($limit)->get();
        $items = [];
        foreach ($rows as $row) {
            $pid = (int)$row['cpid'];
            $items[] = [
                'id' => $pid, 'name' => (string)$row['cpname'], 'subjectid' => (int)$row['cpsubjectid'],
                'cover' => (string)$row['cpcover'], 'intro' => (string)$row['cpintro'], 'goal' => (string)$row['cpgoal'],
                'audience' => (string)$row['cpaudience'], 'days' => (int)$row['cpdays'], 'status' => (int)$row['cpstatus'],
                'stageCount' => count(CoachProjectService::stageList($pid)),
                'enrollCount' => (int)CoachEnrollment::getQuery()->where('ceprojectid', $pid)->count(),
                'teacherCount' => count(CoachProjectTeacherService::teacherIds($pid)),
                'createTime' => date('Y-m-d H:i', (int)$row['cpcreatetime']),
            ];
        }
        return ['items' => $items, 'total' => (int)$total, 'page' => $page, 'limit' => $limit];
    }

    public function Detail(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::Detail();
    }

    public function Stages(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::Stages();
    }

    public function SaveStage(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::SaveStage();
    }

    public function DeleteStage(): array
    {
        CoachProjectTeacherService::assertProject((int)($this->request->projectId ?? 0));
        return parent::DeleteStage();
    }

    public function Lessons(): array
    {
        CoachProjectTeacherService::assertStage((int)($this->request->stageId ?? 0));
        return parent::Lessons();
    }

    public function SaveLessons(): array
    {
        CoachProjectTeacherService::assertStage((int)($this->request->stageId ?? 0));
        return parent::SaveLessons();
    }

    public function Exam(): array
    {
        CoachProjectTeacherService::assertStage((int)($this->request->stageId ?? 0));
        return parent::Exam();
    }

    public function SaveExam(): array
    {
        CoachProjectTeacherService::assertStage((int)($this->request->stageId ?? 0));
        return parent::SaveExam();
    }

    public function Validate(): array
    {
        CoachProjectTeacherService::assertStage((int)($this->request->stageId ?? 0));
        return parent::Validate();
    }
}
