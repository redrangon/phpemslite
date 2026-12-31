<?php

namespace PHPEMS\App\Exam\Service;

/**
 * 练习判题服务。
 *
 * 与正式考试的差别：练习不计算分数，只回判「对 / 错 / 需人工判」。
 * 题型口径来自 x2_exam_question_type：
 * - questsort=0 客观题：questchoice 1 单选 / 2 多选 / 3 不定项 / 4 判断 按字母比对，5 定值填空按文本比对；
 * - questsort=1 主观题（填空、问答）：机器无法判定，返回 null，只记录「已作答」。
 */
class PracticeJudgeService
{
    public const MODE_CHOICE = 'choice';
    public const MODE_TEXT = 'text';
    public const MODE_MANUAL = 'manual';

    /**
     * 判断题答案的常见写法 → 选项字母。
     */
    private const TRUE_WORDS = ['A', '正确', '对', '是', 'TRUE', 'T', '√'];
    private const FALSE_WORDS = ['B', '错误', '错', '否', 'FALSE', 'F', '×', 'X'];

    /**
     * 按题型决定判题模式。
     *
     * @param array<string, mixed> $type x2_exam_question_type 行
     */
    public static function mode(array $type): string
    {
        if (intval($type['questsort'] ?? 0) === 1) {
            return self::MODE_MANUAL;
        }

        return intval($type['questchoice'] ?? 0) === 5 ? self::MODE_TEXT : self::MODE_CHOICE;
    }

    /**
     * 判题：返回 true 正确、false 错误、null 表示该题需要人工判断或数据不足。
     *
     * @param array<string, mixed> $question 题目数据（questionanswer）
     * @param array<string, mixed> $type 题型数据（questsort / questchoice）
     */
    public static function judge(array $question, array $type, string $userAnswer): ?bool
    {
        $mode = self::mode($type);
        if ($mode === self::MODE_MANUAL) {
            return null;
        }
        $userAnswer = trim($userAnswer);
        if ($userAnswer === '') {
            return null;
        }
        $expected = trim((string)($question['questionanswer'] ?? ''));
        if ($expected === '') {
            return null;
        }

        if ($mode === self::MODE_TEXT) {
            return self::normalizeText($expected) === self::normalizeText($userAnswer);
        }

        if (intval($type['questchoice'] ?? 0) === 4) {
            return self::normalizeJudgeAnswer($expected) === self::normalizeJudgeAnswer($userAnswer);
        }

        return ExamService::normalizeChoiceAnswer($expected) === ExamService::normalizeChoiceAnswer($userAnswer);
    }

    /**
     * 定值填空比对：去掉空白、忽略大小写。
     */
    public static function normalizeText(string $text): string
    {
        return mb_strtolower((string)preg_replace('/[\s　]+/u', '', trim($text)));
    }

    /**
     * 判断题归一化：把「正确 / 错误」等写法映射成 A / B，已是字母的原样返回。
     */
    public static function normalizeJudgeAnswer(string $answer): string
    {
        $answer = strtoupper((string)preg_replace('/[\s　]+/u', '', trim($answer)));
        if ($answer === '') {
            return '';
        }
        foreach (self::TRUE_WORDS as $word) {
            if ($answer === strtoupper($word)) {
                return 'A';
            }
        }
        foreach (self::FALSE_WORDS as $word) {
            if ($answer === strtoupper($word)) {
                return 'B';
            }
        }

        return $answer;
    }
}