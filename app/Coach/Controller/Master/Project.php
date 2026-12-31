<?php

namespace PHPEMS\App\Coach\Controller\Master;

use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\CoachProjectTeacherService;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Course\Service\Model\Course;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\Exam\Service\Model\Subject;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 后台辅导项目管理：项目 / 阶段 / 课时编排 / 阶段考试配置。
 */
class Project extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'detail' => 'Detail',
            'teacherscope' => 'TeacherScope',
            'saveteachers' => 'SaveTeachers',
            'save' => 'Save',
            'delete' => 'Delete',
            'stages' => 'Stages',
            'savestage' => 'SaveStage',
            'deletestage' => 'DeleteStage',
            'lessons' => 'Lessons',
            'savelessons' => 'SaveLessons',
            'exam' => 'Exam',
            'saveexam' => 'SaveExam',
            'validate' => 'Validate',
            'options' => 'Options',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return ['msg' => '辅导项目管理'];
    }

    /**
     * 项目列表。
     */
    public function Data(): array
    {
        $keyword = trim((string)($this->request->keyword ?? ''));
        $status = $this->request->status ?? '';
        $query = CoachProject::getQuery();
        if ($keyword !== '') {
            $query->where('cpname', 'like', '%' . $keyword . '%');
        }
        if ($status !== '' && $status !== null) {
            $query->where('cpstatus', (int)$status);
        }
        $total = (clone $query)->count();
        $page = max(1, (int)($this->request->page ?? 1));
        $limit = max(1, min(100, (int)($this->request->limit ?? 20)));
        $rows = $query->orderBy('cpid', 'DESC')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $projectIds = array_map(static fn(array $r): int => (int)$r['cpid'], $rows);
        $teacherCounts = CoachProjectTeacherService::teacherCounts($projectIds);

        $items = [];
        foreach ($rows as $row) {
            $projectId = (int)$row['cpid'];
            $stages = CoachProjectService::stageList($projectId);
            $items[] = [
                'id' => $projectId,
                'name' => (string)$row['cpname'],
                'subjectid' => (int)$row['cpsubjectid'],
                'cover' => (string)$row['cpcover'],
                'intro' => (string)$row['cpintro'],
                'goal' => (string)$row['cpgoal'],
                'audience' => (string)$row['cpaudience'],
                'days' => (int)$row['cpdays'],
                'status' => (int)$row['cpstatus'],
                'stageCount' => count($stages),
                'enrollCount' => (int)CoachEnrollment::getQuery()->where('ceprojectid', $projectId)->count(),
                'teacherCount' => (int)($teacherCounts[$projectId] ?? 0),
                'createTime' => date('Y-m-d H:i', (int)$row['cpcreatetime']),
            ];
        }
        return ['items' => $items, 'total' => (int)$total, 'page' => $page, 'limit' => $limit];
    }

    /**
     * 单个项目详情（二级页页头用）。
     */
    public function Detail(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        $row = CoachProjectService::findProject($projectId);
        if ((int)$row->cpid <= 0) {
            error(['error' => '项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        $stages = CoachProjectService::stageList($projectId);
        return [
            'id' => $projectId,
            'name' => (string)$row->cpname,
            'subjectid' => (int)$row->cpsubjectid,
            'intro' => (string)$row->cpintro,
            'days' => (int)$row->cpdays,
            'status' => (int)$row->cpstatus,
            'stageCount' => count($stages),
            'enrollCount' => (int)CoachEnrollment::getQuery()->where('ceprojectid', $projectId)->count(),
        ];
    }

    public function Save(): array
    {
        try {
            $project = CoachProjectService::saveProject(
                (int)($this->request->id ?? 0),
                [
                    'name' => $this->request->name ?? '',
                    'subjectid' => $this->request->subjectid ?? 0,
                    'cover' => $this->request->cover ?? '',
                    'intro' => $this->request->intro ?? '',
                    'goal' => $this->request->goal ?? '',
                    'audience' => $this->request->audience ?? '',
                    'days' => $this->request->days ?? 0,
                    'status' => $this->request->status ?? 0,
                ]
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 422, 'errcode' => 'exam.coach_project_invalid']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 500, 'errcode' => 'exam.coach_project_save_failed']);
        }
        return ['id' => (int)$project->cpid];
    }

    public function Delete(): array
    {
        try {
            CoachProjectService::deleteProject((int)($this->request->id ?? 0));
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 409, 'errcode' => 'exam.coach_project_in_use']);
        }
        return ['msg' => '删除成功'];
    }

    /**
     * 项目的阶段列表（含课时数与考试配置摘要）。
     */
    public function Stages(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        if (!CoachProjectService::findProject($projectId)->cpid) {
            error(['error' => '项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        $items = [];
        foreach (CoachProjectService::stageList($projectId) as $stage) {
            $stageId = (int)$stage['csid'];
            $exam = CoachProjectService::stageExam($stageId);
            $lessons = CoachProjectService::stageLessons($stageId, false);
            $items[] = [
                'id' => $stageId,
                'name' => (string)$stage['csname'],
                'goal' => (string)$stage['csgoal'],
                'sequence' => (int)$stage['cssequence'],
                'days' => (int)$stage['csdays'],
                'allowOverdue' => (int)$stage['csallowoverdue'] === 1,
                'status' => (int)$stage['csstatus'],
                'lessonCount' => count($lessons),
                'requiredCount' => count(array_filter($lessons, static fn(array $row): bool => (int)$row['cslrequired'] === 1)),
                'examReady' => (bool)$exam->cseid,
                'paperId' => (int)$exam->csepaperid,
                'subjectId' => (int)$exam->csesubjectid,
                'errors' => CoachProjectService::validateStage($stageId),
            ];
        }
        return ['items' => $items, 'total' => count($items)];
    }

    public function SaveStage(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        try {
            $stage = CoachProjectService::saveStage(
                (int)($this->request->id ?? 0),
                $projectId,
                [
                    'name' => $this->request->name ?? '',
                    'goal' => $this->request->goal ?? '',
                    'sequence' => $this->request->sequence ?? 0,
                    'days' => $this->request->days ?? 1,
                    'allowoverdue' => $this->request->allowoverdue ?? 0,
                    'status' => $this->request->status ?? 1,
                ]
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 422, 'errcode' => 'exam.coach_stage_invalid']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 500, 'errcode' => 'exam.coach_stage_save_failed']);
        }
        return ['id' => (int)$stage->csid];
    }

    public function DeleteStage(): array
    {
        try {
            CoachProjectService::deleteStage(
                (int)($this->request->id ?? 0),
                (int)($this->request->projectId ?? 0)
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 409, 'errcode' => 'exam.coach_stage_in_use']);
        }
        return ['msg' => '删除成功'];
    }

    /**
     * 阶段课时编排（含停用的课时，后台需要看到全部）。
     */
    public function Lessons(): array
    {
        $stageId = (int)($this->request->stageId ?? 0);
        if (!CoachProjectService::findStage($stageId)->csid) {
            error(['error' => '阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        $items = [];
        foreach (CoachProjectService::stageLessons($stageId, false) as $row) {
            $items[] = [
                'id' => (int)$row['cslid'],
                'courseid' => (int)$row['cslcourseid'],
                'title' => (string)$row['coursetitle'],
                'module' => (string)$row['coursemodule'],
                'subject' => (string)$row['subject'],
                'sequence' => (int)$row['cslsequence'],
                'required' => (int)$row['cslrequired'] === 1,
                'duration' => (int)$row['csltime'],
                'status' => (int)$row['cslstatus'],
            ];
        }
        return ['items' => $items, 'total' => count($items)];
    }

    public function SaveLessons(): array
    {
        $stageId = (int)($this->request->stageId ?? 0);
        $lessons = $this->request->lessons ?? [];
        if (!is_array($lessons)) {
            $lessons = [];
        }
        try {
            CoachProjectService::saveStageLessons($stageId, $lessons);
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 422, 'errcode' => 'exam.coach_lesson_invalid']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 500, 'errcode' => 'exam.coach_lesson_save_failed']);
        }
        return ['msg' => '保存成功'];
    }

    /**
     * 阶段考试配置。
     */
    public function Exam(): array
    {
        $stageId = (int)($this->request->stageId ?? 0);
        if (!CoachProjectService::findStage($stageId)->csid) {
            error(['error' => '阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        $exam = CoachProjectService::stageExam($stageId);
        return [
            'stageId' => $stageId,
            'subjectId' => (int)$exam->csesubjectid,
            'paperId' => (int)$exam->csepaperid,
            'pointset' => CoachProjectService::stagePointSet($stageId),
            'pointVersion' => (int)$exam->csepointversion,
            'requiredPass' => (int)$exam->cserequiredpass > 0 ? (int)$exam->cserequiredpass : 2,
            'maxAttempts' => (int)$exam->csemaxattempts,
            'cooldown' => (int)$exam->csecooldown,
            'status' => (int)$exam->csestatus,
        ];
    }

    public function SaveExam(): array
    {
        $stageId = (int)($this->request->stageId ?? 0);
        try {
            $exam = CoachProjectService::saveStageExam($stageId, [
                'subjectid' => $this->request->subjectId ?? 0,
                'paperid' => $this->request->paperId ?? 0,
                'pointset' => $this->request->pointset ?? [],
                'pointversion' => $this->request->pointVersion ?? 1,
                'requiredpass' => $this->request->requiredPass ?? 2,
                'maxattempts' => $this->request->maxAttempts ?? 0,
                'cooldown' => $this->request->cooldown ?? 0,
                'status' => $this->request->status ?? 1,
            ]);
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 422, 'errcode' => 'exam.coach_exam_invalid']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 500, 'errcode' => 'exam.coach_exam_save_failed']);
        }
        return ['id' => (int)$exam->cseid];
    }

    /**
     * 发布前校验：返回错误清单，空数组表示通过。
     */
    public function Validate(): array
    {
        $stageId = (int)($this->request->stageId ?? 0);
        if (!CoachProjectService::findStage($stageId)->csid) {
            error(['error' => '阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        $errors = CoachProjectService::validateStage($stageId);
        return ['ok' => $errors === [], 'errors' => $errors];
    }

    /**
     * 下拉数据：考试科目、课程科目、课程、试卷、知识点。
     */
    public function Options(): array
    {
        $subjectType = (string)($this->request->type ?? '');
        $subjectId = (int)($this->request->subjectId ?? 0);
        $keyword = trim((string)($this->request->keyword ?? ''));

        if ($subjectType === 'examSubject') {
            $rows = Subject::getQuery()->orderBy('subjectid', 'ASC')->get();
            return ['items' => array_map(static fn(array $row): array => [
                'id' => (int)$row['subjectid'],
                'name' => (string)$row['subject'],
            ], $rows)];
        }
        if ($subjectType === 'courseSubject') {
            $rows = CourseSubject::getQuery()->orderBy('csid', 'ASC')->get();
            return ['items' => array_map(static fn(array $row): array => [
                'id' => (int)$row['csid'],
                'name' => (string)$row['cstitle'],
            ], $rows)];
        }
        if ($subjectType === 'course') {
            $query = Course::getQuery();
            if ($keyword !== '') {
                $query->where('coursetitle', 'like', '%' . $keyword . '%');
            }
            $rows = $query->orderBy('courseid', 'DESC')->limit(50)->get();
            return ['items' => array_map(static fn(array $row): array => [
                'id' => (int)$row['courseid'],
                'name' => (string)$row['coursetitle'],
                'module' => (string)$row['coursemodule'],
            ], $rows)];
        }
        if ($subjectType === 'paper') {
            $query = ExamPaper::getQuery();
            if ($subjectId > 0) {
                $query->where('examsubject', $subjectId);
            }
            $rows = $query->orderBy('examid', 'DESC')->limit(100)->get();
            return ['items' => array_map(static fn(array $row): array => [
                'id' => (int)$row['examid'],
                'name' => (string)$row['exam'],
                'subjectId' => (int)$row['examsubject'],
            ], $rows)];
        }
        if ($subjectType === 'point') {
            if ($subjectId <= 0) {
                return ['items' => []];
            }
            $sectionIds = Section::getQuery()
                ->select(['sectionid'])
                ->where('sectionsubjectid', $subjectId)
                ->get();
            $ids = array_map(static fn(array $row): int => (int)$row['sectionid'], $sectionIds);
            if ($ids === []) {
                return ['items' => []];
            }
            $rows = Point::getQuery()
                ->select(['pointid', 'point', 'pointsectionid'])
                ->whereIn('pointsectionid', $ids)
                ->orderBy('pointid', 'ASC')
                ->get();
            return ['items' => array_map(static fn(array $row): array => [
                'id' => (int)$row['pointid'],
                'name' => (string)$row['point'],
                'sectionId' => (int)$row['pointsectionid'],
            ], $rows)];
        }
        error(['error' => '参数错误', 'errcode' => 'exam.coach_option_type_invalid']);
    }
    /**
     * 项目已授权的负责教师。
     */
    public function TeacherScope(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        if ($projectId <= 0 || (int)CoachProjectService::findProject($projectId)->cpid <= 0) {
            error(['error' => '辅导项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        return [
            'projectId' => $projectId,
            'userIds' => CoachProjectTeacherService::teacherIds($projectId),
        ];
    }

    /**
     * 覆盖保存项目负责教师。
     */
    public function SaveTeachers(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        $userIds = $this->request->userIds ?? [];
        if (!is_array($userIds)) {
            $userIds = [];
        }
        CoachProjectTeacherService::replace($projectId, $userIds, (int)Auth::id());
        return ['msg' => '授权已保存'];
    }
}