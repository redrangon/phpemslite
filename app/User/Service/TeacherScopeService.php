<?php

namespace PHPEMS\App\User\Service;

use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\Exam\Service\Model\Subject as ExamSubject;
use PHPEMS\App\User\Service\Model\TeacherScope;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Auth\Auth;

/**
 * 教师授权范围服务：课程科目 / 考试科目维度。
 * 后台授权与后续教师门户共用同一份数据。
 */
final class TeacherScopeService
{
    /** @var array<int, array{exam_subject:int[],course_subject:int[]}> */
    private static array $cache = [];

    /**
     * @return array{exam_subject:int[],course_subject:int[]}
     */
    public static function forUser(?int $userId = null): array
    {
        $userId = self::resolveUserId($userId);
        if ($userId <= 0) {
            return [TeacherScope::SCOPE_EXAM => [], TeacherScope::SCOPE_COURSE => []];
        }
        if (!isset(self::$cache[$userId])) {
            self::$cache[$userId] = TeacherScope::scopesForUser($userId);
        }
        return self::$cache[$userId];
    }

    /**
     * @return int[]
     */
    public static function courseSubjectIds(?int $userId = null): array
    {
        return self::forUser($userId)[TeacherScope::SCOPE_COURSE];
    }

    /**
     * @return int[]
     */
    public static function examSubjectIds(?int $userId = null): array
    {
        return self::forUser($userId)[TeacherScope::SCOPE_EXAM];
    }

    public static function assertCourseSubject(int $csId, ?int $userId = null): void
    {
        if ($csId <= 0 || !in_array($csId, self::courseSubjectIds($userId), true)) {
            error(['error' => '无权访问该课程科目', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
        }
    }

    public static function assertExamSubject(int $subjectId, ?int $userId = null): void
    {
        if ($subjectId <= 0 || !in_array($subjectId, self::examSubjectIds($userId), true)) {
            error(['error' => '无权访问该考试科目', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
        }
    }

    public static function assertExamBasic(int $basicId, ?int $userId = null): void
    {
        if ($basicId <= 0) {
            error(['error' => '缺少考场参数', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
        $basic = \PHPEMS\App\Exam\Service\Model\Basic::find($basicId);
        if (!$basic || !$basic->basicid) {
            error(['error' => '考场不存在', 'code' => 404]);
        }
        self::assertExamSubject((int)$basic->basicsubjectid, $userId);
    }

    public static function assertExamSection(int $sectionId, ?int $userId = null): void
    {
        if ($sectionId <= 0) {
            error(['error' => '章节不存在', 'code' => 404]);
        }
        $raw = Section::find($sectionId)->getRaw();
        if (empty($raw['sectionid'])) {
            error(['error' => '章节不存在', 'code' => 404]);
        }
        self::assertExamSubject((int)($raw['sectionsubjectid'] ?? 0), $userId);
    }

    public static function assertExamPoint(int $pointId, ?int $userId = null): void
    {
        if ($pointId <= 0) {
            error(['error' => '知识点不存在', 'code' => 404]);
        }
        $raw = Point::find($pointId)->getRaw();
        if (empty($raw['pointid'])) {
            error(['error' => '知识点不存在', 'code' => 404]);
        }
        self::assertExamSection((int)($raw['pointsectionid'] ?? 0), $userId);
    }

    /**
     * 授权考试科目下的知识点 => 所属科目。
     *
     * @return array<int, int>
     */
    public static function examPointSubjectMap(?int $userId = null): array
    {
        $subjectIds = self::examSubjectIds($userId);
        if ($subjectIds === []) {
            return [];
        }
        $rows = ExamService::getPointQueryWithSection()
            ->select(['pointid', 'sectionsubjectid'])
            ->whereIn('sectionsubjectid', $subjectIds)
            ->get();
        $map = [];
        foreach ($rows as $row) {
            $pointId = (int)($row['pointid'] ?? 0);
            if ($pointId > 0) {
                $map[$pointId] = (int)($row['sectionsubjectid'] ?? 0);
            }
        }
        return $map;
    }

    public static function assertSubjectScope(string $scope, int $subjectId): void
    {
        $scope = self::normalizeScope($scope);
        if ($subjectId <= 0) {
            error(['error' => '缺少科目参数', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
        if ($scope === TeacherScope::SCOPE_COURSE) {
            self::assertCourseSubjectsExist([$subjectId]);
        } else {
            self::assertExamSubjectsExist([$subjectId]);
        }
    }

    /**
     * @return int[]
     */
    public static function teacherIdsForSubject(string $scope, int $subjectId): array
    {
        $scope = self::normalizeScope($scope);
        $rows = TeacherScope::getQuery()
            ->select(['utsuserid'])
            ->where('utsscope', $scope)
            ->where('utssubjectid', $subjectId)
            ->orderBy('utsuserid', 'ASC')
            ->get();
        return array_values(array_unique(array_map(
            static fn(array $row): int => (int)($row['utsuserid'] ?? 0),
            $rows
        )));
    }

    /**
     * 按科目覆盖教师授权，只影响当前科目。
     *
     * @param array<int, mixed> $userIds
     */
    public static function replaceSubjectTeachers(
        string $scope,
        int $subjectId,
        array $userIds,
        int $operatorId = 0
    ): void {
        $scope = self::normalizeScope($scope);
        self::assertSubjectScope($scope, $subjectId);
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

        TeacherScope::getDB()->transaction(function () use ($scope, $subjectId, $userIds, $operatorId): void {
            TeacherScope::getQuery()
                ->where('utsscope', $scope)
                ->where('utssubjectid', $subjectId)
                ->delete();
            foreach ($userIds as $userId) {
                TeacherScope::fillWithInit([
                    'utsuserid' => $userId,
                    'utsscope' => $scope,
                    'utssubjectid' => $subjectId,
                    'utsoperatorid' => $operatorId,
                    'utscreatetime' => time(),
                ])->save();
            }
        });

        self::$cache = [];
    }

    public static function clearSubject(string $scope, int $subjectId): void
    {
        $scope = self::normalizeScope($scope);
        self::assertSubjectScope($scope, $subjectId);
        TeacherScope::getQuery()
            ->where('utsscope', $scope)
            ->where('utssubjectid', $subjectId)
            ->delete();
        self::$cache = [];
    }

    /**
     * @param array<int, mixed> $subjectIds
     * @return array<int, int>
     */
    public static function teacherCounts(string $scope, array $subjectIds): array
    {
        $scope = self::normalizeScope($scope);
        $subjectIds = self::normalizeIds($subjectIds);
        if ($subjectIds === []) {
            return [];
        }
        $rows = TeacherScope::getQuery()
            ->select(['utssubjectid', 'utsuserid'])
            ->where('utsscope', $scope)
            ->whereIn('utssubjectid', $subjectIds)
            ->get();
        $counts = [];
        foreach ($rows as $row) {
            $subjectId = (int)($row['utssubjectid'] ?? 0);
            $userId = (int)($row['utsuserid'] ?? 0);
            if ($subjectId <= 0 || $userId <= 0) {
                continue;
            }
            $counts[$subjectId] = ($counts[$subjectId] ?? 0) + 1;
        }
        return $counts;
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

    /**
     * @param int[] $ids
     */
    private static function assertCourseSubjectsExist(array $ids): void
    {
        if ($ids === []) {
            return;
        }
        $rows = CourseSubject::getQuery()->select(['csid'])->whereIn('csid', $ids)->get();
        $existing = array_map(static fn(array $row): int => (int)($row['csid'] ?? 0), $rows);
        if (count($existing) !== count($ids)) {
            error(['error' => '存在无效的课程科目', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
    }

    /**
     * @param int[] $ids
     */
    private static function assertExamSubjectsExist(array $ids): void
    {
        if ($ids === []) {
            return;
        }
        $rows = ExamSubject::getQuery()->select(['subjectid'])->whereIn('subjectid', $ids)->get();
        $existing = array_map(static fn(array $row): int => (int)($row['subjectid'] ?? 0), $rows);
        if (count($existing) !== count($ids)) {
            error(['error' => '存在无效的考试科目', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
    }

    private static function normalizeScope(string $scope): string
    {
        if (!in_array($scope, [TeacherScope::SCOPE_COURSE, TeacherScope::SCOPE_EXAM], true)) {
            error(['error' => '无效的授权范围', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }
        return $scope;
    }

    private static function resolveUserId(?int $userId): int
    {
        if ($userId !== null && $userId > 0) {
            return $userId;
        }
        return (int)Auth::id();
    }
}