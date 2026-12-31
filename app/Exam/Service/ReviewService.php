<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\Review;
use PHPEMS\App\Exam\Service\Model\ReviewLog;
use PHPEMS\Lib\DataBase\QueryBuilder;

/**
 * 强化训练复习排期服务。
 *
 * 当前只覆盖单选、多选、不定项、判断等可机器判定的客观题，主观题不进队列。
 * 存量错题不回填：没有排期时只有「新答错」才建立排期，答对不创建。
 */
class ReviewService
{
    /**
     * 复习间隔（天），键为连续答对后的阶段，最多到 6。
     */
    private const INTERVALS = [
        1 => 1,
        2 => 2,
        3 => 4,
        4 => 7,
        5 => 15,
        6 => 30,
    ];

    /** 连续答对达到该阶段视为已掌握 */
    public const MASTERED_STAGE = 5;

    /** 题目字段清单，与练习页保持一致 */
    private const QUESTION_FIELDS = [
        'questionid', 'questiontype', 'question', 'questionselect', 'questionhtml',
        'questionanswer', 'questiondescribe', 'questionparent', 'questionisparent',
        'questionchildnumber', 'questionlevel',
    ];

    /**
     * 到期复习队列查询。
     */
    public static function dueQuery(int $userId, int $basicId): QueryBuilder
    {
        return Review::getQuery()
            ->select([
                'reviewid', 'reviewuserid', 'reviewbasicid', 'reviewpointid', 'reviewquestionid',
                'reviewstage', 'reviewnexttime', 'reviewstreak', 'reviewwrongcount',
                'reviewlastresult', 'reviewlasttime',
                ...self::QUESTION_FIELDS,
            ])
            ->leftJoin(Question::getTableName(), 'reviewquestionid', '=', 'questionid')
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId)
            ->where('reviewnexttime', '<=', TIME)
            ->orderBy('reviewnexttime', 'ASC')
            ->orderBy('reviewid', 'ASC');
    }

    /**
     * @return array{page:int, total:int, limit:int, data:array<int, array<string, mixed>>}
     */
    public static function dueRows(int $userId, int $basicId, int $limit = 0): array
    {
        $query = self::dueQuery($userId, $basicId);
        if ($limit > 0) {
            return $query->paginate(1, $limit);
        }
        $rows = $query->get();

        return ['page' => 1, 'total' => count($rows), 'limit' => 0, 'data' => $rows];
    }

    public static function dueCount(int $userId, int $basicId): int
    {
        return self::dueQuery($userId, $basicId)->count('reviewid');
    }

    /**
     * 复习记录查询。
     */
    public static function historyQuery(int $userId, int $basicId): QueryBuilder
    {
        return ReviewLog::getQuery()
            ->select([
                'reviewlogid', 'reviewloguserid', 'reviewlogbasicid', 'reviewlogpointid',
                'reviewlogquestionid', 'reviewlogresult', 'reviewlogstagebefore',
                'reviewlogstageafter', 'reviewlognexttime', 'reviewlogtime',
                ...self::QUESTION_FIELDS,
            ])
            ->leftJoin(Question::getTableName(), 'reviewlogquestionid', '=', 'questionid')
            ->where('reviewloguserid', $userId)
            ->where('reviewlogbasicid', $basicId)
            ->orderBy('reviewlogtime', 'DESC')
            ->orderBy('reviewlogid', 'DESC');
    }

    /**
     * @return array{page:int, total:int, limit:int, data:array<int, array<string, mixed>>}
     */
    public static function historyRows(int $userId, int $basicId, int $page = 1, int $limit = 20): array
    {
        return self::historyQuery($userId, $basicId)->paginate(max(1, $page), $limit);
    }

    /**
     * 记录一次练习或复习作答并推进排期。
     *
     * 无排期：答错建 stage 0、次日复习；答对不建（存量错题不回填）。
     * 有排期：答对 stage+1，答错归零并次日复习；达到 MASTERED_STAGE 后仍保留低频复习。
     */
    public static function recordAnswer(int $userId, int $basicId, int $pointId, int $questionId, bool $correct): void
    {
        if ($userId <= 0 || $basicId <= 0 || $pointId <= 0 || $questionId <= 0) {
            return;
        }

        $now = TIME;
        $row = Review::getQuery()
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId)
            ->where('reviewpointid', $pointId)
            ->where('reviewquestionid', $questionId)
            ->first();

        if (!$row) {
            if (!$correct) {
                Review::getQuery()->insert([
                    'reviewuserid' => $userId,
                    'reviewbasicid' => $basicId,
                    'reviewpointid' => $pointId,
                    'reviewquestionid' => $questionId,
                    'reviewstage' => 0,
                    'reviewnexttime' => $now + 86400,
                    'reviewstreak' => 0,
                    'reviewwrongcount' => 1,
                    'reviewlastresult' => 0,
                    'reviewfirsttime' => $now,
                    'reviewlasttime' => $now,
                    'reviewcreatetime' => $now,
                    'reviewupdatetime' => $now,
                ]);
            }

            return;
        }

        $stageBefore = intval($row['reviewstage'] ?? 0);
        $wrongBefore = intval($row['reviewwrongcount'] ?? 0);
        if ($correct) {
            $stageAfter = min(6, $stageBefore + 1);
            $days = self::INTERVALS[$stageAfter] ?? 1;
            $wrongAfter = $wrongBefore;
            $lastResult = 1;
        } else {
            $stageAfter = 0;
            $days = 1;
            $wrongAfter = $wrongBefore + 1;
            $lastResult = 0;
        }
        $nextTime = $now + $days * 86400;

        Review::getQuery()
            ->where('reviewid', intval($row['reviewid']))
            ->update([
                'reviewstage' => $stageAfter,
                'reviewnexttime' => $nextTime,
                'reviewstreak' => $correct ? intval($row['reviewstreak'] ?? 0) + 1 : 0,
                'reviewwrongcount' => $wrongAfter,
                'reviewlastresult' => $lastResult,
                'reviewlasttime' => $now,
                'reviewupdatetime' => $now,
            ]);

        ReviewLog::getQuery()->insert([
            'reviewloguserid' => $userId,
            'reviewlogbasicid' => $basicId,
            'reviewlogpointid' => $pointId,
            'reviewlogquestionid' => $questionId,
            'reviewlogresult' => $lastResult,
            'reviewlogstagebefore' => $stageBefore,
            'reviewlogstageafter' => $stageAfter,
            'reviewlognexttime' => $nextTime,
            'reviewlogtime' => $now,
        ]);
    }

    /**
     * 清空当前考场（或指定知识点）的复习排期与复习记录。
     *
     * @return array{reviews:int, logs:int}
     */
    public static function clear(int $userId, int $basicId, int $pointId = 0): array
    {
        $reviewQuery = Review::getQuery()
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId);
        $logQuery = ReviewLog::getQuery()
            ->where('reviewloguserid', $userId)
            ->where('reviewlogbasicid', $basicId);
        if ($pointId > 0) {
            $reviewQuery->where('reviewpointid', $pointId);
            $logQuery->where('reviewlogpointid', $pointId);
        }
        $reviews = $reviewQuery->count('reviewid');
        $logs = $logQuery->count('reviewlogid');
        $reviewQuery->delete();
        $logQuery->delete();

        return ['reviews' => $reviews, 'logs' => $logs];
    }

    /**
     * @param array<string, mixed> $review
     */
    public static function isMastered(array $review): bool
    {
        return intval($review['reviewstage'] ?? 0) >= self::MASTERED_STAGE;
    }

    public static function intervalDays(int $stage): int
    {
        return self::INTERVALS[$stage] ?? 1;
    }
}