<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Service\Model\History as HistoryModel;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\QuestionType;

/**
 * 考试统计服务
 * 只负责统计计算和数值型统计结构，不负责页面文案、状态样式和模板组装
 */
class StatsService
{
    /**
     * 根据阅卷快照生成 ehstats 结构
     */
    public static function buildHistoryStats(
        array $questions,
        array $setting,
        array $scores,
        bool $graded
    ): array
    {
        $ehstats = [
            'setting' => [
                'totalScore' => $setting['totalScore'] ?? 0,
                'totalTime' => $setting['totalTime'] ?? 0,
                'passMark' => $setting['passMark'] ?? 0,
            ]
        ];
        if(!$graded)return $ehstats;

        $acc = new HistoryStatsAccumulator();
        foreach($questions as $key => $questionData)
        {
            $acc->seedType($key);
            foreach((array)($questionData['questions'] ?? []) as $question)
            {
                $acc->addQuestion((array)$question, $key, $setting, $scores, (array)($question['points'] ?? []));
            }
            foreach((array)($questionData['rowsQuestions'] ?? []) as $rows)
            {
                foreach((array)($rows['children'] ?? []) as $question)
                {
                    $acc->addQuestion((array)$question, $key, $setting, $scores, (array)($rows['points'] ?? []));
                }
            }
        }
        $ehstats['pointAnalysis'] = $acc->pointAnalysis();
        $ehstats['questionTypeAnalysis'] = $acc->typeAnalysis();
        return $ehstats;
    }

    /**
     * 考试记录顶部统计：场次、通过、最高分、平均正确率
     */
    public static function summary(int $basicId, ?string $passport = null, ?int $examType = null): array
    {
        $query = HistoryModel::getQuery()->select(['ehscore', 'ehispass', 'ehstats'])
            ->where('ehbasicid', $basicId);
        if($passport !== null)$query->where('ehpassport', $passport);
        if($examType !== null && $examType > 0)$query->where('ehtype', $examType);
        $rows = $query->get();
        $count = count($rows);
        $pass = 0;
        $max = 0;
        $totalNumber = 0;
        $rightNumber = 0;
        foreach($rows as $row)
        {
            if(intval($row['ehispass']))$pass++;
            $max = max($max, floatval($row['ehscore']));
            $stats = json_decode((string)($row['ehstats'] ?? ''), true);
            $analysis = is_array($stats['questionTypeAnalysis'] ?? null) ? $stats['questionTypeAnalysis'] : [];
            $totalNumber += array_sum((array)($analysis['totalTypeNumber'] ?? []));
            $rightNumber += array_sum((array)($analysis['rightTypeNumber'] ?? []));
        }
        return [
            'count' => $count,
            'pass' => $pass,
            'max' => round($max, 0),
            'totalNumber' => $totalNumber,
            'rightNumber' => $rightNumber,
            'rate' => $totalNumber > 0 ? intval(round($rightNumber / $totalNumber * 100)) : 0
        ];
    }

    /**
     * 题型维度统计：题数 / 答对 / 总分 / 得分
     */
    public static function typeAnalysis(array $stats): array
    {
        $analysis = (array)($stats['questionTypeAnalysis'] ?? []);
        $types = [];
        foreach(QuestionType::getQuery()->get() as $row)
        {
            $types[intval($row['questid'] ?? 0)] = (string)($row['questype'] ?? '');
        }
        $rows = [];
        foreach((array)($analysis['totalTypeNumber'] ?? []) as $typeId => $total)
        {
            $total = intval($total);
            if($total <= 0)continue;
            $typeId = intval($typeId);
            $rows[] = [
                'typeId' => $typeId,
                'name' => (string)($types[$typeId] ?? ('题型' . $typeId)),
                'total' => $total,
                'right' => intval($analysis['rightTypeNumber'][$typeId] ?? 0),
                'totalScore' => (float)($analysis['totalTypeScore'][$typeId] ?? 0),
                'rightScore' => (float)($analysis['rightTypeScore'][$typeId] ?? 0),
            ];
        }
        return $rows;
    }

    /**
     * 知识点维度统计：题数 / 答对
     */
    public static function pointAnalysis(array $stats): array
    {
        $analysis = (array)($stats['pointAnalysis'] ?? []);
        $numbers = (array)($analysis['totalPointNumber'] ?? []);
        $ids = array_map('intval', array_keys($numbers));
        $names = [];
        if($ids)
        {
            foreach(Point::getQuery()->select(['pointid', 'point'])->whereIn('pointid', $ids)->get() as $row)
            {
                $names[intval($row['pointid'])] = (string)($row['point'] ?? '');
            }
        }
        $rows = [];
        foreach($numbers as $pointId => $total)
        {
            $total = intval($total);
            if($total <= 0)continue;
            $pointId = intval($pointId);
            $rows[] = [
                'pointId' => $pointId,
                'name' => (string)($names[$pointId] ?? ('知识点 #' . $pointId)),
                'total' => $total,
                'right' => intval($analysis['rightPointNumber'][$pointId] ?? 0),
            ];
        }
        return $rows;
    }
}
