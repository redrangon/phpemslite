<?php

namespace PHPEMS\App\ScriptCourse\Service;

use PHPEMS\Lib\Utils\RichTextSanitizer;

/**
 * course/v1 脚本结构校验。
 *
 * errors() 返回阻断保存/发布的错误；warnings() 返回不阻断保存的提醒。
 */
final class ScriptCourseValidator
{
    public const SCHEMA = 'course/v1';
    public const MAX_SCENES = 100;
    public const MAX_STEPS = 500;
    public const MAX_BLOCKS = 5000;

    public const BLOCK_TYPES = [
        'markdown',
        'image',
        'video',
        'audio',
        'quiz',
        'callout',
        'code',
        'divider',
        'table',
        'flashcard',
        'fill',
        'attachment',
    ];

    private const INTERACTIVE_BLOCK_TYPES = ['quiz', 'flashcard', 'fill'];

    private const META_FIELDS = [
        'title',
        'summary',
        'cover',
        'subjectid',
        'tags',
        'locale',
        'level',
        'estimatedMinutes',
    ];

    private const SCENE_FIELDS = ['id', 'title', 'summary', 'steps'];

    private const STEP_FIELDS = ['id', 'title', 'summary', 'narration', 'blocks', 'next'];

    private const BLOCK_FIELDS = [
        'markdown' => ['content'],
        'image' => ['src', 'alt', 'caption'],
        'video' => ['src', 'poster', 'title'],
        'audio' => ['src', 'title', 'transcript'],
        'quiz' => ['question', 'options', 'multiple', 'answer', 'explanation'],
        'callout' => ['variant', 'title', 'content'],
        'code' => ['language', 'content'],
        'divider' => [],
        'table' => ['headers', 'rows', 'caption'],
        'flashcard' => ['front', 'back', 'hint'],
        'fill' => ['question', 'answers', 'caseSensitive', 'placeholder', 'explanation'],
        'attachment' => ['src', 'title', 'description'],
    ];

    /**
     * @param array<string,mixed> $data
     * @return array<int, array{path:string,message:string}>
     */
    public static function errors(array $data): array
    {
        $errors = [];

        $schema = trim((string)($data['schema'] ?? ''));
        if ($schema === '') {
            self::add($errors, 'schema', '缺少 schema，必须为 course/v1');
        } elseif ($schema !== self::SCHEMA) {
            self::add($errors, 'schema', '不支持的脚本版本：' . $schema . '，当前仅支持 ' . self::SCHEMA);
        }

        $meta = $data['meta'] ?? null;
        if (!is_array($meta)) {
            self::add($errors, 'meta', 'meta 必须是对象');
        } else {
            self::validateMeta($meta, $errors);
        }

        $scenes = $data['scenes'] ?? null;
        if (!is_array($scenes) || !array_is_list($scenes) || $scenes === []) {
            self::add($errors, 'scenes', 'scenes 必须是非空数组');
            return $errors;
        }
        if (count($scenes) > self::MAX_SCENES) {
            self::add($errors, 'scenes', '场景数量不能超过 ' . self::MAX_SCENES . ' 个');
            return $errors;
        }

        $sceneIds = [];
        $stepIds = ['__all__' => true];
        $blockIds = ['__all__' => true];
        $stepCount = 0;
        $blockCount = 0;

        foreach ($scenes as $sceneIndex => $scene) {
            $scenePath = 'scenes[' . $sceneIndex . ']';
            if (!is_array($scene)) {
                self::add($errors, $scenePath, '场景必须是对象');
                continue;
            }

            $sceneId = self::id($scene['id'] ?? null);
            if ($sceneId === '') {
                self::add($errors, $scenePath . '.id', '场景 id 不能为空，且只能包含字母、数字、下划线和短横线');
            } elseif (isset($sceneIds[$sceneId])) {
                self::add($errors, $scenePath . '.id', '场景 id 重复：' . $sceneId);
            } else {
                $sceneIds[$sceneId] = true;
            }

            $sceneTitle = trim((string)($scene['title'] ?? ''));
            if ($sceneTitle === '') {
                self::add($errors, $scenePath . '.title', '场景标题不能为空');
            } elseif (mb_strlen($sceneTitle) > 160) {
                self::add($errors, $scenePath . '.title', '场景标题不能超过 160 个字符');
            }

            if (($scene['summary'] ?? null) !== null && mb_strlen(trim((string)$scene['summary'])) > 255) {
                self::add($errors, $scenePath . '.summary', '场景简介不能超过 255 个字符');
            }

            $steps = $scene['steps'] ?? null;
            if (!is_array($steps) || !array_is_list($steps) || $steps === []) {
                self::add($errors, $scenePath . '.steps', '每个场景至少需要一个步骤');
                continue;
            }

            foreach ($steps as $stepIndex => $step) {
                $stepPath = $scenePath . '.steps[' . $stepIndex . ']';
                $stepCount++;
                if ($stepCount > self::MAX_STEPS) {
                    self::add($errors, $stepPath, '步骤总数不能超过 ' . self::MAX_STEPS . ' 个');
                    continue;
                }
                if (!is_array($step)) {
                    self::add($errors, $stepPath, '步骤必须是对象');
                    continue;
                }

                $stepId = self::id($step['id'] ?? null);
                if ($stepId === '') {
                    self::add($errors, $stepPath . '.id', '步骤 id 不能为空，且只能包含字母、数字、下划线和短横线');
                } elseif (isset($stepIds[$stepId])) {
                    self::add($errors, $stepPath . '.id', '步骤 id 重复：' . $stepId);
                } else {
                    $stepIds[$stepId] = true;
                }

                $stepTitle = trim((string)($step['title'] ?? ''));
                if ($stepTitle === '') {
                    self::add($errors, $stepPath . '.title', '步骤标题不能为空');
                } elseif (mb_strlen($stepTitle) > 160) {
                    self::add($errors, $stepPath . '.title', '步骤标题不能超过 160 个字符');
                }

                if (($step['summary'] ?? null) !== null && mb_strlen(trim((string)$step['summary'])) > 255) {
                    self::add($errors, $stepPath . '.summary', '步骤摘要不能超过 255 个字符');
                }

                if (array_key_exists('narration', $step)) {
                    $narration = $step['narration'];
                    if (!is_string($narration) || trim($narration) === '') {
                        self::add($errors, $stepPath . '.narration', 'narration 必须是非空字符串');
                    } elseif (mb_strlen($narration) > 5000) {
                        self::add($errors, $stepPath . '.narration', 'narration 不能超过 5000 个字符');
                    }
                }

                $next = $step['next'] ?? null;
                if ($next !== null && $next !== '') {
                    if (!is_string($next) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $next)) {
                        self::add($errors, $stepPath . '.next', 'next 必须是合法的步骤 id');
                    } elseif ($stepId !== '' && $next === $stepId) {
                        self::add($errors, $stepPath . '.next', 'next 不能指向当前步骤自身');
                    }
                }

                $blocks = $step['blocks'] ?? null;
                if (!is_array($blocks) || !array_is_list($blocks) || $blocks === []) {
                    self::add($errors, $stepPath . '.blocks', '每个步骤至少需要一个内容块');
                    continue;
                }

                foreach ($blocks as $blockIndex => $block) {
                    $blockPath = $stepPath . '.blocks[' . $blockIndex . ']';
                    $blockCount++;
                    if ($blockCount > self::MAX_BLOCKS) {
                        self::add($errors, $blockPath, '内容块总数不能超过 ' . self::MAX_BLOCKS . ' 个');
                        continue;
                    }
                    if (!is_array($block)) {
                        self::add($errors, $blockPath, '内容块必须是对象');
                        continue;
                    }

                    $blockType = strtolower(trim((string)($block['type'] ?? '')));
                    $blockId = trim((string)($block['id'] ?? ''));
                    if ($blockId !== '') {
                        if (!preg_match('/^[A-Za-z0-9_-]{1,64}$/', $blockId)) {
                            self::add($errors, $blockPath . '.id', '内容块 id 只能包含字母、数字、下划线和短横线');
                        } elseif (isset($blockIds[$blockId])) {
                            self::add($errors, $blockPath . '.id', '内容块 id 重复：' . $blockId);
                        } else {
                            $blockIds[$blockId] = true;
                        }
                    } elseif (in_array($blockType, self::INTERACTIVE_BLOCK_TYPES, true)) {
                        self::add($errors, $blockPath . '.id', $blockType . ' 内容块必须填写稳定 id');
                    }

                    self::validateBlock($block, $blockPath, $errors);
                }
            }
        }

        self::validateNavigation($scenes, $errors);

        return $errors;
    }

    /**
     * 不阻断保存/发布的提醒。
     *
     * @param array<string,mixed> $data
     * @return array<int, array{path:string,message:string}>
     */
    public static function warnings(array $data): array
    {
        $warnings = [];

        self::unknownKeys($data, ['schema', 'meta', 'scenes'], '', $warnings);

        $meta = $data['meta'] ?? null;
        if (is_array($meta)) {
            self::unknownKeys($meta, self::META_FIELDS, 'meta', $warnings);
            if (trim((string)($meta['summary'] ?? '')) === '') {
                self::add($warnings, 'meta.summary', '建议填写 meta.summary，便于列表和课程页展示');
            }
        }

        $scenes = $data['scenes'] ?? null;
        if (!is_array($scenes)) {
            return $warnings;
        }

        foreach ($scenes as $sceneIndex => $scene) {
            if (!is_array($scene)) {
                continue;
            }
            $scenePath = 'scenes[' . $sceneIndex . ']';
            self::unknownKeys($scene, self::SCENE_FIELDS, $scenePath, $warnings);

            $steps = $scene['steps'] ?? null;
            if (!is_array($steps)) {
                continue;
            }

            foreach ($steps as $stepIndex => $step) {
                if (!is_array($step)) {
                    continue;
                }
                $stepPath = $scenePath . '.steps[' . $stepIndex . ']';
                self::unknownKeys($step, self::STEP_FIELDS, $stepPath, $warnings);

                $blocks = $step['blocks'] ?? null;
                if (!is_array($blocks)) {
                    continue;
                }

                $needsNarration = false;
                foreach ($blocks as $blockIndex => $block) {
                    if (!is_array($block)) {
                        continue;
                    }
                    $blockPath = $stepPath . '.blocks[' . $blockIndex . ']';
                    $type = strtolower(trim((string)($block['type'] ?? '')));
                    $allowed = self::BLOCK_FIELDS[$type] ?? [];
                    self::unknownKeys($block, array_merge(['id', 'type'], $allowed), $blockPath, $warnings);

                    if ($type === 'code' || in_array($type, self::INTERACTIVE_BLOCK_TYPES, true)) {
                        $needsNarration = true;
                    }

                    if ($type !== 'quiz') {
                        continue;
                    }

                    $options = $block['options'] ?? null;
                    if (!is_array($options) || $options === []) {
                        continue;
                    }
                    $hasObject = false;
                    $hasString = false;
                    foreach ($options as $option) {
                        if (is_array($option)) {
                            $hasObject = true;
                        } elseif (is_string($option)) {
                            $hasString = true;
                        }
                    }
                    $multiple = ($block['multiple'] ?? false) === true;
                    if ($hasObject && !$hasString && !$multiple && !is_string($block['answer'] ?? null)) {
                        self::add($warnings, $blockPath . '.answer', '对象选项的 answer 建议使用选项 id');
                    }
                    if ($hasString && !$hasObject) {
                        self::add($warnings, $blockPath . '.options', '检测到 legacy 字符串选项，建议迁移为带 id 的对象选项');
                    }
                }

                if ($needsNarration && trim((string)($step['narration'] ?? '')) === '') {
                    self::add($warnings, $stepPath . '.narration', '步骤包含代码或题目，建议填写 narration，避免朗读代码和选项');
                }
            }
        }

        return $warnings;
    }

    /**
     * @param array<string,mixed> $meta
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateMeta(array $meta, array &$errors): void
    {
        $title = trim((string)($meta['title'] ?? ''));
        if ($title === '') {
            self::add($errors, 'meta.title', '脚本标题不能为空');
        } elseif (mb_strlen($title) > 160) {
            self::add($errors, 'meta.title', '脚本标题不能超过 160 个字符');
        }

        $summary = trim((string)($meta['summary'] ?? ''));
        if (mb_strlen($summary) > 255) {
            self::add($errors, 'meta.summary', '脚本简介不能超过 255 个字符');
        }

        if (($meta['cover'] ?? null) !== null && $meta['cover'] !== '') {
            $cover = (string)$meta['cover'];
            if (RichTextSanitizer::url($cover) === '') {
                self::add($errors, 'meta.cover', '封面地址不合法');
            }
        }

        if (($meta['subjectid'] ?? null) !== null && $meta['subjectid'] !== '') {
            if (!is_numeric($meta['subjectid']) || (int)$meta['subjectid'] < 0) {
                self::add($errors, 'meta.subjectid', '科目 ID 必须是非负整数');
            }
        }

        $tags = $meta['tags'] ?? null;
        if ($tags !== null) {
            if (!is_array($tags) || !array_is_list($tags)) {
                self::add($errors, 'meta.tags', 'tags 必须是数组');
            } else {
                foreach ($tags as $index => $tag) {
                    if (!is_string($tag) || trim($tag) === '' || mb_strlen(trim($tag)) > 30) {
                        self::add($errors, 'meta.tags[' . $index . ']', '标签必须是非空字符串，且不超过 30 个字符');
                    }
                }
            }
        }

        if (($meta['locale'] ?? null) !== null && $meta['locale'] !== '') {
            $locale = trim((string)$meta['locale']);
            if (!preg_match('/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})*$/', $locale)) {
                self::add($errors, 'meta.locale', 'locale 必须是合法的语言标签，例如 zh-CN');
            }
        }

        if (($meta['level'] ?? null) !== null && $meta['level'] !== '') {
            $level = trim((string)$meta['level']);
            if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) {
                self::add($errors, 'meta.level', 'level 只能是 beginner、intermediate、advanced');
            }
        }

        if (($meta['estimatedMinutes'] ?? null) !== null && $meta['estimatedMinutes'] !== '') {
            $minutes = filter_var($meta['estimatedMinutes'], FILTER_VALIDATE_INT);
            if ($minutes === false || $minutes < 1 || $minutes > 600) {
                self::add($errors, 'meta.estimatedMinutes', 'estimatedMinutes 必须是 1–600 的整数');
            }
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateBlock(array $block, string $path, array &$errors): void
    {
        $type = strtolower(trim((string)($block['type'] ?? '')));
        if ($type === '') {
            self::add($errors, $path . '.type', '内容块 type 不能为空');
            return;
        }
        if (!in_array($type, self::BLOCK_TYPES, true)) {
            self::add($errors, $path . '.type', '不支持的内容块类型：' . $type);
            return;
        }

        switch ($type) {
            case 'markdown':
                self::requireText($block, 'content', $path, $errors, 50000, 'Markdown 内容');
                break;
            case 'image':
                self::requireUrl($block, 'src', $path, $errors, '资源地址');
                self::requireText($block, 'alt', $path, $errors, 300, '图片 alt');
                self::optionalText($block, 'caption', $path, $errors, 255, '图片说明');
                break;
            case 'video':
                self::requireUrl($block, 'src', $path, $errors, '资源地址');
                if (($block['poster'] ?? null) !== null && $block['poster'] !== '') {
                    self::requireUrl($block, 'poster', $path, $errors, '视频封面地址');
                }
                self::optionalText($block, 'title', $path, $errors, 160, '视频标题');
                break;
            case 'audio':
                self::requireUrl($block, 'src', $path, $errors, '资源地址');
                self::optionalText($block, 'title', $path, $errors, 160, '音频标题');
                self::optionalText($block, 'transcript', $path, $errors, 50000, '音频文字稿');
                break;
            case 'quiz':
                self::validateQuiz($block, $path, $errors);
                break;
            case 'callout':
                self::requireText($block, 'content', $path, $errors, 50000, '提示内容');
                self::optionalText($block, 'title', $path, $errors, 160, '提示标题');
                $variant = trim((string)($block['variant'] ?? 'info'));
                if (!in_array($variant, ['info', 'warning', 'success', 'danger'], true)) {
                    self::add($errors, $path . '.variant', '提示类型只能是 info、warning、success、danger');
                }
                break;
            case 'code':
                self::optionalText($block, 'language', $path, $errors, 24, '代码语言');
                self::requireText($block, 'content', $path, $errors, 30000, '代码内容');
                break;
            case 'divider':
                break;
            case 'table':
                self::validateTable($block, $path, $errors);
                break;
            case 'flashcard':
                self::requireText($block, 'front', $path, $errors, 1000, '卡片正面');
                self::requireText($block, 'back', $path, $errors, 1000, '卡片背面');
                self::optionalText($block, 'hint', $path, $errors, 300, '卡片提示');
                break;
            case 'fill':
                self::validateFill($block, $path, $errors);
                break;
            case 'attachment':
                self::requireUrl($block, 'src', $path, $errors, '附件地址');
                self::requireText($block, 'title', $path, $errors, 160, '附件标题');
                self::optionalText($block, 'description', $path, $errors, 500, '附件说明');
                break;
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateTable(array $block, string $path, array &$errors): void
    {
        $headers = $block['headers'] ?? null;
        if (!is_array($headers) || !array_is_list($headers) || count($headers) < 1 || count($headers) > 6) {
            self::add($errors, $path . '.headers', '表头必须是 1 到 6 列的数组');
            return;
        }

        $columnCount = count($headers);
        foreach ($headers as $index => $header) {
            if (!is_string($header) || trim($header) === '') {
                self::add($errors, $path . '.headers[' . $index . ']', '表头不能为空');
            } elseif (mb_strlen(trim($header)) > 160) {
                self::add($errors, $path . '.headers[' . $index . ']', '表头不能超过 160 个字符');
            }
        }

        $rows = $block['rows'] ?? null;
        if (!is_array($rows) || !array_is_list($rows) || count($rows) < 1 || count($rows) > 30) {
            self::add($errors, $path . '.rows', '表格必须有 1 到 30 行数据');
            return;
        }

        foreach ($rows as $rowIndex => $row) {
            if (!is_array($row) || !array_is_list($row)) {
                self::add($errors, $path . '.rows[' . $rowIndex . ']', '每一行必须是数组');
                continue;
            }
            if (count($row) !== $columnCount) {
                self::add($errors, $path . '.rows[' . $rowIndex . ']', '每一行必须与表头列数一致');
                continue;
            }
            foreach ($row as $cellIndex => $cell) {
                if (!is_scalar($cell)) {
                    self::add($errors, $path . '.rows[' . $rowIndex . '][' . $cellIndex . ']', '单元格必须是字符串或数字');
                } elseif (mb_strlen(trim((string)$cell)) > 500) {
                    self::add($errors, $path . '.rows[' . $rowIndex . '][' . $cellIndex . ']', '单元格不能超过 500 个字符');
                }
            }
        }

        if (($block['caption'] ?? null) !== null && mb_strlen(trim((string)$block['caption'])) > 255) {
            self::add($errors, $path . '.caption', '表格说明不能超过 255 个字符');
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateFill(array $block, string $path, array &$errors): void
    {
        $question = trim((string)($block['question'] ?? ''));
        if ($question === '') {
            self::add($errors, $path . '.question', '题目不能为空');
        } elseif (mb_strlen($question) > 1000) {
            self::add($errors, $path . '.question', '题目不能超过 1000 个字符');
        }

        $caseSensitive = $block['caseSensitive'] ?? false;
        if (!is_bool($caseSensitive)) {
            self::add($errors, $path . '.caseSensitive', 'caseSensitive 必须是布尔值');
        }

        $answers = $block['answers'] ?? null;
        if (!is_array($answers) || !array_is_list($answers) || count($answers) < 1 || count($answers) > 6) {
            self::add($errors, $path . '.answers', '答案必须是 1 到 6 项的数组');
        } else {
            $normalized = [];
            foreach ($answers as $index => $answer) {
                if (!is_string($answer) || trim($answer) === '') {
                    self::add($errors, $path . '.answers[' . $index . ']', '答案不能为空');
                    continue;
                }
                $trimmed = trim($answer);
                if (mb_strlen($trimmed) > 200) {
                    self::add($errors, $path . '.answers[' . $index . ']', '答案不能超过 200 个字符');
                    continue;
                }
                $key = is_bool($caseSensitive) && $caseSensitive ? $trimmed : mb_strtolower($trimmed);
                if (isset($normalized[$key])) {
                    self::add($errors, $path . '.answers[' . $index . ']', '答案重复：' . $trimmed);
                    continue;
                }
                $normalized[$key] = true;
            }
        }

        self::optionalText($block, 'placeholder', $path, $errors, 120, '输入提示');
        self::optionalText($block, 'explanation', $path, $errors, 2000, '解析说明');
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateQuiz(array $block, string $path, array &$errors): void
    {
        $question = trim((string)($block['question'] ?? ''));
        if ($question === '') {
            self::add($errors, $path . '.question', '题目不能为空');
        } elseif (mb_strlen($question) > 1000) {
            self::add($errors, $path . '.question', '题目不能超过 1000 个字符');
        }

        $multiple = $block['multiple'] ?? false;
        if (!is_bool($multiple)) {
            self::add($errors, $path . '.multiple', 'multiple 必须是布尔值');
            $multiple = false;
        }

        $options = $block['options'] ?? null;
        if (!is_array($options) || !array_is_list($options) || count($options) < 2 || count($options) > 8) {
            self::add($errors, $path . '.options', '选项必须是 2 到 8 项的数组');
            return;
        }

        $hasObject = false;
        $hasString = false;
        foreach ($options as $option) {
            if (is_array($option)) {
                $hasObject = true;
            } elseif (is_string($option)) {
                $hasString = true;
            }
        }
        if ($hasObject && $hasString) {
            self::add($errors, $path . '.options', '选项不能混用字符串和对象两种格式');
            return;
        }

        if ($hasObject) {
            self::validateObjectQuiz($block, $options, $multiple, $path, $errors);
        } else {
            if ($multiple) {
                self::add($errors, $path . '.multiple', '多选题仅支持带 id 的对象选项，不支持 legacy 字符串选项');
            }
            self::validateLegacyQuiz($block, $options, $path, $errors);
        }

        if (($block['explanation'] ?? null) !== null) {
            if (!is_string($block['explanation'])) {
                self::add($errors, $path . '.explanation', '解析说明必须是字符串');
            } elseif (mb_strlen((string)$block['explanation']) > 2000) {
                self::add($errors, $path . '.explanation', '解析说明不能超过 2000 个字符');
            }
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int,mixed> $options
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateObjectQuiz(array $block, array $options, bool $multiple, string $path, array &$errors): void
    {
        $optionIds = [];
        foreach ($options as $index => $option) {
            if (!is_array($option)) {
                self::add($errors, $path . '.options[' . $index . ']', '选项必须是对象');
                continue;
            }
            $optionId = self::id($option['id'] ?? null);
            if ($optionId === '') {
                self::add($errors, $path . '.options[' . $index . '].id', '选项 id 不能为空，且只能包含字母、数字、下划线和短横线');
            } elseif (isset($optionIds[$optionId])) {
                self::add($errors, $path . '.options[' . $index . '].id', '选项 id 重复：' . $optionId);
            } else {
                $optionIds[$optionId] = true;
            }

            $optionText = trim((string)($option['text'] ?? ''));
            if ($optionText === '') {
                self::add($errors, $path . '.options[' . $index . '].text', '选项内容不能为空');
            } elseif (mb_strlen($optionText) > 500) {
                self::add($errors, $path . '.options[' . $index . '].text', '选项内容不能超过 500 个字符');
            }
        }

        $answer = $block['answer'] ?? null;
        if (!$multiple) {
            if (!is_string($answer) || self::id($answer) === '') {
                self::add($errors, $path . '.answer', '单选题的 answer 必须是选项 id');
                return;
            }
            if (!isset($optionIds[$answer])) {
                self::add($errors, $path . '.answer', 'answer 必须指向本题中已存在的选项 id');
            }
            return;
        }

        if (!is_array($answer) || !array_is_list($answer)) {
            self::add($errors, $path . '.answer', '多选题的 answer 必须是选项 id 数组');
            return;
        }
        if (count($answer) < 2) {
            self::add($errors, $path . '.answer', '多选题至少需要 2 个正确选项');
        }
        if (count($answer) > count($options)) {
            self::add($errors, $path . '.answer', '正确选项数量不能超过本题选项数量');
        }

        $seen = [];
        foreach ($answer as $index => $answerId) {
            if (!is_string($answerId) || self::id($answerId) === '') {
                self::add($errors, $path . '.answer[' . $index . ']', '正确选项必须是选项 id');
                continue;
            }
            if (isset($seen[$answerId])) {
                self::add($errors, $path . '.answer[' . $index . ']', '正确选项重复：' . $answerId);
                continue;
            }
            $seen[$answerId] = true;
            if (!isset($optionIds[$answerId])) {
                self::add($errors, $path . '.answer[' . $index . ']', '答案必须指向本题中已存在的选项 id');
            }
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int,mixed> $options
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateLegacyQuiz(array $block, array $options, string $path, array &$errors): void
    {
        foreach ($options as $index => $option) {
            if (!is_string($option) || trim($option) === '') {
                self::add($errors, $path . '.options[' . $index . ']', '选项内容不能为空');
            } elseif (mb_strlen(trim($option)) > 500) {
                self::add($errors, $path . '.options[' . $index . ']', '选项内容不能超过 500 个字符');
            }
        }

        $answer = $block['answer'] ?? null;
        if (!is_numeric($answer) || (int)$answer < 0 || (int)$answer >= count($options)) {
            self::add($errors, $path . '.answer', 'legacy 选项的 answer 必须是有效选项下标');
        }
    }

    /**
     * @param array<int,array<string,mixed>> $scenes
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function validateNavigation(array $scenes, array &$errors): void
    {
        foreach ($scenes as $sceneIndex => $scene) {
            if (!is_array($scene) || !is_array($scene['steps'] ?? null)) {
                continue;
            }

            $positions = [];
            $lastIndex = count($scene['steps']) - 1;
            foreach ($scene['steps'] as $index => $step) {
                if (!is_array($step)) {
                    continue;
                }
                $id = self::id($step['id'] ?? null);
                if ($id !== '') {
                    $positions[$id] = $index;
                }
            }

            foreach ($scene['steps'] as $index => $step) {
                if (!is_array($step)) {
                    continue;
                }
                $next = $step['next'] ?? null;
                if (!is_string($next) || $next === '' || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $next)) {
                    continue;
                }

                $path = 'scenes[' . $sceneIndex . '].steps[' . $index . '].next';
                if ($index === $lastIndex) {
                    self::add($errors, $path, '最后一步不能填写 next');
                    continue;
                }
                if (!isset($positions[$next])) {
                    self::add($errors, $path, 'next 必须指向当前场景内的步骤');
                    continue;
                }
                if ($positions[$next] <= $index) {
                    self::add($errors, $path, 'next 只能指向当前步骤之后的步骤');
                }
            }
        }
    }

    /**
     * @param array<string,mixed> $item
     * @param array<int,string> $allowed
     * @param array<int, array{path:string,message:string}> $warnings
     */
    private static function unknownKeys(array $item, array $allowed, string $prefix, array &$warnings): void
    {
        foreach (array_keys($item) as $key) {
            $key = (string)$key;
            if (!in_array($key, $allowed, true)) {
                $path = $prefix === '' ? $key : $prefix . '.' . $key;
                self::add($warnings, $path, '未识别的字段，请检查拼写或确认是否为未来字段');
            }
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function requireText(
        array $block,
        string $field,
        string $path,
        array &$errors,
        int $maxLength,
        string $label
    ): void {
        $value = $block[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            self::add($errors, $path . '.' . $field, $label . '不能为空');
            return;
        }
        if (mb_strlen($value) > $maxLength) {
            self::add($errors, $path . '.' . $field, $label . '不能超过 ' . $maxLength . ' 个字符');
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function optionalText(
        array $block,
        string $field,
        string $path,
        array &$errors,
        int $maxLength,
        string $label
    ): void {
        if (!array_key_exists($field, $block) || $block[$field] === null || $block[$field] === '') {
            return;
        }
        if (!is_string($block[$field])) {
            self::add($errors, $path . '.' . $field, $label . '必须是字符串');
            return;
        }
        if (mb_strlen($block[$field]) > $maxLength) {
            self::add($errors, $path . '.' . $field, $label . '不能超过 ' . $maxLength . ' 个字符');
        }
    }

    /**
     * @param array<string,mixed> $block
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function requireUrl(array $block, string $field, string $path, array &$errors, string $label): void
    {
        $value = $block[$field] ?? null;
        if (!is_string($value) || trim($value) === '') {
            self::add($errors, $path . '.' . $field, $label . '不能为空');
            return;
        }
        if (RichTextSanitizer::url($value) === '') {
            self::add($errors, $path . '.' . $field, $label . '不合法');
        }
    }

    private static function id(mixed $value): string
    {
        $id = trim((string)$value);
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) ? $id : '';
    }

    /**
     * @param array<int, array{path:string,message:string}> $errors
     */
    private static function add(array &$errors, string $path, string $message): void
    {
        $errors[] = ['path' => $path, 'message' => $message];
    }
}
