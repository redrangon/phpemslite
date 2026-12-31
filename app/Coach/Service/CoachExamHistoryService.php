<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Exam\Service\Model\QuestionType;

/**
 * 阶段考试成绩单与成绩列表视图。
 *
 * 学员端只在阶段已通过（或成绩已出分）时看到正确答案；
 * 后台阅卷需要原始题目与作答，直接按 $withAnswer 放开。
 */
final class CoachExamHistoryService
{
    /**
     * 成绩单。
     *
     * @return array<string,mixed>
     */
    public static function result(int $cehId, bool $withAnswer): array
    {
        $history = CoachExamHistory::find($cehId);
        if (!$history->cehid) {
            throw new \InvalidArgumentException('成绩记录不存在');
        }
        $detail = CoachExamService::findDetail($cehId);
        $setting = json_decode((string)$detail->cehdsetting, true) ?: [];
        $groups = json_decode((string)$detail->cehdquestion, true) ?: [];
        $scores = json_decode((string)$detail->cehdscores, true) ?: [];
        $answers = json_decode((string)$detail->cehdanswer, true) ?: [];
        $types = array_column(QuestionType::getAll(), null, 'questid');
        $questionScore = (array)($setting['questionScore'] ?? []);

        $questions = [];
        // 试卷分析：按题型汇总题数/答对/满分/得分，答案未开放时只统计题数与满分
        $typeRows = [];
        $tally = static function (int $typeId, array $question) use (&$typeRows, $types, $scores, $questionScore, $answers, $withAnswer): void {
            if (!isset($typeRows[$typeId])) {
                $typeRows[$typeId] = [
                    'typeId' => $typeId,
                    'typeName' => (string)($types[$typeId]['questype'] ?? ''),
                    'count' => 0,
                    'rightCount' => 0,
                    'totalScore' => 0.0,
                    'gotScore' => 0.0,
                ];
            }
            $questionId = (int)($question['questionid'] ?? 0);
            $typeRows[$typeId]['count']++;
            $typeRows[$typeId]['totalScore'] += (float)($questionScore[$questionId] ?? 0);
            $typeRows[$typeId]['gotScore'] += (float)($scores[$questionId] ?? 0);
            if ($withAnswer) {
                $answer = $answers[$questionId] ?? '';
                if (is_array($answer)) {
                    $answer = implode('', $answer);
                }
                $right = (string)($question['questionanswer'] ?? '');
                if ($right !== '' && \PHPEMS\App\Exam\Service\ExamService::normalizeChoiceAnswer($right)
                    === \PHPEMS\App\Exam\Service\ExamService::normalizeChoiceAnswer((string)$answer)) {
                    $typeRows[$typeId]['rightCount']++;
                }
            }
        };
        foreach ($groups as $typeId => $group) {
            foreach ((array)($group['questions'] ?? []) as $question) {
                $questions[] = self::formatQuestion($question, (int)$typeId, $types, $scores, $answers, $withAnswer);
                $tally((int)$typeId, $question);
            }
            foreach ((array)($group['rowsQuestions'] ?? []) as $rows) {
                $parent = (array)($rows['question'] ?? []);
                foreach ((array)($rows['children'] ?? []) as $index => $question) {
                    $question['parent'] = $parent;
                    $question['childindex'] = (int)$index;
                    $questions[] = self::formatQuestion($question, (int)$typeId, $types, $scores, $answers, $withAnswer);
                    $tally((int)$typeId, $question);
                }
            }
        }
        $typeList = [];
        foreach ($typeRows as $row) {
            $row['rightCount'] = $withAnswer ? (int)$row['rightCount'] : null;
            $row['accuracy'] = $withAnswer && (int)$row['count'] > 0
                ? round((int)$row['rightCount'] * 100 / (int)$row['count'], 1)
                : null;
            $row['totalScore'] = round((float)$row['totalScore'], 1);
            $row['gotScore'] = round((float)$row['gotScore'], 1);
            $typeList[] = $row;
        }

        $statusText = (int)$history->cehneedresit === 1
            ? '作废'
            : ((int)$history->cehstatus === 0 ? '待阅卷' : ((int)$history->cehispass === 1 ? '已通过' : '未通过'));

        return [
            'id' => (int)$history->cehid,
            'stageId' => (int)$history->cehstageid,
            'exam' => (string)$history->cehexam,
            'score' => (float)$history->cehscore,
            'passMark' => (float)($setting['passMark'] ?? 0),
            'isPass' => (int)$history->cehispass === 1,
            'status' => (int)$history->cehstatus,
            'statusText' => $statusText,
            'needResit' => (int)$history->cehneedresit === 1,
            'startTime' => (int)$history->cehstarttime,
            'startText' => date('Y-m-d H:i', (int)$history->cehstarttime),
            'time' => (int)$history->cehtime,
            'timeText' => (int)$history->cehtime > 0 ? (int)round((int)$history->cehtime / 60) . '分钟' : '—',
            'teacher' => (string)$history->cehteacher,
            'questions' => $questions,
            'typeRows' => $typeList,
            'withAnswer' => $withAnswer,
        ];
    }

    /**
     * 后台成绩列表。
     *
     * @param array{stageid?:int,projectid?:int,enrollid?:int,passport?:string,status?:int} $filter
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,limit:int}
     */
    public static function adminList(array $filter, int $page = 1, int $limit = 20): array
    {
        $query = CoachExamHistory::getQuery();
        if ((int)($filter['stageid'] ?? 0) > 0) {
            $query->where('cehstageid', (int)$filter['stageid']);
        }
        if ((int)($filter['projectid'] ?? 0) > 0) {
            $stageIds = CoachStage::getQuery()
                ->select(['csid'])
                ->where('csprojectid', (int)$filter['projectid'])
                ->get();
            $ids = array_map(static fn(array $row): int => (int)$row['csid'], $stageIds);
            if ($ids === []) {
                return ['items' => [], 'total' => 0, 'page' => max(1, $page), 'limit' => max(1, min(100, $limit))];
            }
            $query->whereIn('cehstageid', $ids);
        }
        if ((int)($filter['enrollid'] ?? 0) > 0) {
            $query->where('cehenrollid', (int)$filter['enrollid']);
        }
        if ((string)($filter['passport'] ?? '') !== '') {
            $query->where('cehpassport', 'like', '%' . trim((string)$filter['passport']) . '%');
        }
        if (isset($filter['status']) && $filter['status'] !== '' && $filter['status'] !== null) {
            $query->where('cehstatus', (int)$filter['status']);
        }
        $total = (clone $query)->count();
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $rows = $query->orderBy('cehid', 'DESC')
            ->offset(($page - 1) * $limit)
            ->limit($limit)
            ->get();
        $items = [];
        $stageIds = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['cehstageid'], $rows)));
        $stageNames = [];
        if ($stageIds !== []) {
            foreach (CoachStage::getQuery()->select(['csid', 'csname'])->whereIn('csid', $stageIds)->get() as $stage) {
                $stageNames[(int)$stage['csid']] = (string)$stage['csname'];
            }
        }
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int)$row['cehid'],
                'passport' => (string)$row['cehpassport'],
                'exam' => (string)$row['cehexam'],
                'stageId' => (int)$row['cehstageid'],
                'stageName' => (string)($stageNames[(int)$row['cehstageid']] ?? ''),
                'enrollId' => (int)$row['cehenrollid'],
                'score' => (float)$row['cehscore'],
                'isPass' => (int)$row['cehispass'] === 1,
                'status' => (int)$row['cehstatus'],
                'statusText' => (int)$row['cehstatus'] === 0 ? '待阅卷' : ((int)$row['cehispass'] === 1 ? '已通过' : '未通过'),
                'time' => (int)$row['cehtime'],
                'startText' => date('Y-m-d H:i', (int)$row['cehstarttime']),
                'teacher' => (string)$row['cehteacher'],
            ];
        }
        return ['items' => $items, 'total' => (int)$total, 'page' => $page, 'limit' => $limit];
    }

    /**
     * @param array<string,mixed> $question
     * @param array<string|int,array<string,mixed>> $types
     * @param array<string|int,mixed> $scores
     * @param array<string|int,mixed> $answers
     * @return array<string,mixed>
     */
    private static function formatQuestion(
        array $question,
        int $typeId,
        array $types,
        array $scores,
        array $answers,
        bool $withAnswer
    ): array {
        $questionId = (int)($question['questionid'] ?? 0);
        $fullScore = (float)($scores[$questionId] ?? 0);
        $userAnswer = $answers[$questionId] ?? '';
        if (is_array($userAnswer)) {
            $userAnswer = implode('', $userAnswer);
        }
        $item = [
            'questionid' => $questionId,
            'question' => (string)($question['question'] ?? ''),
            'questionhtml' => array_values((array)($question['questionhtml'] ?? [])),
            'typeName' => (string)($types[$typeId]['questype'] ?? ''),
            'parent' => isset($question['parent']) ? [
                'questionid' => (int)($question['parent']['questionid'] ?? 0),
                'question' => (string)($question['parent']['question'] ?? ''),
                'questionhtml' => array_values((array)($question['parent']['questionhtml'] ?? [])),
            ] : null,
            'childindex' => isset($question['childindex']) ? (int)$question['childindex'] : null,
            'userAnswer' => (string)$userAnswer,
            'score' => $fullScore,
        ];
        if ($withAnswer) {
            $item['questionanswer'] = (string)($question['questionanswer'] ?? '');
            $item['isRight'] = $item['questionanswer'] !== ''
                && \PHPEMS\App\Exam\Service\ExamService::normalizeChoiceAnswer($item['questionanswer'])
                    === \PHPEMS\App\Exam\Service\ExamService::normalizeChoiceAnswer($userAnswer);
        }
        return $item;
    }
}