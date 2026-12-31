<?php

namespace PHPEMS\App\ScriptCourse\Service;

/**
 * AI 课程脚本提示词生成。
 *
 * 提示词中的 DSL 规则直接取自插件 docs/course-v1.md，避免规则出现两份副本；
 * 这里只负责参数校验、占位符替换和输出格式约束。
 */
final class ScriptCoursePromptService
{
    public const MAX_TOPIC_LENGTH = 200;
    public const MAX_AUDIENCE_LENGTH = 120;
    public const MAX_EXTRA_LENGTH = 1000;
    public const MAX_SCENE_COUNT = 20;
    public const MAX_STEP_COUNT = 100;
    public const MAX_QUIZ_COUNT = 20;

    private const LEVEL_LABELS = [
        'beginner' => '入门',
        'intermediate' => '进阶',
        'advanced' => '高级',
    ];

    /**
     * @param array<string,mixed> $input
     * @return array{prompt:string,format:string,length:int}
     */
    public static function build(array $input): array
    {
        $topic = trim((string)($input['topic'] ?? ''));
        if ($topic === '') {
            throw new ScriptCourseException('请填写课程主题');
        }
        if (mb_strlen($topic) > self::MAX_TOPIC_LENGTH) {
            throw new ScriptCourseException('课程主题不能超过 ' . self::MAX_TOPIC_LENGTH . ' 个字符');
        }

        $audience = trim((string)($input['audience'] ?? ''));
        if (mb_strlen($audience) > self::MAX_AUDIENCE_LENGTH) {
            throw new ScriptCourseException('目标学员不能超过 ' . self::MAX_AUDIENCE_LENGTH . ' 个字符');
        }
        if ($audience === '') {
            $audience = '未指定，按课程主题推断合适的学员';
        }

        $level = strtolower(trim((string)($input['level'] ?? 'beginner')));
        if (!isset(self::LEVEL_LABELS[$level])) {
            throw new ScriptCourseException('难度等级必须是 beginner、intermediate 或 advanced');
        }

        $format = strtolower(trim((string)($input['format'] ?? 'yaml')));
        if (!in_array($format, ['yaml', 'json'], true)) {
            throw new ScriptCourseException('输出格式必须是 YAML 或 JSON');
        }
        $formatName = $format === 'json' ? 'JSON' : 'YAML';

        $duration = self::integerInRange($input['duration'] ?? 15, 1, 600, '预计学习时长', 15);
        [$sceneMin, $sceneMax] = self::resolveRange(
            $input,
            'sceneMin',
            'sceneMax',
            'sceneCount',
            1,
            self::MAX_SCENE_COUNT,
            2,
            4,
            '场景数量'
        );
        [$stepMin, $stepMax] = self::resolveRange(
            $input,
            'stepMin',
            'stepMax',
            'stepCount',
            1,
            self::MAX_STEP_COUNT,
            6,
            12,
            '步骤总数'
        );
        [$quizMin, $quizMax] = self::resolveRange(
            $input,
            'quizMin',
            'quizMax',
            'quizCount',
            0,
            self::MAX_QUIZ_COUNT,
            1,
            3,
            '题目数量'
        );

        if ($sceneMin > $stepMax) {
            throw new ScriptCourseException('步骤总数上限不能少于场景数量下限');
        }
        if ($quizMin > $stepMax) {
            throw new ScriptCourseException('题目数量不能超过步骤总数');
        }

        $extra = trim((string)($input['extra'] ?? ''));
        if (mb_strlen($extra) > self::MAX_EXTRA_LENGTH) {
            throw new ScriptCourseException('额外要求不能超过 ' . self::MAX_EXTRA_LENGTH . ' 个字符');
        }
        if ($extra === '') {
            $extra = '无';
        }

        $template = self::loadFile('Resources/prompts/course-v1-ai.md', 'AI 提示词模板不存在');
        $rules = self::loadFile('docs/course-v1.md', 'DSL 规范文档不存在');
        $rules = self::authoringRules($rules);

        $quizRequirement = $quizMax === 0
            ? '不要包含 `quiz` 内容块，纯讲解即可。'
            : self::rangeRule('题目数量', $quizMin, $quizMax, '道')
                . '；题目应覆盖核心概念，题目块使用 `quiz`，单选必须使用对象选项和稳定选项 id；不要为了凑题增加无关题目。';

        $prompt = strtr($template, [
            '{{TOPIC}}' => $topic,
            '{{AUDIENCE}}' => $audience,
            '{{LEVEL}}' => self::LEVEL_LABELS[$level],
            '{{DURATION}}' => (string)$duration,
            '{{SCENE_RANGE}}' => self::rangeText($sceneMin, $sceneMax),
            '{{STEP_RANGE}}' => self::rangeText($stepMin, $stepMax),
            '{{QUIZ_RANGE}}' => self::rangeText($quizMin, $quizMax),
            '{{SCENE_COUNT_RULE}}' => self::rangeRule('场景数量', $sceneMin, $sceneMax, '个'),
            '{{STEP_COUNT_RULE}}' => self::rangeRule('步骤总数', $stepMin, $stepMax, '步'),
            '{{QUIZ_REQUIREMENT}}' => $quizRequirement,
            '{{FORMAT_NAME}}' => $formatName,
            '{{EXTRA}}' => $extra,
            '{{RULES}}' => $rules,
        ]);

        return [
            'prompt' => $prompt,
            'format' => $format,
            'length' => mb_strlen($prompt),
        ];
    }

    /**
     * 去掉“实现状态”等只面向维护者的章节，保留作者规则。
     */
    private static function authoringRules(string $rules): string
    {
        $marker = "\n## 15. 实现状态";
        $position = strpos($rules, $marker);
        if ($position !== false) {
            $rules = substr($rules, 0, $position);
        }

        return trim($rules);
    }

    private static function loadFile(string $relativePath, string $errorMessage): string
    {
        $path = dirname(__DIR__) . '/' . ltrim($relativePath, '/');
        if (!is_file($path)) {
            throw new ScriptCourseException($errorMessage);
        }

        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            throw new ScriptCourseException($errorMessage);
        }

        return $content;
    }

    /**
     * @param array<string,mixed> $input
     * @return array{0:int,1:int}
     */
    private static function resolveRange(
        array $input,
        string $minKey,
        string $maxKey,
        string $legacyKey,
        int $allowedMin,
        int $allowedMax,
        int $defaultMin,
        int $defaultMax,
        string $label
    ): array {
        $hasMin = self::hasValue($input, $minKey);
        $hasMax = self::hasValue($input, $maxKey);

        if ($hasMin || $hasMax) {
            if (!$hasMin || !$hasMax) {
                throw new ScriptCourseException('请同时填写' . $label . '的最小值和最大值');
            }

            $min = self::integerInRange($input[$minKey], $allowedMin, $allowedMax, $label . '最小值', $defaultMin);
            $max = self::integerInRange($input[$maxKey], $allowedMin, $allowedMax, $label . '最大值', $defaultMax);
            if ($min > $max) {
                throw new ScriptCourseException($label . '最小值不能大于最大值');
            }

            return [$min, $max];
        }

        $legacyValue = $input[$legacyKey] ?? null;
        if ($legacyValue !== null && $legacyValue !== '') {
            $count = self::integerInRange($legacyValue, $allowedMin, $allowedMax, $label, $defaultMin);

            return [$count, $count];
        }

        return [$defaultMin, $defaultMax];
    }

    /**
     * @param array<string,mixed> $input
     */
    private static function hasValue(array $input, string $key): bool
    {
        return array_key_exists($key, $input) && $input[$key] !== null && $input[$key] !== '';
    }

    private static function rangeText(int $min, int $max): string
    {
        return $min === $max ? (string)$min : $min . '~' . $max;
    }

    private static function rangeRule(string $label, int $min, int $max, string $unit): string
    {
        if ($min === $max) {
            return $label . '必须为 ' . $min . ' ' . $unit;
        }

        return $label . '必须在 ' . $min . ' 到 ' . $max . ' ' . $unit . '之间';
    }

    private static function integerInRange(
        mixed $value,
        int $min,
        int $max,
        string $label,
        int $default
    ): int {
        if ($value === null || $value === '') {
            return $default;
        }

        if (is_int($value)) {
            $number = $value;
        } elseif (is_string($value) && preg_match('/^\d+$/', trim($value)) === 1) {
            $number = (int)trim($value);
        } elseif (is_float($value) && floor($value) === $value) {
            $number = (int)$value;
        } else {
            throw new ScriptCourseException($label . '必须是整数');
        }

        if ($number < $min || $number > $max) {
            throw new ScriptCourseException($label . '必须在 ' . $min . ' 到 ' . $max . ' 之间');
        }

        return $number;
    }
}
