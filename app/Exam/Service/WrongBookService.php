<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\App\Exam\Service\Model\Subject;

/**
 * 错题本：把 x2_exam_answer 的错题记录组装成前端可直接渲染的结构。
 *
 * 只负责取数和整形，判题口径仍归 AnswerService / PracticeJudgeService。
 */
class WrongBookService
{
    /**
     * 题型元数据：questid => 名称、是否选择类、是否主观题。
     *
     * @return array<int, array{id:int,name:string,sort:int,choice:int,isChoice:bool,isMastery:bool}>
     */
    public static function typeMap(): array
    {
        static $types = null;
        if ($types !== null) {
            return $types;
        }
        $types = [];
        foreach (QuestionType::getAll() as $type) {
            $choice = intval($type['questchoice'] ?? 0);
            $sort = intval($type['questsort'] ?? 0);
            $types[intval($type['questid'])] = [
                'id' => intval($type['questid']),
                'name' => (string)($type['questype'] ?? ''),
                'sort' => $sort,
                'choice' => $choice,
                'isChoice' => in_array($choice, [1, 2, 3], true),
                'isMastery' => $sort === 1,
            ];
        }
        return $types;
    }

    /**
     * 考场科目配置的题型白名单（subjectsetting 存题型 ID 数组）。
     *
     * 科目未配置或配置无效时返回空数组，表示不限题型。
     *
     * @return int[]
     */
    public static function allowedTypeIds(int $subjectId): array
    {
        static $cache = [];
        if (array_key_exists($subjectId, $cache)) {
            return $cache[$subjectId];
        }
        if ($subjectId <= 0) {
            return $cache[$subjectId] = [];
        }
        $subject = Subject::find($subjectId);
        $setting = $subject ? ($subject->subjectsetting ?? '') : '';
        if (is_string($setting)) {
            $setting = json_decode($setting, true);
        }
        if (!is_array($setting)) {
            return $cache[$subjectId] = [];
        }
        $types = self::typeMap();
        $ids = [];
        foreach ($setting as $rawId) {
            $typeId = intval($rawId);
            if ($typeId > 0 && isset($types[$typeId]) && !in_array($typeId, $ids, true)) {
                $ids[] = $typeId;
            }
        }
        return $cache[$subjectId] = $ids;
    }

    /**
     * 题型筛选选项，第一项固定为「全部题型」。
     *
     * @param int[] $allowedIds 题型白名单，空表示不限
     * @return array<int, array{id:int,name:string}>
     */
    public static function typeTabs(array $allowedIds = []): array
    {
        $allowed = array_values(array_unique(array_filter(array_map('intval', $allowedIds), static fn ($id) => $id > 0)));
        $items = [['id' => 0, 'name' => '全部题型']];
        foreach (self::typeMap() as $type) {
            if ($type['name'] === '') {
                continue;
            }
            if ($allowed && !in_array($type['id'], $allowed, true)) {
                continue;
            }
            $items[] = ['id' => $type['id'], 'name' => $type['name']];
        }
        return $items;
    }

    /**
     * 分页取错题。
     *
     * @param int[] $allowedIds 题型白名单，空表示不限
     * @return array{data:array,total:int,page:int,limit:int}
     */
    public static function list(int $userId, int $basicId, string $status, int $typeId, int $page, int $limit, array $allowedIds = []): array
    {
        $result = AnswerService::wrongQuery($userId, $basicId, $status, $typeId, $allowedIds)->paginate($page, $limit);
        return [
            'data' => self::rows((array)($result['data'] ?? [])),
            'total' => intval($result['total'] ?? 0),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 导出用：一次最多取 $limit 条，默认 100。
     *
     * @param int[] $allowedIds
     */
    public static function exportRows(int $userId, int $basicId, string $status, int $typeId, int $limit = 100, array $allowedIds = []): array
    {
        $rows = AnswerService::wrongQuery($userId, $basicId, $status, $typeId, $allowedIds)->limit(max(1, $limit))->get();
        return self::rows((array)$rows);
    }

    /**
     * 批量整形，避免逐行查知识点和材料题父题。
     *
     * @param array<int, array<string, mixed>> $rawRows
     * @return array<int, array<string, mixed>>
     */
    public static function rows(array $rawRows): array
    {
        if (!$rawRows) {
            return [];
        }
        $types = self::typeMap();

        $pointIds = [];
        $parentIds = [];
        foreach ($rawRows as $row) {
            $pointIds[] = intval($row['eanswerpointid'] ?? 0);
            $parentId = intval($row['questionparent'] ?? 0);
            if ($parentId > 0) {
                $parentIds[] = $parentId;
            }
        }
        $points = self::titles(Point::getQuery()->whereIn('pointid', array_values(array_unique($pointIds)))->get(), 'pointid', 'point');
        $parents = $parentIds
            ? self::titles(Question::getQuery()->whereIn('questionid', array_values(array_unique($parentIds)))->get(), 'questionid', 'question')
            : [];

        $rows = [];
        foreach ($rawRows as $row) {
            $rows[] = self::formatRow($row, $types, $points, $parents);
        }
        return $rows;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $types
     * @param array<int, string> $points
     * @param array<int, string> $parents
     * @return array<string, mixed>
     */
    private static function formatRow(array $row, array $types, array $points, array $parents): array
    {
        $typeId = intval($row['questiontype'] ?? 0);
        $type = $types[$typeId] ?? [
            'id' => $typeId,
            'name' => '未知题型',
            'sort' => 0,
            'choice' => 1,
            'isChoice' => true,
            'isMastery' => false,
        ];

        $answer = trim((string)($row['questionanswer'] ?? ''));
        if ($type['isChoice']) {
            $answer = ExamService::normalizeChoiceAnswer($answer);
        }

        $lastText = trim((string)($row['eanswerlasttext'] ?? ''));
        if ($type['isChoice'] && $lastText !== '') {
            $lastText = ExamService::normalizeChoiceAnswer($lastText);
        }

        $pointId = intval($row['eanswerpointid'] ?? 0);
        $parentId = intval($row['questionparent'] ?? 0);
        $mastered = intval($row['eanswerlastcorrect'] ?? 0) === 1;
        $isMastery = (bool)$type['isMastery'];

        return [
            'answerid' => intval($row['eanswerid'] ?? 0),
            'id' => intval($row['eanswerquestionid'] ?? 0),
            'pointId' => $pointId,
            'pointName' => (string)($points[$pointId] ?? ''),
            'typeId' => $typeId,
            'typeName' => (string)$type['name'],
            'tagClass' => RenderService::typeTagClass($typeId),
            'levelName' => RenderService::levelName(intval($row['questionlevel'] ?? 1)),
            'questsort' => intval($type['sort']),
            'questchoice' => intval($type['choice']),
            'isChoice' => (bool)$type['isChoice'],
            'isMastery' => $isMastery,
            'content' => (string)($row['question'] ?? ''),
            'parentContent' => $parentId > 0 ? (string)($parents[$parentId] ?? '') : '',
            'options' => $type['isChoice'] ? self::options($row['questionhtml'] ?? '', $answer, $row['questionselect'] ?? '') : [],
            'answer' => $isMastery ? '' : $answer,
            'showCorrectAnswer' => !$isMastery,
            'answerTip' => $isMastery ? '本题为主观题，按掌握情况判定：掌握记为答对，未掌握记为答错。' : '',
            'lastAnswer' => $lastText,
            'lastAnswerEmpty' => $lastText === '',
            'explain' => (string)($row['questiondescribe'] ?? ''),
            'attempts' => intval($row['eanswertimes'] ?? 0),
            'wrongCount' => intval($row['eanswerwrongcount'] ?? 0),
            'mastered' => $mastered,
            'statusText' => $mastered ? '已掌握' : '待重做',
            'lastTime' => intval($row['eanswerlasttime'] ?? 0),
            'timeText' => RenderService::dateText(intval($row['eanswerlasttime'] ?? 0) ?: null),
            'redo' => ['pointId' => $pointId, 'questionId' => intval($row['eanswerquestionid'] ?? 0)],
        ];
    }

    /**
     * 选项列表：questionhtml 正常是 JSON 数组，历史数据可能是换行分隔的纯文本。
     *
     * 选项文本自带「A. 」这类前缀时统一去掉，字母由 letter 字段单独给出。
     *
     * @return array<int, array{letter:string,text:string,correct:bool}>
     */
    public static function options(mixed $html, string $answer, mixed $select = null): array
    {
        $items = self::optionItems($html);
        if (!$items) {
            $items = self::optionItems($select);
        }

        $letters = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z'];
        $answerLetters = str_split($answer);
        $options = [];
        foreach ($items as $index => $item) {
            $letter = $letters[$index] ?? '';
            if ($letter === '') {
                break;
            }
            $text = self::stripOptionPrefix(is_array($item) ? (string)($item['text'] ?? $item['value'] ?? '') : (string)$item);
            if ($text === '') {
                continue;
            }
            $options[] = [
                'letter' => $letter,
                'text' => $text,
                'correct' => in_array($letter, $answerLetters, true),
            ];
        }
        return $options;
    }

    /**
     * 把 questionhtml / questionselect 统一成选项数组。
     *
     * @return array<int, mixed>
     */
    private static function optionItems(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values($raw);
        }
        $text = trim((string)$raw);
        if ($text === '') {
            return [];
        }
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return array_values($decoded);
        }
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text) ?: [])));
    }

    /**
     * 去掉选项文本行首的「A. 」「A、」「A．」等字母前缀。
     */
    private static function stripOptionPrefix(string $text): string
    {
        $text = trim($text);
        // 只有「单字母 + 分隔符」开头才算前缀，避免误伤 “A型血” 这类正文
        return (string)preg_replace('/^[A-Za-z]\s*[.．、:：)）]\s*(?=\S)/u', '', $text);
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, string>
     */
    private static function titles(array $rows, string $keyField, string $textField): array
    {
        $map = [];
        foreach ($rows as $row) {
            $map[intval($row[$keyField] ?? 0)] = (string)($row[$textField] ?? '');
        }
        return $map;
    }
}