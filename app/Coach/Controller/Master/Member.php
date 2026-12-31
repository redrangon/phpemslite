<?php

namespace PHPEMS\App\Coach\Controller\Master;

use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Coach\Service\Model\CoachStageProgress;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 后台辅导学员：报名名单与阶段进度，可手工延期。
 */
class Member extends Controller implements ControllerInterface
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
            'stages' => 'Stages',
            'extend' => 'Extend',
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
        return ['msg' => '辅导学员'];
    }

    /**
     * 报名学员列表，可按项目与护照号过滤。
     */
    public function Data(): array
    {
        $projectId = (int)($this->request->projectId ?? 0);
        $passport = trim((string)($this->request->passport ?? ''));
        $status = $this->request->status ?? '';
        $query = CoachEnrollment::getQuery();
        if ($projectId > 0) {
            $query->where('ceprojectid', $projectId);
        }
        if ($passport !== '') {
            $query->where('cepassport', 'like', '%' . $passport . '%');
        }
        if ($status !== '' && $status !== null) {
            $query->where('cestatus', (int)$status);
        }
        $total = (clone $query)->count();
        $page = max(1, (int)($this->request->page ?? 1));
        $limit = max(1, min(100, (int)($this->request->limit ?? 20)));
        $rows = $query->orderBy('ceid', 'DESC')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();

        $items = [];
        $projectCache = [];
        foreach ($rows as $row) {
            $enrollId = (int)$row['ceid'];
            $pid = (int)$row['ceprojectid'];
            if (!isset($projectCache[$pid])) {
                $project = CoachProject::find($pid);
                $projectCache[$pid] = (string)$project->cpname;
            }
            $current = CoachProgressService::currentStageProgress($enrollId);
            $stageName = '';
            if ($current->cspid) {
                $stageName = (string)CoachStage::find((int)$current->cspstageid)->csname;
            }
            $items[] = [
                'id' => $enrollId,
                'passport' => (string)$row['cepassport'],
                'projectId' => $pid,
                'projectName' => $projectCache[$pid],
                'status' => (int)$row['cestatus'],
                'statusText' => match ((int)$row['cestatus']) {
                    1 => '学习中',
                    2 => '已完成',
                    default => '已取消',
                },
                'startText' => date('Y-m-d', (int)$row['cestarttime']),
                'endText' => (int)$row['ceendtime'] > 0 ? date('Y-m-d', (int)$row['ceendtime']) : '',
                'stageName' => $stageName,
                'stageStatusText' => $current->cspid
                    ? CoachProgressService::statusText((string)$current->cspstatus)
                    : '',
                'deadlineText' => (int)$current->cspdeadline > 0 ? date('Y-m-d H:i', (int)$current->cspdeadline) : '',
                'passCount' => (int)$current->csppasscount,
                'lessonCompleted' => (int)$current->csplessoncompleted,
                'lessonTotal' => (int)$current->csplessontotal,
            ];
        }
        return ['items' => $items, 'total' => (int)$total, 'page' => $page, 'limit' => $limit];
    }

    /**
     * 某条报名的全部阶段进度。
     */
    public function Stages(): array
    {
        $enrollId = (int)($this->request->enrollId ?? 0);
        $enrollment = CoachProgressService::findEnrollmentById($enrollId);
        if (!$enrollment->ceid) {
            error(['error' => '报名记录不存在', 'code' => 404, 'errcode' => 'exam.coach_enrollment_not_found']);
        }
        $items = [];
        foreach (CoachProgressService::stageProgressList($enrollId) as $progress) {
            $stage = CoachStage::find((int)$progress->cspstageid);
            $items[] = [
                'id' => (int)$progress->cspid,
                'stageId' => (int)$progress->cspstageid,
                'stageName' => (string)$stage->csname,
                'status' => (string)$progress->cspstatus,
                'statusText' => CoachProgressService::statusText((string)$progress->cspstatus),
                'lessonCompleted' => (int)$progress->csplessoncompleted,
                'lessonTotal' => (int)$progress->csplessontotal,
                'passCount' => (int)$progress->csppasscount,
                'attemptCount' => (int)$progress->cspattemptcount,
                'startedText' => (int)$progress->cspstartedat > 0 ? date('Y-m-d H:i', (int)$progress->cspstartedat) : '',
                'deadlineText' => (int)$progress->cspdeadline > 0 ? date('Y-m-d H:i', (int)$progress->cspdeadline) : '',
            ];
        }
        return ['items' => $items, 'total' => count($items)];
    }

    /**
     * 手工延期：按天延长阶段截止时间，并清除逾期状态。
     */
    public function Extend(): array
    {
        $stageProgressId = (int)($this->request->id ?? 0);
        $days = max(1, (int)($this->request->days ?? 1));
        $progress = CoachStageProgress::find($stageProgressId);
        if (!$progress->cspid) {
            error(['error' => '阶段进度不存在', 'code' => 404, 'errcode' => 'exam.coach_progress_not_found']);
        }
        // 只有进行中的阶段才需要延期：未解锁与已通过的阶段不动，否则会把锁定阶段错误解锁
        if (!in_array((string)$progress->cspstatus, [
            CoachProgressService::STATUS_LEARNING,
            CoachProgressService::STATUS_EXAM_READY,
            CoachProgressService::STATUS_OVERDUE,
        ], true)) {
            error(['error' => '当前阶段不在学习中，无需延期', 'code' => 409, 'errcode' => 'exam.coach_progress_not_extendable']);
        }
        $base = max(TIME, (int)$progress->cspdeadline);
        $progress->cspdeadline = $base + $days * 86400;
        $progress->cspupdatetime = TIME;
        if ((string)$progress->cspstatus === CoachProgressService::STATUS_OVERDUE) {
            $progress->cspstatus = CoachProgressService::STATUS_LEARNING;
        }
        if ($progress->toValidate() !== true || !$progress->save()) {
            error(['error' => '延期失败', 'code' => 500, 'errcode' => 'exam.coach_progress_save_failed']);
        }
        $enrollment = CoachProgressService::findEnrollmentById((int)$progress->cspenrollid);
        if ($enrollment->ceid) {
            CoachProgressService::refreshStage($enrollment, (int)$progress->cspstageid);
        }
        return ['deadline' => (int)$progress->cspdeadline, 'status' => (string)$progress->cspstatus];
    }
}