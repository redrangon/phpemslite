<?php

namespace PHPEMS\App\ScriptCourse\Service;

/**
 * 学员端 quiz / fill 判题。
 *
 * 只接受单个内容块的作答；返回值在提交后才包含正确选项和解析。
 */
final class ScriptCourseJudgeService
{
    /**
     * @param array<string,mixed> $ast 含完整答案的 AST（服务端内部使用）
     * @return array<string,mixed>
     */
    public static function judge(array $ast, string $blockId, mixed $answer): array
    {
        $found = ScriptCourseStudyService::findBlock($ast, $blockId);
        if ($found === null) {
            throw new ScriptCourseException('题目不存在或已更新', [], 404);
        }
        $block = $found['block'];
        $type = (string)($block['type'] ?? '');
        if ($type === 'quiz') {
            return self::judgeQuiz($block, $answer);
        }
        if ($type === 'fill') {
            return self::judgeFill($block, $answer);
        }
        throw new ScriptCourseException('该内容块不是可判题类型', [], 400);
    }

    /**
     * @param array<string,mixed> $block
     * @return array<string,mixed>
     */
    private static function judgeQuiz(array $block, mixed $answer): array
    {
        $items = is_array($block['optionItems'] ?? null) ? $block['optionItems'] : [];
        if ($items === []) {
            throw new ScriptCourseException('题目没有可判定的选项', [], 400);
        }

        $multiple = (bool)($block['multiple'] ?? false);
        $optionIds = [];
        $optionIndexes = [];
        foreach ($items as $index => $item) {
            $optionId = trim((string)($item['id'] ?? ''));
            if ($optionId !== '') {
                $optionIds[$optionId] = true;
                $optionIndexes[$optionId] = (int)$index;
            }
        }

        $correctIds = [];
        if ($multiple && is_array($block['answerIds'] ?? null)) {
            foreach ($block['answerIds'] as $answerId) {
                if (is_scalar($answerId)) {
                    $answerId = trim((string)$answerId);
                    if ($answerId !== '' && isset($optionIds[$answerId])) {
                        $correctIds[$answerId] = $answerId;
                    }
                }
            }
        }
        if ($correctIds === []) {
            $answerId = trim((string)($block['answerId'] ?? ''));
            if ($answerId !== '' && isset($optionIds[$answerId])) {
                $correctIds[$answerId] = $answerId;
            }
        }
        if ($correctIds === []) {
            $answerIndex = (int)($block['answer'] ?? -1);
            if (isset($items[$answerIndex])) {
                $answerId = trim((string)($items[$answerIndex]['id'] ?? ''));
                if ($answerId !== '') {
                    $correctIds[$answerId] = $answerId;
                }
            }
        }
        if ($correctIds === []) {
            foreach ($items as $item) {
                if (($item['correct'] ?? false) === true) {
                    $answerId = trim((string)($item['id'] ?? ''));
                    if ($answerId !== '') {
                        $correctIds[$answerId] = $answerId;
                    }
                }
            }
        }
        if ($correctIds === []) {
            throw new ScriptCourseException('题目没有可判定的正确答案', [], 400);
        }

        $selectedIds = [];
        if ($multiple) {
            if (!is_array($answer) || !array_is_list($answer)) {
                throw new ScriptCourseException('多选题答案必须是选项 id 数组', [], 400);
            }
            foreach ($answer as $candidate) {
                if (!is_scalar($candidate)) {
                    throw new ScriptCourseException('选项无效', [], 400);
                }
                $optionId = trim((string)$candidate);
                if ($optionId === '' || !isset($optionIds[$optionId])) {
                    throw new ScriptCourseException('选项无效', [], 400);
                }
                $selectedIds[$optionId] = $optionId;
            }
            if ($selectedIds === []) {
                throw new ScriptCourseException('请至少选择一个选项', [], 400);
            }
            $selectedIds = array_values($selectedIds);
        } else {
            $selected = null;
            $selectedId = '';
            // 优先按稳定选项 id 匹配，避免数字 id 被误当成下标。
            $candidateId = is_scalar($answer) ? trim((string)$answer) : '';
            if ($candidateId !== '' && isset($optionIndexes[$candidateId])) {
                $selected = $optionIndexes[$candidateId];
                $selectedId = $candidateId;
            }
            if ($selected === null && (is_int($answer) || (is_string($answer) && preg_match('/^\d+$/', $answer)))) {
                $index = (int)$answer;
                if (isset($items[$index])) {
                    $selected = $index;
                    $selectedId = trim((string)($items[$index]['id'] ?? ''));
                }
            }
            if ($selected === null) {
                throw new ScriptCourseException('选项无效', [], 400);
            }
            $selectedIds = [$selectedId];
        }

        $correct = false;
        if ($multiple) {
            $selectedSet = array_fill_keys($selectedIds, true);
            if (count($selectedSet) === count($correctIds)) {
                $correct = true;
                foreach ($correctIds as $correctId) {
                    if (!isset($selectedSet[$correctId])) {
                        $correct = false;
                        break;
                    }
                }
            }
        } else {
            $correct = isset($correctIds[$selectedIds[0]]);
        }

        $correctOptionIds = array_values($correctIds);
        $correctIndex = 0;
        foreach ($correctOptionIds as $correctId) {
            if (isset($optionIndexes[$correctId])) {
                $correctIndex = $optionIndexes[$correctId];
                break;
            }
        }

        return [
            'type' => 'quiz',
            'multiple' => $multiple,
            'correct' => $correct,
            'selectedId' => $selectedIds[0] ?? '',
            'selectedIds' => array_values($selectedIds),
            'correctOptionId' => $correctOptionIds[0] ?? '',
            'correctOptionIds' => $correctOptionIds,
            'correctIndex' => $correctIndex,
            'explanation' => trim((string)($block['explanation'] ?? '')),
        ];
    }

    /**
     * @param array<string,mixed> $block
     * @return array<string,mixed>
     */
    private static function judgeFill(array $block, mixed $answer): array
    {
        $input = self::normalize((string)$answer, (bool)($block['caseSensitive'] ?? false));
        if ($input === '') {
            throw new ScriptCourseException('请先填写答案', [], 400);
        }
        $answers = is_array($block['answers'] ?? null) ? $block['answers'] : [];
        $caseSensitive = (bool)($block['caseSensitive'] ?? false);
        $correct = false;
        foreach ($answers as $candidate) {
            if (self::normalize((string)$candidate, $caseSensitive) === $input) {
                $correct = true;
                break;
            }
        }
        return [
            'type' => 'fill',
            'correct' => $correct,
            'referenceAnswers' => array_values(array_map(
                static fn($item): string => trim((string)$item),
                $answers
            )),
            'explanation' => trim((string)($block['explanation'] ?? '')),
        ];
    }

    private static function normalize(string $value, bool $caseSensitive): string
    {
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? '';
        return $caseSensitive ? $value : mb_strtolower($value);
    }
}
