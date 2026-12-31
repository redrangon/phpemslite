<?php

namespace PHPEMS\App\Exam\Service;

/**
 * 历史成绩统计累加器：按题型与知识点累计题数、满分与得分。
 */
class HistoryStatsAccumulator
{
    /** @var array<int,float|int> */
    private array $totalTypeNumber = [];
    /** @var array<int,float|int> */
    private array $rightTypeNumber = [];
    /** @var array<int,float|int> */
    private array $totalTypeScore = [];
    /** @var array<int,float|int> */
    private array $rightTypeScore = [];
    /** @var array<int,float|int> */
    private array $totalPointScore = [];
    /** @var array<int,float|int> */
    private array $rightPointScore = [];
    /** @var array<int,float|int> */
    private array $totalPointNumber = [];
    /** @var array<int,float|int> */
    private array $rightPointNumber = [];

    public function seedType(int|string $typeId): void
    {
        $typeId = (int)$typeId;
        if (isset($this->totalTypeNumber[$typeId])) {
            return;
        }
        $this->totalTypeNumber[$typeId] = 0;
        $this->rightTypeNumber[$typeId] = 0;
        $this->totalTypeScore[$typeId] = 0;
        $this->rightTypeScore[$typeId] = 0;
    }

    /**
     * @param array<string,mixed> $question
     * @param array<string,mixed> $setting
     * @param array<int|string,float|int> $scores
     * @param array<int,int|string> $points
     */
    public function addQuestion(
        array $question,
        int|string $typeKey,
        array $setting,
        array $scores,
        array $points = []
    ): void {
        $typeId = (int)($question['questiontype'] ?? 0) ?: (int)$typeKey;
        $this->seedType($typeId);

        $questionId = $question['questionid'] ?? 0;
        $questionScore = $setting['questionScore'][$questionId]
            ?? $setting['questionTypes'][$typeId]['score']
            ?? $setting['questionTypes'][$typeKey]['score']
            ?? 0;
        $score = $scores[$questionId] ?? 0;

        $this->totalTypeNumber[$typeId]++;
        if ($questionScore == $score) {
            $this->rightTypeNumber[$typeId]++;
        }
        $this->totalTypeScore[$typeId] += $questionScore;
        $this->rightTypeScore[$typeId] += $score;

        foreach ($points as $point) {
            $this->addPoint((int)$point, $questionScore, $score);
        }
    }

    private function addPoint(int $point, float|int $questionScore, float|int $score): void
    {
        if (!isset($this->totalPointScore[$point])) {
            $this->totalPointScore[$point] = 0;
            $this->totalPointNumber[$point] = 0;
            $this->rightPointNumber[$point] = 0;
            $this->rightPointScore[$point] = 0;
        }
        $this->totalPointScore[$point] += $questionScore;
        $this->totalPointNumber[$point]++;
        if ($questionScore == $score) {
            $this->rightPointNumber[$point]++;
        }
        $this->rightPointScore[$point] += $score;
    }

    /**
     * @return array{totalPointScore:array<int,float|int>,rightPointScore:array<int,float|int>,totalPointNumber:array<int,float|int>,rightPointNumber:array<int,float|int>}
     */
    public function pointAnalysis(): array
    {
        return [
            'totalPointScore' => $this->totalPointScore,
            'rightPointScore' => $this->rightPointScore,
            'totalPointNumber' => $this->totalPointNumber,
            'rightPointNumber' => $this->rightPointNumber,
        ];
    }

    /**
     * @return array{totalTypeScore:array<int,float|int>,rightTypeScore:array<int,float|int>,totalTypeNumber:array<int,float|int>,rightTypeNumber:array<int,float|int>}
     */
    public function typeAnalysis(): array
    {
        return [
            'totalTypeScore' => $this->totalTypeScore,
            'rightTypeScore' => $this->rightTypeScore,
            'totalTypeNumber' => $this->totalTypeNumber,
            'rightTypeNumber' => $this->rightTypeNumber,
        ];
    }
}
