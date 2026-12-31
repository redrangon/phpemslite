<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachLessonProgress;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Coach\Service\Model\CoachStageExam;
use PHPEMS\App\Coach\Service\Model\CoachStageLesson;
use PHPEMS\App\Coach\Service\Model\CoachStageProgress;

/**
 * 阶段学习进度：报名初始化、课时完成、阶段状态重算。
 *
 * 计划内完成度只读 coach_lesson_progress；辅导进度与原课程 CourseLog 完全隔离。
 */
final class CoachProgressService
{
    public const STATUS_LOCKED = 'locked';
    public const STATUS_LEARNING = 'learning';
    public const STATUS_EXAM_READY = 'exam_ready';
    public const STATUS_PASSED = 'passed';
    public const STATUS_OVERDUE = 'overdue';

    /**
     * 阶段状态的中文文案。项目目录、我的辅导、阶段页和播放页共用，避免多套文案漂移。
     */
    public static function statusText(string $status): string
    {
        return match ($status) {
            self::STATUS_LEARNING => '学习中',
            self::STATUS_EXAM_READY => '可考试',
            self::STATUS_PASSED => '已通过',
            self::STATUS_OVERDUE => '已逾期',
            default => '未解锁',
        };
    }

    public static function findEnrollment(string $passport, int $projectId): CoachEnrollment
    {
        $row = CoachEnrollment::getQuery()
            ->where('ceprojectid', $projectId)
            ->where('cepassport', $passport)
            ->first();
        return new CoachEnrollment($row ?? []);
    }

    public static function findEnrollmentById(int $enrollId): CoachEnrollment
    {
        return CoachEnrollment::find($enrollId);
    }

    /**
     * 报名并初始化全部阶段。首阶段 learning，其余 locked。
     * 报名前已学过的课时不继承，计划内课时进度全部从 0 开始。
     *
     * @return array{enrollment:CoachEnrollment,stages:array<int,CoachStageProgress>}
     */
    public static function enroll(string $passport, int $userId, int $projectId, ?int $now = null): array
    {
        $now ??= TIME;
        return CoachEnrollment::getDB()->transaction(function () use ($passport, $userId, $projectId, $now) {
            $exists = self::findEnrollment($passport, $projectId);
            if ($exists->ceid) {
                // 老数据可能只有报名行、没有阶段进度行，补齐后再返回，
                // 否则课时页/阶段页会一直报「阶段进度不存在」
                return [
                    'enrollment' => $exists,
                    'stages' => self::ensureStageProgress((int)$exists->ceid, $projectId, $now),
                ];
            }

            $project = CoachProjectService::findProject($projectId);
            if (!$project->cpid) {
                throw new \InvalidArgumentException('项目不存在');
            }

            $enrollment = CoachEnrollment::fillWithInit([
                'ceprojectid' => $projectId,
                'cepassport' => $passport,
                'ceuserid' => $userId,
                'ceprojectversion' => (int)$project->cpversion,
                'cestarttime' => $now,
                'ceendtime' => 0,
                'cestatus' => 1,
                'cecreatetime' => $now,
                'ceupdatetime' => $now,
            ]);
            if ($enrollment->toValidate() !== true || !$enrollment->save()) {
                throw new \RuntimeException('报名失败，请重试');
            }

            $progress = self::initStageProgress((int)$enrollment->ceid, $projectId, $now);

            return ['enrollment' => $enrollment, 'stages' => $progress];
        });
    }

    /**
     * 保证报名记录拥有完整的阶段进度行。
     *
     * 报名与阶段进度本应在 enroll() 同一事务里建好，历史数据里存在「有报名、没进度」的
     * 半截记录，会让课时页直接报「阶段进度不存在」。这里只补缺失的阶段行，
     * 已有行一律不动（不重置学习状态、不重算截止时间）。
     *
     * @return array<int,CoachStageProgress>
     */
    public static function ensureStageProgress(int $enrollId, int $projectId, ?int $now = null): array
    {
        $existing = self::stageProgressList($enrollId);
        if ($existing !== []) {
            return $existing;
        }
        return CoachStageProgress::getDB()->transaction(
            static fn(): array => self::initStageProgress($enrollId, $projectId, $now ?? TIME)
        );
    }

    /**
     * 按项目阶段顺序建阶段进度：第一个阶段 learning，其余 locked。
     *
     * @return array<int,CoachStageProgress>
     */
    private static function initStageProgress(int $enrollId, int $projectId, int $now): array
    {
        $progress = [];
        $first = true;
        foreach (CoachProjectService::stageList($projectId, true) as $stage) {
            $days = max(1, (int)$stage['csdays']);
            $startedAt = $first ? $now : 0;
            $deadline = $first ? $now + $days * 86400 : 0;
            $row = CoachStageProgress::fillWithInit([
                'cspenrollid' => $enrollId,
                'cspstageid' => (int)$stage['csid'],
                'csplessoncompleted' => 0,
                'csplessontotal' => self::requiredLessonCount((int)$stage['csid']),
                'csppasscount' => 0,
                'cspattemptcount' => 0,
                'cspstatus' => $first ? self::STATUS_LEARNING : self::STATUS_LOCKED,
                'cspstartedat' => $startedAt,
                'cspdeadline' => $deadline,
                'csppassedat' => 0,
                'cspupdatetime' => $now,
            ]);
            if ($row->toValidate() !== true || !$row->save()) {
                throw new \RuntimeException('阶段进度初始化失败');
            }
            self::initLessonProgress($enrollId, (int)$stage['csid'], $now);
            $progress[] = $row;
            $first = false;
        }
        return $progress;
    }

    /**
     * @return array<int,CoachStageProgress>
     */
    public static function stageProgressList(int $enrollId): array
    {
        $rows = CoachStageProgress::getQuery()
            ->where('cspenrollid', $enrollId)
            ->orderBy('cspid', 'ASC')
            ->get();
        return array_map(static fn(array $row): CoachStageProgress => new CoachStageProgress($row), $rows);
    }

    public static function findStageProgress(int $enrollId, int $stageId): CoachStageProgress
    {
        $row = CoachStageProgress::getQuery()
            ->where('cspenrollid', $enrollId)
            ->where('cspstageid', $stageId)
            ->first();
        return new CoachStageProgress($row ?? []);
    }

    /**
     * 当前阶段：优先取 learning/exam_ready/overdue，找不到则取最后一个阶段。
     */
    public static function currentStageProgress(int $enrollId): CoachStageProgress
    {
        $row = CoachStageProgress::getQuery()
            ->where('cspenrollid', $enrollId)
            ->whereIn('cspstatus', [self::STATUS_LEARNING, self::STATUS_EXAM_READY, self::STATUS_OVERDUE])
            ->orderBy('cspid', 'ASC')
            ->first();
        if ($row) {
            return new CoachStageProgress($row);
        }
        $row = CoachStageProgress::getQuery()
            ->where('cspenrollid', $enrollId)
            ->orderBy('cspid', 'DESC')
            ->first();
        return new CoachStageProgress($row ?? []);
    }

    /**
     * 计划内完成一节课时，只更新辅导课时进度。
     */
    public static function completeLesson(int $enrollId, int $stageId, int $courseId, ?int $now = null): CoachStageProgress
    {
        $now ??= TIME;
        $progress = self::findStageProgress($enrollId, $stageId);
        if (!$progress->cspid) {
            throw new \InvalidArgumentException('阶段未解锁');
        }
        if ((string)$progress->cspstatus === self::STATUS_LOCKED || (string)$progress->cspstatus === self::STATUS_PASSED) {
            throw new \InvalidArgumentException('当前阶段不可学习');
        }
        if ((string)$progress->cspstatus === self::STATUS_OVERDUE && !self::stageAllowsOverdue($stageId)) {
            throw new \InvalidArgumentException('阶段已逾期，请联系管理员延期');
        }

        $lesson = CoachStageLesson::getQuery()
            ->where('cslstageid', $stageId)
            ->where('cslcourseid', $courseId)
            ->first();
        if (!$lesson) {
            throw new \InvalidArgumentException('课时不在当前阶段');
        }

        $enrollment = self::findEnrollmentById($enrollId);
        if (!$enrollment->ceid) {
            throw new \InvalidArgumentException('报名不存在');
        }

        return CoachLessonProgress::getDB()->transaction(function () use ($enrollment, $lesson, $stageId, $now) {
            $row = CoachLessonProgress::getQuery()
                ->where('clspenrollid', (int)$enrollment->ceid)
                ->where('clspstageid', $stageId)
                ->where('clspcourseid', (int)$lesson['cslcourseid'])
                ->first();
            if (!$row) {
                $model = CoachLessonProgress::fillWithInit([
                    'clspenrollid' => (int)$enrollment->ceid,
                    'clspstageid' => $stageId,
                    'clspcourseid' => (int)$lesson['cslcourseid'],
                    'clspstatus' => 0,
                    'clspprogress' => 0,
                    'clspfinishtime' => 0,
                    'clspcourselogid' => 0,
                    'clspcreatetime' => $now,
                    'clspupdatetime' => $now,
                ]);
                if ($model->toValidate() !== true || !$model->save()) {
                    throw new \RuntimeException('课时进度初始化失败');
                }
                $row = $model->getRaw();
            }

            if ((int)($row['clspstatus'] ?? 0) === 1) {
                return self::refreshStage($enrollment, $stageId, $now);
            }

            $model = CoachLessonProgress::find((int)$row['clspid']);
            $model->clspstatus = 1;
            $model->clspprogress = 100;
            $model->clspfinishtime = $now;
            $model->clspupdatetime = $now;
            if (!$model->save()) {
                throw new \RuntimeException('课时完成状态写入失败');
            }

            return self::refreshStage($enrollment, $stageId, $now);
        });
    }

    /**
     * 重算阶段完成数、状态和截止状态；通过次数由考试回写后调用。
     */
    public static function refreshStage(CoachEnrollment $enrollment, int $stageId, ?int $now = null): CoachStageProgress
    {
        $now ??= TIME;
        $progress = self::findStageProgress((int)$enrollment->ceid, $stageId);
        if (!$progress->cspid) {
            throw new \InvalidArgumentException('阶段进度不存在');
        }

        $stage = CoachStage::find($stageId);
        if (!$stage->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }

        $requiredTotal = self::requiredLessonCount($stageId);
        $requiredIds = self::requiredCourseIds($stageId);
        $requiredDone = 0;
        if ($requiredIds !== []) {
            $requiredDone = CoachLessonProgress::getQuery()
                ->where('clspenrollid', (int)$enrollment->ceid)
                ->where('clspstageid', $stageId)
                ->where('clspstatus', 1)
                ->whereIn('clspcourseid', $requiredIds)
                ->count();
        }

        $exam = CoachStageExam::getQuery()->where('csestageid', $stageId)->first();
        $requiredPass = max(1, (int)($exam['cserequiredpass'] ?? 2));

        $status = (string)$progress->cspstatus;
        $passedAt = (int)$progress->csppassedat;
        if ((int)$progress->csppasscount >= $requiredPass) {
            $status = self::STATUS_PASSED;
            $passedAt = $passedAt > 0 ? $passedAt : $now;
        } elseif ($status === self::STATUS_PASSED) {
            // 历史已通过阶段不因截止时间回退。
            $status = self::STATUS_PASSED;
        } elseif ((int)$progress->cspdeadline > 0 && $now > (int)$progress->cspdeadline) {
            $status = self::STATUS_OVERDUE;
        } elseif ($requiredDone >= $requiredTotal) {
            $status = self::STATUS_EXAM_READY;
        } else {
            $status = self::STATUS_LEARNING;
        }

        $progress->csplessoncompleted = $requiredDone;
        $progress->csplessontotal = $requiredTotal;
        $progress->cspstatus = $status;
        $progress->csppassedat = $passedAt;
        $progress->cspupdatetime = $now;
        if ($progress->toValidate() !== true) {
            throw new \RuntimeException('阶段状态校验失败');
        }
        // 状态未变化时 update 影响行数为 0，save 返回 false 并不代表失败
        $progress->save();

        if ($status === self::STATUS_PASSED) {
            self::unlockNextStage($enrollment, $stageId, $now);
        }

        return $progress;
    }

    /**
     * 上一阶段通过后，下一阶段才开始计时。
     */
    public static function unlockNextStage(CoachEnrollment $enrollment, int $stageId, ?int $now = null): ?CoachStageProgress
    {
        $now ??= TIME;
        $stages = CoachProjectService::stageList((int)$enrollment->ceprojectid, true);
        $index = null;
        foreach ($stages as $i => $stage) {
            if ((int)$stage['csid'] === $stageId) {
                $index = $i;
                break;
            }
        }
        if ($index === null || !isset($stages[$index + 1])) {
            $enrollment->cestatus = 2;
            $enrollment->ceendtime = $now;
            $enrollment->ceupdatetime = $now;
            $enrollment->save();
            return null;
        }

        $next = $stages[$index + 1];
        $nextProgress = self::findStageProgress((int)$enrollment->ceid, (int)$next['csid']);
        if ($nextProgress->cspid && (string)$nextProgress->cspstatus !== self::STATUS_LOCKED) {
            return $nextProgress;
        }

        $days = max(1, (int)$next['csdays']);
        $nextProgress->cspstartedat = $now;
        $nextProgress->cspdeadline = $now + $days * 86400;
        $nextProgress->cspstatus = self::STATUS_LEARNING;
        $nextProgress->cspupdatetime = $now;
        $nextProgress->save();
        return $nextProgress;
    }

    public static function requiredLessonCount(int $stageId): int
    {
        return CoachStageLesson::getQuery()
            ->where('cslstageid', $stageId)
            ->where('cslrequired', 1)
            ->where('cslstatus', 1)
            ->count();
    }

    /**
     * @return array<int,int>
     */
    public static function requiredCourseIds(int $stageId): array
    {
        $rows = CoachStageLesson::getQuery()
            ->select(['cslcourseid'])
            ->where('cslstageid', $stageId)
            ->where('cslrequired', 1)
            ->where('cslstatus', 1)
            ->get();
        return array_map(static fn(array $row): int => (int)$row['cslcourseid'], $rows);
    }

    public static function stageAllowsOverdue(int $stageId): bool
    {
        $stage = CoachStage::find($stageId);
        return (int)$stage->csallowoverdue === 1;
    }

    private static function initLessonProgress(int $enrollId, int $stageId, int $now): void
    {
        $lessons = CoachStageLesson::getQuery()
            ->where('cslstageid', $stageId)
            ->where('cslstatus', 1)
            ->get();
        foreach ($lessons as $lesson) {
            $row = CoachLessonProgress::fillWithInit([
                'clspenrollid' => $enrollId,
                'clspstageid' => $stageId,
                'clspcourseid' => (int)$lesson['cslcourseid'],
                'clspstatus' => 0,
                'clspprogress' => 0,
                'clspfinishtime' => 0,
                'clspcourselogid' => 0,
                'clspcreatetime' => $now,
                'clspupdatetime' => $now,
            ]);
            $row->toValidate();
            $row->save();
        }
    }
}