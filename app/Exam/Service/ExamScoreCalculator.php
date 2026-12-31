<?php

namespace PHPEMS\App\Exam\Service;

/**
 * 客观题评分与主观题标记。
 *
 * 纯数组计算，不依赖数据库和会话，便于单元测试与复用。
 * 选择题比对统一走 ExamService::normalizeChoiceAnswer()，避免题库里 BA / AB
 * 这类录入顺序差异把正确答案判错。
 */
final class ExamScoreCalculator
{
    /**
     * @param array<string|int,array<string,mixed>> $sessionQuestions 会话里的分组题目
     * @param array<string|int,mixed> $userAnswers 题号 => 学员答案
     * @param array<string|int,mixed> $questionScore 题号 => 分值（可由试卷设置覆盖）
     * @param array<string|int,mixed> $defaultScore 题型 ID => 默认分值
     * @param array<string|int,array<string,mixed>> $questionTypes 题型 ID => 题型配置
     * @return array{scores:array<int,float|int>,questionScore:array<string|int,mixed>,hasSubjective:int}
     */
    public static function calculate(
        array $sessionQuestions,
        array $userAnswers,
        array $questionScore,
        array $defaultScore,
        array $questionTypes
    ): array {
        foreach ($userAnswers as $key => $answer) {
            if (is_array($answer)) {
                $userAnswers[$key] = implode('', $answer);
            }
        }

        $scores = [];
        $hasSubjective = 0;

        foreach ($sessionQuestions as $key => $session) {
            if (!is_array($session)) {
                continue;
            }
            if (empty($session['questions']) && empty($session['rowsQuestions'])) {
                continue;
            }

            $type = $questionTypes[$key] ?? null;
            if ((int)($type['questsort'] ?? 0) === 0) {
                foreach ((array)($session['questions'] ?? []) as $question) {
                    self::ensureScore($questionScore, $defaultScore, $key, $question);
                    $scores[(int)$question['questionid']] = self::scoreQuestion(
                        $question,
                        $type,
                        $userAnswers[$question['questionid']] ?? null,
                        (float)$questionScore[$question['questionid']]
                    );
                }
            } else {
                $hasSubjective = 1;
                foreach ((array)($session['questions'] ?? []) as $question) {
                    self::ensureScore($questionScore, $defaultScore, $key, $question);
                }
            }

            foreach ((array)($session['rowsQuestions'] ?? []) as $rows) {
                foreach ((array)($rows['children'] ?? []) as $question) {
                    self::ensureScore($questionScore, $defaultScore, $key, $question);
                    $childType = $questionTypes[$question['questiontype'] ?? ''] ?? null;
                    if ((int)($childType['questsort'] ?? 0) === 0) {
                        $scores[(int)$question['questionid']] = self::scoreQuestion(
                            $question,
                            $childType,
                            $userAnswers[$question['questionid']] ?? null,
                            (float)$questionScore[$question['questionid']]
                        );
                    } else {
                        $hasSubjective = 1;
                    }
                }
            }
        }

        return [
            'scores' => $scores,
            'questionScore' => $questionScore,
            'hasSubjective' => $hasSubjective,
        ];
    }

    /**
     * @param array<string|int,mixed> $questionScore
     * @param array<string|int,mixed> $defaultScore
     * @param array<string,mixed> $question
     */
    private static function ensureScore(array &$questionScore, array $defaultScore, int|string $typeId, array $question): void
    {
        $questionId = $question['questionid'] ?? null;
        if ($questionId === null) {
            return;
        }
        if (!isset($questionScore[$questionId])) {
            $questionScore[$questionId] = $defaultScore[$typeId] ?? 0;
        }
    }

    /**
     * @param array<string,mixed> $question
     * @param array<string,mixed>|null $type
     */
    private static function scoreQuestion(array $question, ?array $type, mixed $userAnswer, float $fullScore): float|int
    {
        if ($userAnswer === null || $userAnswer === '' || $userAnswer === false) {
            return 0;
        }

        $rightAnswer = ExamService::normalizeChoiceAnswer($question['questionanswer'] ?? '');
        $userAnswer = ExamService::normalizeChoiceAnswer($userAnswer);
        if ($userAnswer === '') {
            return 0;
        }
        if ($rightAnswer === $userAnswer) {
            return $fullScore;
        }

        // questchoice == 3：不定项选择题，按命中正确选项的比例给分；出现错选直接 0 分。
        if ((int)($type['questchoice'] ?? 0) === 3) {
            $rightLength = strlen($rightAnswer);
            if ($rightLength === 0) {
                return 0;
            }
            $rightLength = count(array_unique(str_split($rightAnswer)));
            $hit = 0;
            foreach (array_unique(str_split($userAnswer)) as $letter) {
                if (!str_contains($rightAnswer, $letter)) {
                    return 0;
                }
                $hit++;
            }
            return round($fullScore * $hit / $rightLength, 2);
        }

        return 0;
    }
}