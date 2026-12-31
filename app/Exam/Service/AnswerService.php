<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Service\Model\Answer;
use PHPEMS\App\Exam\Service\Model\Exercise as ExerciseModel;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\Lib\DataBase\QueryBuilder;
use Throwable;

/**
 * 练习答题记录服务。
 *
 * 一条记录对应「用户 + 考场 + 知识点 + 题目」，重复作答只累加次数，
 * 不追加流水，兼顾断点续做、统计和错题查询。
 */
class AnswerService
{
    /**
     * 写入或更新一道题的答题记录。
     *
     * @param array<string, mixed> $question 题目数据，至少含 questionid
     * @return array{attempts:int, lastCorrect:?bool, firstCorrect:?bool, isNew:bool}
     */
    public static function record(
        int $userId,
        int $basicId,
        int $pointId,
        array $question,
        string $text,
        ?bool $correct
    ): array {
        $now = TIME;
        $questionId = intval($question['questionid'] ?? 0);
        $materialId = intval($question['questionparent'] ?? 0);
        $text = trim($text);
        $correctValue = $correct === null ? null : ($correct ? 1 : 0);
        $existing = self::findRow($userId, $basicId, $pointId, $questionId);
        if ($existing) {
            $times = intval($existing['eanswertimes'] ?? 0) + 1;
            Answer::getQuery()->where('eanswerid', intval($existing['eanswerid']))->update([
                'eanswermaterialid' => $materialId,
                'eanswerlasttext' => $text,
                'eanswerlastcorrect' => $correctValue,
                'eanswertimes' => $times,
                'eanswerrightcount' => intval($existing['eanswerrightcount'] ?? 0) + ($correct === true ? 1 : 0),
                'eanswerwrongcount' => intval($existing['eanswerwrongcount'] ?? 0) + ($correct === false ? 1 : 0),
                'eanswerlasttime' => $now,
            ]);
            if ($correct !== null) {
                ReviewService::recordAnswer($userId, $basicId, $pointId, $questionId, $correct);
            }

            return [
                'attempts' => $times,
                'lastCorrect' => $correct,
                'firstCorrect' => self::correctValue($existing['eanswerfirstcorrect'] ?? null),
                'isNew' => false,
            ];
        }

        Answer::getQuery()->insert([
            'eansweruserid' => $userId,
            'eanswerbasicid' => $basicId,
            'eanswerpointid' => $pointId,
            'eanswerquestionid' => $questionId,
            'eanswermaterialid' => $materialId,
            'eanswerlasttext' => $text,
            'eanswerlastcorrect' => $correctValue,
            'eanswerfirstcorrect' => $correctValue,
            'eanswertimes' => 1,
            'eanswerrightcount' => $correct === true ? 1 : 0,
            'eanswerwrongcount' => $correct === false ? 1 : 0,
            'eanswerfirsttime' => $now,
            'eanswerlasttime' => $now,
        ]);
        if ($correct !== null) {
            ReviewService::recordAnswer($userId, $basicId, $pointId, $questionId, $correct);
        }

        return [
            'attempts' => 1,
            'lastCorrect' => $correct,
            'firstCorrect' => $correct,
            'isNew' => true,
        ];
    }

    /**
     * 某知识点下逐题作答状态，按题目 ID 索引。
     *
     * @return array<int, array{answer:string, correct:?bool, firstCorrect:?bool, attempts:int, lastTime:int}>
     */
    public static function states(int $userId, int $basicId, int $pointId): array
    {
        $rows = Answer::getQuery()
            ->select([
                'eanswerquestionid',
                'eanswerlasttext',
                'eanswerlastcorrect',
                'eanswerfirstcorrect',
                'eanswertimes',
                'eanswerlasttime',
            ])
            ->where('eansweruserid', $userId)
            ->where('eanswerbasicid', $basicId)
            ->where('eanswerpointid', $pointId)
            ->get();
        $states = [];
        foreach ($rows as $row) {
            $states[intval($row['eanswerquestionid'])] = [
                'answer' => (string)($row['eanswerlasttext'] ?? ''),
                'correct' => self::correctValue($row['eanswerlastcorrect'] ?? null),
                'firstCorrect' => self::correctValue($row['eanswerfirstcorrect'] ?? null),
                'attempts' => intval($row['eanswertimes'] ?? 0),
                'lastTime' => intval($row['eanswerlasttime'] ?? 0),
            ];
        }

        return $states;
    }

    /**
     * 某知识点已作答的题数，与历史 exernumber 取较大值，避免重复计进度。
     */
    public static function answeredCount(int $userId, int $basicId, int $pointId): int
    {
        return intval(Answer::getQuery()
            ->where('eansweruserid', $userId)
            ->where('eanswerbasicid', $basicId)
            ->where('eanswerpointid', $pointId)
            ->count());
    }

    /**
     * 当前用户当前考场的答题统计。
     *
     * @return array{answered:int, right:int, wrong:int, pending:int, times:int, wrongTimes:int, accuracy:int}
     */
    public static function stats(int $userId, int $basicId, ?int $pointId = null): array
    {
        $query = Answer::getQuery()
            ->select(['eanswerlastcorrect', 'eanswertimes', 'eanswerwrongcount'])
            ->where('eansweruserid', $userId)
            ->where('eanswerbasicid', $basicId);
        if ($pointId !== null) {
            $query->where('eanswerpointid', $pointId);
        }
        $rows = $query->get();
        $right = 0;
        $wrong = 0;
        $pending = 0;
        $times = 0;
        $wrongTimes = 0;
        foreach ($rows as $row) {
            $correct = self::correctValue($row['eanswerlastcorrect'] ?? null);
            if ($correct === true) {
                $right++;
            } elseif ($correct === false) {
                $wrong++;
            } else {
                $pending++;
            }
            $times += intval($row['eanswertimes'] ?? 0);
            $wrongTimes += intval($row['eanswerwrongcount'] ?? 0);
        }
        $judged = $right + $wrong;

        return [
            'answered' => count($rows),
            'right' => $right,
            'wrong' => $wrong,
            'pending' => $pending,
            'times' => $times,
            'wrongTimes' => $wrongTimes,
            'accuracy' => $judged > 0 ? intval(round($right / $judged * 100)) : 0,
        ];
    }

    /**
     * 清空当前考场（或指定知识点）的练习记录：答题明细、练习进度、强化训练排期。
     * 不会触碰正式考试历史、收藏和证书。
     *
     * @return array{answers:int, reviews:int, logs:int}
     */
    public static function clearPractice(int $userId, int $basicId, int $pointId = 0): array
    {
        $db = Answer::getDB();
        $db->beginTransaction();
        try {
            $answerQuery = Answer::getQuery()
                ->where('eansweruserid', $userId)
                ->where('eanswerbasicid', $basicId);
            $exerciseQuery = ExerciseModel::getQuery()
                ->where('exeruserid', $userId)
                ->where('exerbasicid', $basicId);
            if ($pointId > 0) {
                $answerQuery->where('eanswerpointid', $pointId);
                $exerciseQuery->where('exerpointid', $pointId);
            }
            $answers = $answerQuery->count('eanswerid');
            $exerciseQuery->update(['exernumber' => 0]);
            $answerQuery->delete();
            $reviewResult = ReviewService::clear($userId, $basicId, $pointId);
            $db->commit();

            return [
                'answers' => $answers,
                'reviews' => intval($reviewResult['reviews'] ?? 0),
                'logs' => intval($reviewResult['logs'] ?? 0),
            ];
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    /**
     * 错题查询：pending 只看最近一次仍答错，mastered 看曾经答错现已答对，all 看所有答错过的题。
     *
     * @param int[] $typeIds 题型白名单，空表示不限
     */
    public static function wrongQuery(
        int $userId,
        int $basicId,
        string $mode = 'pending',
        int $typeId = 0,
        array $typeIds = []
    ): QueryBuilder {
        $query = Answer::getQuery()
            ->select([
                'eanswerid', 'eanswerquestionid', 'eanswerpointid', 'eanswerlasttext',
                'eanswerlastcorrect', 'eanswerfirstcorrect', 'eanswertimes',
                'eanswerwrongcount', 'eanswerfirsttime', 'eanswerlasttime',
                'question', 'questiontype', 'questionselect', 'questionhtml', 'questionanswer',
                'questiondescribe', 'questionparent', 'questionisparent', 'questionlevel',
            ])
            ->join(Question::getTableName(), 'eanswerquestionid', '=', 'questionid')
            ->where('eansweruserid', $userId)
            ->where('eanswerbasicid', $basicId);
        $allowed = array_values(array_unique(array_filter(array_map('intval', $typeIds), static fn ($id) => $id > 0)));
        if ($typeId > 0 && $allowed && !in_array($typeId, $allowed, true)) {
            $typeId = 0;
        }
        if ($typeId > 0) {
            $query->where('questiontype', $typeId);
        } elseif ($allowed) {
            $query->whereIn('questiontype', $allowed);
        }
        if ($mode === 'pending') {
            $query->where('eanswerlastcorrect', 0);
        } elseif ($mode === 'mastered') {
            $query->where('eanswerlastcorrect', 1)->where('eanswerwrongcount', '>', 0);
        } else {
            $query->where('eanswerwrongcount', '>', 0);
        }

        return $query->orderBy('eanswerlasttime', 'DESC');
    }

    /**
     * @param int[] $typeIds
     * @return array{pending:int, mastered:int}
     */
    public static function wrongStats(int $userId, int $basicId, array $typeIds = []): array
    {
        return [
            'pending' => self::wrongQuery($userId, $basicId, 'pending', 0, $typeIds)->count('1'),
            'mastered' => self::wrongQuery($userId, $basicId, 'mastered', 0, $typeIds)->count('1'),
        ];
    }

    /**
     * 把 tinyint 统一转成 true/false/null。
     */
    public static function correctValue(mixed $value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return intval($value) === 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function findRow(int $userId, int $basicId, int $pointId, int $questionId): ?array
    {
        $row = Answer::getQuery()
            ->where('eansweruserid', $userId)
            ->where('eanswerbasicid', $basicId)
            ->where('eanswerpointid', $pointId)
            ->where('eanswerquestionid', $questionId)
            ->first();

        return $row ?: null;
    }
}