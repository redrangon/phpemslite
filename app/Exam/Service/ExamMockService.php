<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\ExamPaperSession;
use PHPEMS\App\Exam\Service\Model\History;

/**
 * 模拟考试页数据：试卷列表、未完成会话、剩余考试次数。
 * 前台 /exam/app/mock/data 与旧接口 /exam/app/exam/data 共用，保持现有响应字段不变。
 */
final class ExamMockService
{
    /**
     * @return array{papers:array<int,mixed>,session:mixed,hasnumber:bool}
     */
    public static function paperData(Basic $basic, string $passport): array
    {
        $config = $basic->examConfig();
        $hasExamNumber = true;
        if (($config['model'] ?? 0) == 2) {
            $paperIds = $config['self'] ?? [];
            if (($config['examnumber'] ?? 0) > 0) {
                $historyNumber = History::getQuery()->where('ehtype', 2)
                    ->where('ehpassport', $passport)
                    ->where('ehbasicid', $basic->basicid)
                    ->where('ehplanid', 0)
                    ->count();
                if ($historyNumber >= $config['examnumber']) {
                    $hasExamNumber = false;
                }
            }
        } else {
            $paperIds = $config['auto'] ?? [];
        }

        if (empty($paperIds)) {
            error(['error' => '当前考场未配置试卷']);
        }

        $sessionType = ($config['model'] ?? 0) == 2 ? 2 : 1;
        $session = ExamPaperSession::getQuery()
            ->where('examsessiontype', $sessionType)
            ->where('examsessionpassport', $passport)
            ->where('examsessionbasicid', $basic->basicid)
            ->first();
        if ($session) {
            $session['examsessionstarttime'] = date('Y-m-d H:i:s', (int)$session['examsessionstarttime']);
        }

        $papers = ExamPaper::getQuery()->whereIn('examid', $paperIds)->get();
        array_walk($papers, static function (&$item): void {
            $item['examsetting'] = json_decode((string)$item['examsetting'], true);
            $item['examquestions'] = json_decode((string)$item['examquestions'], true);
            $item['examscore'] = json_decode((string)$item['examscore'], true);
        });

        return ['papers' => $papers, 'session' => $session, 'hasnumber' => $hasExamNumber];
    }
}