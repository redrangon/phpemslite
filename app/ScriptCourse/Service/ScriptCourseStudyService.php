<?php

namespace PHPEMS\App\ScriptCourse\Service;

/**
 * 脚本课件学习版数据与 AST 索引工具。
 *
 * 后台试播需要完整答案；学员端只拿学习版 AST，答案与解析由服务端判题后返回。
 */
final class ScriptCourseStudyService
{
    /**
     * 按播放器相同的顺序展开步骤。
     *
     * @param array<string,mixed> $ast
     * @return array<int,array{scene:array<string,mixed>,sceneIndex:int,step:array<string,mixed>,stepIndex:int,flatIndex:int,total:int}>
     */
    public static function steps(array $ast): array
    {
        $items = [];
        $scenes = is_array($ast['scenes'] ?? null) ? $ast['scenes'] : [];
        foreach ($scenes as $sceneIndex => $scene) {
            $steps = is_array($scene['steps'] ?? null) ? $scene['steps'] : [];
            foreach ($steps as $stepIndex => $step) {
                $items[] = [
                    'scene' => $scene,
                    'sceneIndex' => (int)$sceneIndex,
                    'step' => $step,
                    'stepIndex' => (int)$stepIndex,
                    'flatIndex' => count($items),
                    'total' => 0,
                ];
            }
        }
        $total = count($items);
        foreach ($items as &$item) {
            $item['total'] = $total;
        }
        return $items;
    }

    /**
     * @param array<string,mixed> $ast
     * @return array{scene:array<string,mixed>,sceneIndex:int,step:array<string,mixed>,stepIndex:int,flatIndex:int,total:int}|null
     */
    public static function findStep(array $ast, string $stepId): ?array
    {
        $stepId = trim($stepId);
        if ($stepId === '') {
            return null;
        }
        foreach (self::steps($ast) as $item) {
            if ((string)($item['step']['id'] ?? '') === $stepId) {
                return $item;
            }
        }
        return null;
    }

    /**
     * @param array<string,mixed> $ast
     * @return array{block:array<string,mixed>,step:array<string,mixed>,scene:array<string,mixed>}|null
     */
    public static function findBlock(array $ast, string $blockId): ?array
    {
        $blockId = trim($blockId);
        if ($blockId === '') {
            return null;
        }
        foreach (self::steps($ast) as $item) {
            $blocks = is_array($item['step']['blocks'] ?? null) ? $item['step']['blocks'] : [];
            foreach ($blocks as $block) {
                if ((string)($block['id'] ?? '') === $blockId) {
                    return [
                        'block' => $block,
                        'step' => $item['step'],
                        'scene' => $item['scene'],
                    ];
                }
            }
        }
        return null;
    }

    /**
     * 学员端 AST：移除答案与提交后才应出现的解析。
     *
     * @param array<string,mixed> $ast
     * @return array<string,mixed>
     */
    public static function forStudy(array $ast): array
    {
        $copy = $ast;
        $scenes = is_array($copy['scenes'] ?? null) ? $copy['scenes'] : [];
        foreach ($scenes as $sceneIndex => $scene) {
            $steps = is_array($scene['steps'] ?? null) ? $scene['steps'] : [];
            foreach ($steps as $stepIndex => $step) {
                $blocks = is_array($step['blocks'] ?? null) ? $step['blocks'] : [];
                foreach ($blocks as $blockIndex => $block) {
                    $type = (string)($block['type'] ?? '');
                    if ($type === 'quiz') {
                        unset($block['answer'], $block['answerId'], $block['answerIds'], $block['explanation']);
                        if (is_array($block['optionItems'] ?? null)) {
                            foreach ($block['optionItems'] as $optionIndex => $option) {
                                if (is_array($option)) {
                                    unset($option['correct']);
                                    $block['optionItems'][$optionIndex] = $option;
                                }
                            }
                        }
                    } elseif ($type === 'fill') {
                        unset($block['answers'], $block['explanation']);
                    }
                    $scenes[$sceneIndex]['steps'][$stepIndex]['blocks'][$blockIndex] = $block;
                }
            }
            $copy['scenes'][$sceneIndex] = $scenes[$sceneIndex] ?? $scene;
        }
        $copy['scenes'] = $scenes;
        return $copy;
    }
}
