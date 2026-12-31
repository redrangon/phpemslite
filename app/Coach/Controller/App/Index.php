<?php

namespace PHPEMS\App\Coach\Controller\App;

use PHPEMS\App\Coach\Service\CoachDashboardService;
use PHPEMS\App\Coach\Service\CoachExamService;
use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端辅导项目：目录、我的辅导、项目详情、报名。
 */
class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Json'];

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'mine' => 'Mine',
            'detail' => 'Detail',
            'enroll' => 'Enroll',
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
        $user = $this->request->getUser();
        return CoachDashboardService::catalog((string)($user?->userpassport ?? ''));
    }

    public function Mine(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        return CoachDashboardService::myProjects((string)$user->userpassport);
    }

    /**
     * 项目详情：阶段列表带学习状态，已报名时附当前阶段与进度。
     */
    public function Detail(): array
    {
        $user = $this->request->getUser();
        $projectId = (int)($this->request->projectId ?? 0);
        $project = CoachProjectService::findProject($projectId);
        if (!$project->cpid) {
            error(['error' => '辅导项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        $passport = (string)($user?->userpassport ?? '');
        $enrollment = $passport !== '' ? CoachProgressService::findEnrollment($passport, $projectId) : null;
        $enrolled = (bool)($enrollment?->ceid);

        $progressMap = [];
        if ($enrolled) {
            foreach (CoachProgressService::ensureStageProgress((int)$enrollment->ceid, $projectId) as $progress) {
                $progressMap[(int)$progress->cspstageid] = $progress;
            }
        }

        $stages = [];
        $passedStages = 0;
        $currentStageId = 0;
        foreach (CoachProjectService::stageList($projectId, true) as $stage) {
            $progress = $progressMap[(int)$stage['csid']] ?? null;
            $status = (string)($progress?->cspstatus ?? CoachProgressService::STATUS_LOCKED);
            if ($status === CoachProgressService::STATUS_PASSED) {
                $passedStages++;
            }
            if ($currentStageId === 0 && in_array($status, [
                CoachProgressService::STATUS_LEARNING,
                CoachProgressService::STATUS_EXAM_READY,
                CoachProgressService::STATUS_OVERDUE,
            ], true)) {
                $currentStageId = (int)$stage['csid'];
            }
            $exam = CoachProjectService::stageExam((int)$stage['csid']);
            $paperMeta = ['passMark' => 0.0, 'totalTime' => 0, 'totalScore' => 0];
            if ((int)$exam->csepaperid > 0) {
                try {
                    $paperMeta = CoachExamService::paperInfo((int)$exam->csepaperid);
                } catch (\InvalidArgumentException) {
                    $paperMeta = ['passMark' => 0.0, 'totalTime' => 0, 'totalScore' => 0];
                }
            }
            $stages[] = [
                'id' => (int)$stage['csid'],
                'name' => (string)$stage['csname'],
                'goal' => (string)$stage['csgoal'],
                'sequence' => (int)$stage['cssequence'],
                'days' => (int)$stage['csdays'],
                'allowOverdue' => (int)$stage['csallowoverdue'] === 1,
                'status' => $status,
                'statusText' => CoachProgressService::statusText($status),
                'deadline' => (int)($progress?->cspdeadline ?? 0),
                'deadlineText' => (int)($progress?->cspdeadline ?? 0) > 0 ? date('Y-m-d H:i', (int)$progress->cspdeadline) : '',
                'lessonCompleted' => (int)($progress?->csplessoncompleted ?? 0),
                'lessonTotal' => (int)($progress?->csplessontotal ?? CoachProgressService::requiredLessonCount((int)$stage['csid'])),
                'passCount' => (int)($progress?->csppasscount ?? 0),
                'attemptCount' => (int)($progress?->cspattemptcount ?? 0),
                'requiredPass' => (int)$exam->cserequiredpass > 0 ? (int)$exam->cserequiredpass : 2,
                'maxAttempts' => (int)$exam->csemaxattempts,
                'hasExam' => (bool)$exam->cseid,
                'passMark' => (float)$paperMeta['passMark'],
                'duration' => (int)$paperMeta['totalTime'],
                'totalScore' => (int)$paperMeta['totalScore'],
            ];
        }

        $stageTotal = count($stages);
        return [
            'project' => [
                'id' => (int)$project->cpid,
                'name' => (string)$project->cpname,
                'subjectid' => (int)$project->cpsubjectid,
                'cover' => (string)$project->cpcover,
                'intro' => (string)$project->cpintro,
                'goal' => (string)$project->cpgoal,
                'audience' => (string)$project->cpaudience,
                'days' => (int)$project->cpdays,
            ],
            'stages' => $stages,
            'stageTotal' => $stageTotal,
            'stagePassed' => $passedStages,
            'stageProgress' => $stageTotal > 0 ? (int)round($passedStages / $stageTotal * 100) : 0,
            'enrolled' => $enrolled,
            'enrollId' => (int)($enrollment?->ceid ?? 0),
            'enrollStatus' => (int)($enrollment?->cestatus ?? 0),
            'currentStageId' => $currentStageId,
            'completed' => $enrolled && $stageTotal > 0 && $passedStages >= $stageTotal,
            'historyCount' => $enrolled
                ? CoachExamHistory::getQuery()->where('cehenrollid', (int)$enrollment->ceid)->count()
                : 0,
        ];
    }

    public function Enroll(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $projectId = (int)($this->request->projectId ?? 0);
        $project = CoachProjectService::findProject($projectId);
        if (!$project->cpid || (int)$project->cpstatus !== 1) {
            error(['error' => '辅导项目不存在或已下架', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        try {
            $result = CoachProgressService::enroll((string)$user->userpassport, (int)$user->userid, $projectId);
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'errcode' => 'exam.coach_enroll_failed']);
        }
        return [
            'enrollId' => (int)$result['enrollment']->ceid,
            'stageCount' => count($result['stages']),
        ];
    }
}