<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachProject;

/**
 * 辅导项目概览：为「辅导项目目录」和「我的辅导」生成同一套项目卡数据。
 */
final class CoachDashboardService
{
    /**
     * 全部上架项目。已报名项目也会保留在目录中，并带上当前用户的学习状态。
     *
     * @return array{projects:array<int,array<string,mixed>>,total:int,enrolledCount:int,availableCount:int}
     */
    public static function catalog(?string $passport): array
    {
        $rows = CoachProject::getQuery()
            ->where('cpstatus', 1)
            ->orderBy('cpid', 'DESC')
            ->get();
        $projects = [];
        $enrolledCount = 0;
        foreach ($rows as $row) {
            $enrollment = $passport ? CoachProgressService::findEnrollment($passport, (int)$row['cpid']) : null;
            $item = self::buildProject($row, $enrollment);
            if ($item['enrolled']) {
                $enrolledCount++;
            }
            $projects[] = $item;
        }
        $total = count($projects);
        return [
            'projects' => $projects,
            'total' => $total,
            'enrolledCount' => $enrolledCount,
            'availableCount' => $total - $enrolledCount,
        ];
    }

    /**
     * 当前用户已报名的项目，只展示仍然上架的项目。
     *
     * @return array{projects:array<int,array<string,mixed>>,total:int,activeCount:int,completedCount:int,passedStageCount:int}
     */
    public static function myProjects(string $passport): array
    {
        $rows = CoachEnrollment::getQuery()
            ->where('cepassport', $passport)
            ->where('cestatus', '>', 0)
            ->orderBy('ceid', 'DESC')
            ->get();
        $projects = [];
        $activeCount = 0;
        $completedCount = 0;
        $passedStageCount = 0;
        foreach ($rows as $row) {
            $project = CoachProject::find((int)($row['ceprojectid'] ?? 0));
            if (!$project->cpid || (int)$project->cpstatus !== 1) {
                continue;
            }
            $item = self::buildProject($project->getRaw(), new CoachEnrollment($row));
            if (!$item['enrolled']) {
                continue;
            }
            if ($item['completed']) {
                $completedCount++;
            } else {
                $activeCount++;
            }
            $passedStageCount += (int)$item['stagePassed'];
            $projects[] = $item;
        }
        return [
            'projects' => $projects,
            'total' => count($projects),
            'activeCount' => $activeCount,
            'completedCount' => $completedCount,
            'passedStageCount' => $passedStageCount,
        ];
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function buildProject(array $row, ?CoachEnrollment $enrollment): array
    {
        $projectId = (int)($row['cpid'] ?? 0);
        $stages = CoachProjectService::stageList($projectId, true);
        $progressMap = [];
        if ($enrollment?->ceid) {
            foreach (CoachProgressService::ensureStageProgress((int)$enrollment->ceid, $projectId) as $progress) {
                $progressMap[(int)$progress->cspstageid] = $progress;
            }
        }

        $stageTotal = count($stages);
        $passedStages = 0;
        $currentStage = null;
        foreach ($stages as $stage) {
            $progress = $progressMap[(int)$stage['csid']] ?? null;
            $status = (string)($progress?->cspstatus ?? CoachProgressService::STATUS_LOCKED);
            if ($status === CoachProgressService::STATUS_PASSED) {
                $passedStages++;
            }
            if ($currentStage === null && in_array($status, [
                CoachProgressService::STATUS_LEARNING,
                CoachProgressService::STATUS_EXAM_READY,
                CoachProgressService::STATUS_OVERDUE,
            ], true)) {
                $currentStage = ['stage' => $stage, 'progress' => $progress, 'status' => $status];
            }
        }
        if ($currentStage === null && $stages !== []) {
            $lastStage = end($stages);
            $currentStage = [
                'stage' => $lastStage,
                'progress' => $progressMap[(int)$lastStage['csid']] ?? null,
                'status' => (string)($progressMap[(int)$lastStage['csid']]?->cspstatus ?? CoachProgressService::STATUS_LOCKED),
            ];
        }

        $enrolled = (bool)($enrollment?->ceid);
        $completed = $enrolled && (
            (int)$enrollment->cestatus === 2
            || ($stageTotal > 0 && $passedStages >= $stageTotal)
        );
        $currentProgress = $currentStage['progress'] ?? null;

        return [
            'id' => $projectId,
            'name' => (string)($row['cpname'] ?? ''),
            'initial' => mb_substr((string)($row['cpname'] ?? ''), 0, 1),
            'subjectid' => (int)($row['cpsubjectid'] ?? 0),
            'cover' => (string)($row['cpcover'] ?? ''),
            'intro' => (string)($row['cpintro'] ?? ''),
            'goal' => (string)($row['cpgoal'] ?? ''),
            'audience' => (string)($row['cpaudience'] ?? ''),
            'days' => (int)($row['cpdays'] ?? 0),
            'enrolled' => $enrolled,
            'completed' => $completed,
            'stageStatus' => (string)($currentProgress?->cspstatus ?? ''),
            'stageStatusText' => $currentStage
                ? CoachProgressService::statusText((string)$currentStage['status'])
                : '',
            'stageId' => (int)($currentStage['stage']['csid'] ?? 0),
            'stageName' => (string)($currentStage['stage']['csname'] ?? ''),
            'stageTotal' => $stageTotal,
            'stagePassed' => $passedStages,
            'stageProgress' => $stageTotal > 0 ? (int)round($passedStages / $stageTotal * 100) : 0,
            'deadlineText' => (int)($currentProgress?->cspdeadline ?? 0) > 0
                ? date('Y-m-d', (int)$currentProgress->cspdeadline)
                : '',
        ];
    }
}