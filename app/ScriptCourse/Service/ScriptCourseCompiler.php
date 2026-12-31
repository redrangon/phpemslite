<?php

namespace PHPEMS\App\ScriptCourse\Service;

use PHPEMS\Lib\Utils\RichTextSanitizer;

/**
 * 把已通过校验的 course/v1 源结构编译成播放器可消费的 AST。
 */
final class ScriptCourseCompiler
{
    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function compile(array $data): array
    {
        $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $scenes = is_array($data['scenes'] ?? null) ? $data['scenes'] : [];

        $compiledScenes = [];
        $assets = [];
        $stepCount = 0;
        $blockCount = 0;
        $quizCount = 0;

        foreach ($scenes as $sceneIndex => $scene) {
            $compiledSteps = [];
            $steps = is_array($scene['steps'] ?? null) ? $scene['steps'] : [];

            foreach ($steps as $stepIndex => $step) {
                $stepCount++;
                $stepId = (string)($step['id'] ?? '');

                $compiledBlocks = [];
                $blocks = is_array($step['blocks'] ?? null) ? $step['blocks'] : [];
                foreach ($blocks as $blockIndex => $block) {
                    $blockCount++;
                    $compiled = self::compileBlock(
                        $block,
                        's' . $sceneIndex . '-t' . $stepIndex . '-b' . $blockIndex
                    );
                    if ($compiled['type'] === 'quiz') {
                        $quizCount++;
                    }
                    foreach (self::blockAssets($compiled) as $asset) {
                        $assets[$asset['type'] . '|' . $asset['src']] = $asset;
                    }
                    $compiledBlocks[] = $compiled;
                }

                $compiledSteps[] = [
                    'id' => $stepId,
                    'no' => count($compiledSteps) + 1,
                    'title' => trim((string)($step['title'] ?? '')),
                    'summary' => trim((string)($step['summary'] ?? '')),
                    'narration' => trim((string)($step['narration'] ?? '')),
                    'blocks' => $compiledBlocks,
                    'next' => trim((string)($step['next'] ?? '')),
                ];
            }
            self::linkStepSequence($compiledSteps);

            $compiledScenes[] = [
                'id' => (string)($scene['id'] ?? ''),
                'no' => $sceneIndex + 1,
                'title' => trim((string)($scene['title'] ?? '')),
                'summary' => trim((string)($scene['summary'] ?? '')),
                'steps' => $compiledSteps,
            ];
        }

        return [
            'schema' => ScriptCourseValidator::SCHEMA,
            'meta' => [
                'title' => trim((string)($meta['title'] ?? '')),
                'summary' => trim((string)($meta['summary'] ?? '')),
                'subjectid' => (int)($meta['subjectid'] ?? 0),
                'cover' => RichTextSanitizer::url((string)($meta['cover'] ?? '')),
                'tags' => array_values(array_map(
                    static fn($tag): string => trim((string)$tag),
                    is_array($meta['tags'] ?? null) ? $meta['tags'] : []
                )),
                'locale' => trim((string)($meta['locale'] ?? 'zh-CN')) ?: 'zh-CN',
                'level' => trim((string)($meta['level'] ?? '')),
                'estimatedMinutes' => (int)($meta['estimatedMinutes'] ?? 0),
            ],
            'scenes' => $compiledScenes,
            'stats' => [
                'sceneCount' => count($compiledScenes),
                'stepCount' => $stepCount,
                'blockCount' => $blockCount,
                'quizCount' => $quizCount,
            ],
            'assets' => array_values($assets),
        ];
    }

    /**
     * @param array<string,mixed> $block
     * @return array<string,mixed>
     */
    private static function compileBlock(array $block, string $generatedId): array
    {
        $type = strtolower(trim((string)($block['type'] ?? '')));
        $id = trim((string)($block['id'] ?? ''));
        $base = [
            'id' => $id !== '' ? $id : $generatedId,
            'type' => $type,
        ];

        $quizData = $type === 'quiz' ? self::quizData($block) : [];

        return match ($type) {
            'markdown' => $base + [
                'content' => (string)($block['content'] ?? ''),
                'html' => RichTextSanitizer::markdown((string)($block['content'] ?? '')),
            ],
            'image' => $base + [
                'src' => RichTextSanitizer::url((string)($block['src'] ?? '')),
                'alt' => trim((string)($block['alt'] ?? '')),
                'caption' => trim((string)($block['caption'] ?? '')),
            ],
            'video' => $base + [
                'src' => RichTextSanitizer::url((string)($block['src'] ?? '')),
                'poster' => RichTextSanitizer::url((string)($block['poster'] ?? '')),
                'title' => trim((string)($block['title'] ?? '')),
            ],
            'audio' => $base + [
                'src' => RichTextSanitizer::url((string)($block['src'] ?? '')),
                'title' => trim((string)($block['title'] ?? '')),
                'transcript' => trim((string)($block['transcript'] ?? '')),
            ],
            'quiz' => $base + $quizData,
            'callout' => $base + [
                'variant' => (string)($block['variant'] ?? 'info'),
                'title' => trim((string)($block['title'] ?? '')),
                'content' => (string)($block['content'] ?? ''),
                'html' => RichTextSanitizer::markdown((string)($block['content'] ?? '')),
            ],
            'code' => $base + [
                'language' => trim((string)($block['language'] ?? 'text')),
                'content' => (string)($block['content'] ?? ''),
            ],
            'table' => $base + [
                'headers' => array_values(array_map(
                    static fn($header): string => trim((string)$header),
                    is_array($block['headers'] ?? null) ? $block['headers'] : []
                )),
                'rows' => self::tableRows($block['rows'] ?? null),
                'caption' => trim((string)($block['caption'] ?? '')),
            ],
            'flashcard' => $base + [
                'front' => trim((string)($block['front'] ?? '')),
                'back' => trim((string)($block['back'] ?? '')),
                'hint' => trim((string)($block['hint'] ?? '')),
            ],
            'fill' => $base + [
                'question' => trim((string)($block['question'] ?? '')),
                'answers' => array_values(array_map(
                    static fn($answer): string => trim((string)$answer),
                    is_array($block['answers'] ?? null) ? $block['answers'] : []
                )),
                'caseSensitive' => (bool)($block['caseSensitive'] ?? false),
                'placeholder' => trim((string)($block['placeholder'] ?? '')),
                'explanation' => trim((string)($block['explanation'] ?? '')),
            ],
            'attachment' => $base + [
                'src' => RichTextSanitizer::url((string)($block['src'] ?? '')),
                'title' => trim((string)($block['title'] ?? '')),
                'description' => trim((string)($block['description'] ?? '')),
            ],
            default => $base,
        };
    }

    /**
     * @return array<int,array<int,string>>
     */
    private static function tableRows(mixed $rows): array
    {
        if (!is_array($rows)) {
            return [];
        }
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $result[] = array_values(array_map(
                static fn($cell): string => trim((string)$cell),
                $row
            ));
        }
        return $result;
    }

    /**
     * 统一 quiz 的对象选项和 legacy 字符串选项；单选保留 answer 下标，多选输出 answerIds。
     *
     * @param array<string,mixed> $block
     * @return array<string,mixed>
     */
    private static function quizData(array $block): array
    {
        $multiple = (bool)($block['multiple'] ?? false);
        $options = is_array($block['options'] ?? null) ? array_values($block['options']) : [];
        $answerIds = $multiple && is_array($block['answer'] ?? null)
            ? array_values(array_map(static fn($answer): string => trim((string)$answer), $block['answer']))
            : [];
        $items = [];
        $texts = [];
        $answerIndex = 0;
        $answerId = '';
        $objectStyle = false;
        foreach ($options as $option) {
            if (is_array($option)) {
                $objectStyle = true;
                break;
            }
        }

        foreach ($options as $index => $option) {
            $optionId = $objectStyle && is_array($option)
                ? trim((string)($option['id'] ?? ''))
                : 'opt-' . ($index + 1);
            if ($optionId === '') {
                $optionId = 'opt-' . ($index + 1);
            }
            $text = $objectStyle && is_array($option)
                ? trim((string)($option['text'] ?? ''))
                : trim((string)$option);
            $correct = $multiple
                ? in_array($optionId, $answerIds, true)
                : ($objectStyle
                    ? $optionId === trim((string)($block['answer'] ?? ''))
                    : $index === (int)($block['answer'] ?? -1));
            if ($correct) {
                if ($answerId === '') {
                    $answerIndex = $index;
                    $answerId = $optionId;
                }
            }
            $texts[] = $text;
            $items[] = [
                'id' => $optionId,
                'no' => $index + 1,
                'text' => $text,
                'correct' => $correct,
            ];
        }

        return [
            'question' => trim((string)($block['question'] ?? '')),
            'options' => $texts,
            'optionItems' => $items,
            'multiple' => $multiple,
            'answer' => $answerIndex,
            'answerId' => $answerId,
            'answerIds' => $multiple ? $answerIds : [],
            'explanation' => trim((string)($block['explanation'] ?? '')),
        ];
    }

    /**
     * @param array<string,mixed> $block
     * @return array<int, array{type:string,src:string}>
     */
    private static function blockAssets(array $block): array
    {
        $assets = [];
        $type = (string)($block['type'] ?? '');
        if (in_array($type, ['image', 'video', 'audio', 'attachment'], true)) {
            $src = (string)($block['src'] ?? '');
            if ($src !== '') {
                $assets[] = ['type' => $type, 'src' => $src];
            }
            if ($type === 'video' && (string)($block['poster'] ?? '') !== '') {
                $assets[] = ['type' => 'image', 'src' => (string)$block['poster']];
            }
        }
        return $assets;
    }

    /**
     * 未显式指定 next 时，按场景内顺序自动衔接下一步。
     *
     * @param array<int,array<string,mixed>> $steps
     */
    private static function linkStepSequence(array &$steps): void
    {
        $last = count($steps) - 1;
        foreach ($steps as $index => &$step) {
            if (($step['next'] ?? '') === '' && $index < $last) {
                $step['next'] = (string)($steps[$index + 1]['id'] ?? '');
            }
        }
        unset($step);
    }
}
