<?php

namespace PHPEMS\App\User\Service\Model;

use PHPEMS\Lib\Rules\Model;

/**
 * TeacherScope 模型：教师授权范围（课程科目 / 考试科目）。
 *
 * 表名: x2_user_teacher_scope
 *
 * @property int $utsid
 * @property int $utsuserid
 * @property string $utsscope
 * @property int $utssubjectid
 * @property int $utsoperatorid
 * @property int $utscreatetime
 */
class TeacherScope extends Model
{
    public const SCOPE_COURSE = 'course_subject';
    public const SCOPE_EXAM = 'exam_subject';

    protected static $dbName = 'mysql.default';
    protected static $dbTable = 'user_teacher_scope';
    protected static $primaryKeys = ['utsid'];

    protected static $defaultValues = [
        'utsuserid' => 0,
        'utsscope' => '',
        'utssubjectid' => 0,
        'utsoperatorid' => 0,
        'utscreatetime' => 0,
    ];

    /**
     * @return array{exam_subject:int[],course_subject:int[]}
     */
    public static function scopesForUser(int $userId): array
    {
        $rows = static::getQuery()
            ->select(['utsscope', 'utssubjectid'])
            ->where('utsuserid', $userId)
            ->get();

        $scopes = [
            self::SCOPE_EXAM => [],
            self::SCOPE_COURSE => [],
        ];
        foreach ($rows as $row) {
            $scope = (string)($row['utsscope'] ?? '');
            $subjectId = (int)($row['utssubjectid'] ?? 0);
            if ($subjectId > 0 && isset($scopes[$scope])) {
                $scopes[$scope][] = $subjectId;
            }
        }
        $scopes[self::SCOPE_EXAM] = array_values(array_unique($scopes[self::SCOPE_EXAM]));
        $scopes[self::SCOPE_COURSE] = array_values(array_unique($scopes[self::SCOPE_COURSE]));
        return $scopes;
    }

    /**
     * @return int[]
     */
    public static function scopeIds(int $userId, string $scope): array
    {
        if (!in_array($scope, [self::SCOPE_EXAM, self::SCOPE_COURSE], true)) {
            return [];
        }
        $rows = static::getQuery()
            ->select(['utssubjectid'])
            ->where('utsuserid', $userId)
            ->where('utsscope', $scope)
            ->get();
        return array_values(array_unique(array_map(
            static fn(array $row): int => (int)($row['utssubjectid'] ?? 0),
            $rows
        )));
    }

    public static function clearForUser(int $userId): int
    {
        return (int)static::getQuery()->where('utsuserid', $userId)->delete();
    }
}