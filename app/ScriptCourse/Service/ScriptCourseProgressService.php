<?php

namespace PHPEMS\App\ScriptCourse\Service;

use PHPEMS\App\ScriptCourse\Service\Model\Progress;
use Throwable;

/**
 * 脚本步骤进度与续播状态。
 *
 * 模块完成状态由课程/辅导模块维护；这里是插件自己的步骤记录，
 * scpstatus 只表示“已到达末步”，用于模块完成同步失败时对账。
 */
final class ScriptCourseProgressService
{
    public const MODE_FRESH = 'fresh';
    public const MODE_RESUME = 'resume';
    public const MODE_REVIEW = 'review';
    public const MODE_SYNC_PENDING = 'sync_pending';

    public static function find(
        string $passport,
        string $context,
        int $courseId,
        int $stageId,
        int $scriptId
    ): Progress {
        return Progress::findByScope($passport, $context, $courseId, $stageId, $scriptId);
    }

    /**
     * 合并插件步骤与模块完成状态，供播放器决定起播位置。
     *
     * @param array<string,mixed> $access
     * @return array<string,mixed>
     */
    public static function view(array $access, int $version, int $stepCount, string $passport): array
    {
        $row = self::find(
            $passport,
            (string)$access['context'],
            (int)$access['course']->courseid,
            (int)$access['stageId'],
            (int)$access['scriptId']
        );
        $moduleCompleted = (bool)($access['moduleCompleted'] ?? false);
        $versionChanged = $row->scpid && (int)$row->scpversion !== $version;
        $scriptStatus = $row->scpid && !$versionChanged ? (int)$row->scpstatus : 0;

        if ($moduleCompleted) {
            $mode = self::MODE_REVIEW;
        } elseif (!$row->scpid || $versionChanged) {
            $mode = self::MODE_FRESH;
        } elseif ($scriptStatus === 1) {
            $mode = self::MODE_SYNC_PENDING;
        } else {
            $mode = self::MODE_RESUME;
        }

        $stepIndex = 0;
        $stepId = '';
        $maxStepIndex = 0;
        $percent = 0;
        if (!$moduleCompleted && !$versionChanged && $row->scpid) {
            $stepIndex = max(0, min(max(0, $stepCount - 1), (int)$row->scpstepindex));
            $stepId = (string)$row->scpstepid;
            $maxStepIndex = max(0, min(max(0, $stepCount - 1), (int)$row->scpmaxstepindex));
            $percent = max(0, min(100, (int)$row->scppercent));
        }

        return [
            'mode' => $mode,
            'stepId' => $stepId,
            'stepIndex' => $stepIndex,
            'stepNo' => $stepIndex + 1,
            'stepCount' => $stepCount,
            'maxStepIndex' => $maxStepIndex,
            'percent' => $percent,
            'scriptStatus' => $scriptStatus,
            'moduleCompleted' => $moduleCompleted,
            'versionChanged' => $versionChanged,
            'version' => $version,
            'updatedAt' => (int)($row->scpupdatedat ?? 0),
        ];
    }

    /**
     * @param array<string,mixed> $access
     * @param array{stepId:string,stepIndex:int,total:int} $step
     * @return array<string,mixed>
     */
    public static function saveStep(
        array $access,
        string $passport,
        int $version,
        array $step,
        bool $completed
    ): array {
        ScriptCourseAccessService::assertCanTrack($access);
        $total = max(1, (int)$step['total']);
        $index = max(0, (int)$step['stepIndex']);
        if ($completed && $index < $total - 1) {
            throw new ScriptCourseException('只有最后一步才能标记完成', [], 400);
        }

        $context = (string)$access['context'];
        $courseId = (int)$access['course']->courseid;
        $stageId = (int)$access['stageId'];
        $scriptId = (int)$access['scriptId'];
        $row = self::find($passport, $context, $courseId, $stageId, $scriptId);
        $now = time();

        if (!$row->scpid) {
            $row = Progress::fillWithInit([
                'scppassport' => $passport,
                'scpcontext' => $context,
                'scpcourseid' => $courseId,
                'scpstageid' => $stageId,
                'scpscriptid' => $scriptId,
                'scpversion' => $version,
                'scpstepid' => '',
                'scpstepindex' => 0,
                'scpmaxstepindex' => 0,
                'scpstepcount' => $total,
                'scppercent' => 0,
                'scpstatus' => 0,
                'scpcreatedat' => $now,
                'scpupdatedat' => $now,
            ]);
            if ($row->toValidate() !== true) {
                throw new ScriptCourseException('学习进度初始化失败', [], 500);
            }
            if (!$row->save()) {
                throw new ScriptCourseException('学习进度初始化失败', [], 500);
            }
            $row = self::find($passport, $context, $courseId, $stageId, $scriptId);
        }

        if ((int)$row->scpversion !== $version) {
            // 重新发布后不允许旧版本的末步状态继续生效。
            $row->scpversion = $version;
            $row->scpstepid = '';
            $row->scpstepindex = 0;
            $row->scpmaxstepindex = 0;
            $row->scppercent = 0;
            $row->scpstatus = 0;
        }

        $row->scpstepid = (string)$step['stepId'];
        $row->scpstepindex = $index;
        $row->scpmaxstepindex = max((int)$row->scpmaxstepindex, $index);
        $row->scpstepcount = $total;
        $row->scppercent = (int)round(($row->scpmaxstepindex + 1) / $total * 100);
        if ($completed) {
            $row->scpstatus = 1;
        }
        $row->scpupdatedat = $now;
        if ($row->toValidate() !== true) {
            throw new ScriptCourseException('学习进度保存失败', [], 500);
        }
        // 重复上报同一位置时 update 可能返回 0 行；以无异常和校验通过为准。
        $row->save();

        return [
            'stepId' => (string)$row->scpstepid,
            'stepIndex' => (int)$row->scpstepindex,
            'stepCount' => (int)$row->scpstepcount,
            'maxStepIndex' => (int)$row->scpmaxstepindex,
            'percent' => (int)$row->scppercent,
            'scriptStatus' => (int)$row->scpstatus,
            'version' => (int)$row->scpversion,
            'updatedAt' => (int)$row->scpupdatedat,
        ];
    }

    /**
     * 模块完成接口校验：允许末步到达或已写入完成信号。
     */
    public static function canComplete(
        string $passport,
        string $context,
        int $courseId,
        int $stageId,
        int $scriptId,
        int $version,
        int $stepCount
    ): bool {
        $row = self::find($passport, $context, $courseId, $stageId, $scriptId);
        if (!$row->scpid || (int)$row->scpversion !== $version) {
            return false;
        }
        if ((int)$row->scpstatus === 1) {
            return true;
        }
        return $stepCount > 0 && (int)$row->scpstepindex >= $stepCount - 1;
    }

    public static function reset(
        string $passport,
        string $context,
        int $courseId,
        int $stageId,
        int $scriptId
    ): void {
        try {
            $row = self::find($passport, $context, $courseId, $stageId, $scriptId);
            if ($row->scpid) {
                $row->delete();
            }
        } catch (Throwable) {
            // 清理失败不阻断模块完成或重置流程。
        }
    }
}
