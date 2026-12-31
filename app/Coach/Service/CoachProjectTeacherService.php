<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Coach\Service\Model\CoachProjectTeacher;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Auth\Auth;

/**
 * 辅导项目级教师授权与访问范围。
 * 后台授权本阶段接入；assert* 预留给后续教师门户。
 */
final class CoachProjectTeacherService
{
    /** @var array<int, int[]> */
    private static array $projectTeacherCache = [];

    /** @var array<int, int[]> */
    private static array $userProjectCache = [];

    /**
     * @return int[]
     */
    public static function teacherIds(int $projectId): array
    {
        if ($projectId <= 0) {
            return [];
        }
        if (!isset(self::$projectTeacherCache[$projectId])) {
            $rows = CoachProjectTeacher::getQuery()
                ->select(['cptuserid'])
                ->where('cptprojectid', $projectId)
                ->orderBy('cptuserid', 'ASC')
                ->get();
            self::$projectTeacherCache[$projectId] = array_values(array_unique(array_map(
                static fn(array $row): int => (int)($row['cptuserid'] ?? 0),
                $rows
            )));
        }
        return self::$projectTeacherCache[$projectId];
    }

    /**
     * @param array<int, mixed> $projectIds
     * @return array<int, int>
     */
    public static function teacherCounts(array $projectIds): array
    {
        $projectIds = self::normalizeIds($projectIds);
        if ($projectIds === []) {
            return [];
        }
        $rows = CoachProjectTeacher::getQuery()
            ->select(['cptprojectid'])
            ->whereIn('cptprojectid', $projectIds)
            ->get();
        $counts = [];
        foreach ($rows as $row) {
            $projectId = (int)($row['cptprojectid'] ?? 0);
            if ($projectId > 0) {
                $counts[$projectId] = ($counts[$projectId] ?? 0) + 1;
            }
        }
        return $counts;
    }

    /**
     * 当前教师可访问的项目；不传用户时取登录用户。
     *
     * @return int[]
     */
    public static function projectIds(?int $userId = null): array
    {
        $userId = self::resolveUserId($userId);
        if ($userId <= 0) {
            return [];
        }
        if (!isset(self::$userProjectCache[$userId])) {
            $rows = CoachProjectTeacher::getQuery()
                ->select(['cptprojectid'])
                ->where('cptuserid', $userId)
                ->orderBy('cptprojectid', 'DESC')
                ->get();
            self::$userProjectCache[$userId] = array_values(array_unique(array_map(
                static fn(array $row): int => (int)($row['cptprojectid'] ?? 0),
                $rows
            )));
        }
        return self::$userProjectCache[$userId];
    }

    public static function isAssigned(int $projectId, ?int $userId = null): bool
    {
        if ($projectId <= 0) {
            return false;
        }
        return in_array($projectId, self::projectIds($userId), true);
    }

    public static function assertProject(int $projectId, ?int $userId = null): void
    {
        if ($projectId <= 0 || (int)CoachProject::find($projectId)->cpid <= 0) {
            error(['error' => '辅导项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        if (!self::isAssigned($projectId, $userId)) {
            error(['error' => '无权管理该辅导项目', 'code' => 403, 'errcode' => 'exam.coach_project_forbidden']);
        }
    }

    public static function assertStage(int $stageId, ?int $userId = null): void
    {
        $stage = CoachStage::find($stageId);
        if ((int)$stage->csid <= 0) {
            error(['error' => '辅导阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        self::assertProject((int)$stage->csprojectid, $userId);
    }

    public static function assertHistory(int $historyId, ?int $userId = null): void
    {
        $history = CoachExamHistory::find($historyId);
        if ((int)$history->cehid <= 0) {
            error(['error' => '辅导成绩记录不存在', 'code' => 404, 'errcode' => 'exam.coach_history_not_found']);
        }
        self::assertStage((int)$history->cehstageid, $userId);
    }

    /**
     * 覆盖保存一个项目的负责教师；空数组表示清空。
     *
     * @param array<int, mixed> $userIds
     */
    public static function replace(int $projectId, array $userIds, int $operatorId = 0): void
    {
        if ($projectId <= 0 || (int)CoachProject::find($projectId)->cpid <= 0) {
            error(['error' => '辅导项目不存在', 'code' => 404, 'errcode' => 'exam.coach_project_not_found']);
        }
        $userIds = self::normalizeIds($userIds);
        if ($userIds !== []) {
            $teachers = User::getQuery()
                ->select(['userid'])
                ->whereIn('userid', $userIds)
                ->where('usergroupid', User::GROUP_TEACHER)
                ->get();
            $validIds = array_map(static fn(array $row): int => (int)($row['userid'] ?? 0), $teachers);
            if (count($validIds) !== count($userIds)) {
                error(['error' => '存在无效的教师账号', 'code' => 422, 'errcode' => 'user.teacher_scope_user_invalid']);
            }
        }

        CoachProjectTeacher::getDB()->transaction(function () use ($projectId, $userIds, $operatorId): void {
            CoachProjectTeacher::getQuery()
                ->where('cptprojectid', $projectId)
                ->delete();
            foreach ($userIds as $userId) {
                CoachProjectTeacher::fillWithInit([
                    'cptprojectid' => $projectId,
                    'cptuserid' => $userId,
                    'cptoperatorid' => $operatorId,
                    'cptcreatetime' => time(),
                ])->save();
            }
        });

        unset(self::$projectTeacherCache[$projectId]);
        foreach ($userIds as $userId) {
            unset(self::$userProjectCache[$userId]);
        }
    }

    public static function clearProject(int $projectId): void
    {
        if ($projectId <= 0) {
            return;
        }
        $userIds = self::teacherIds($projectId);
        CoachProjectTeacher::getQuery()->where('cptprojectid', $projectId)->delete();
        unset(self::$projectTeacherCache[$projectId]);
        foreach ($userIds as $userId) {
            unset(self::$userProjectCache[$userId]);
        }
    }

    /**
     * @param array<int, mixed> $ids
     * @return int[]
     */
    private static function normalizeIds(array $ids): array
    {
        $values = array_map(static fn($id): int => (int)$id, $ids);
        return array_values(array_unique(array_filter($values, static fn(int $id): bool => $id > 0)));
    }

    private static function resolveUserId(?int $userId = null): int
    {
        if ($userId !== null && $userId > 0) {
            return $userId;
        }
        return (int)Auth::id();
    }
}