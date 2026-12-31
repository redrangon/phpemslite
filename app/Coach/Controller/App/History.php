<?php

namespace PHPEMS\App\Coach\Controller\App;

use PHPEMS\App\Coach\Service\CoachExamHistoryService;
use PHPEMS\App\Coach\Service\CoachExamService;
use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端辅导成绩：我的成绩列表与单次成绩单。
 */
class History extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Json'];

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'result' => 'Result',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return ['msg' => '辅导成绩'];
    }

    /**
     * 我的辅导考试成绩（可按项目过滤）。
     */
    public function Data(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $projectId = (int)($this->request->projectId ?? 0);
        $query = CoachExamHistory::getQuery()->where('cehpassport', (string)$user->userpassport);
        if ($projectId > 0) {
            $stageIds = array_map(
                static fn(array $stage): int => (int)$stage['csid'],
                \PHPEMS\App\Coach\Service\CoachProjectService::stageList($projectId)
            );
            if ($stageIds === []) {
                return ['items' => [], 'total' => 0];
            }
            $query->whereIn('cehstageid', $stageIds);
        }
        $rows = $query->orderBy('cehid', 'DESC')->limit(100)->get();
        $stageNames = [];
        $stageIds = array_values(array_unique(array_map(static fn(array $row): int => (int)$row['cehstageid'], $rows)));
        if ($stageIds !== []) {
            foreach (\PHPEMS\App\Coach\Service\Model\CoachStage::getQuery()
                ->select(['csid', 'csname'])
                ->whereIn('csid', $stageIds)
                ->get() as $stage) {
                $stageNames[(int)$stage['csid']] = (string)$stage['csname'];
            }
        }
        $items = [];
        foreach ($rows as $row) {
            $statusName = (int)$row['cehneedresit'] === 1
                ? '作废'
                : ((int)$row['cehstatus'] === 0 ? '待阅卷' : ((int)$row['cehispass'] === 1 ? '已通过' : '未通过'));
            $items[] = [
                'id' => (int)$row['cehid'],
                'exam' => (string)$row['cehexam'],
                'stageId' => (int)$row['cehstageid'],
                'stageName' => (string)($stageNames[(int)$row['cehstageid']] ?? ''),
                'score' => (float)$row['cehscore'],
                'isPass' => (int)$row['cehispass'] === 1,
                'statusText' => $statusName,
                'startText' => date('Y-m-d H:i', (int)$row['cehstarttime']),
                'timeText' => (int)$row['cehtime'] > 0 ? (int)round((int)$row['cehtime'] / 60) . '分钟' : '—',
            ];
        }
        return ['items' => $items, 'total' => count($items)];
    }

    /**
     * 成绩单。阶段已通过或成绩已出分才展示参考答案。
     */
    public function Result(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $cehId = (int)($this->request->cehId ?? 0);
        $history = CoachExamHistory::find($cehId);
        if (!$history->cehid || (string)$history->cehpassport !== (string)$user->userpassport) {
            error(['error' => '成绩记录不存在', 'code' => 404, 'errcode' => 'exam.coach_history_not_found']);
        }
        $release = (int)$history->cehstatus === 1
            && CoachExamService::canReleaseAnswers((int)$history->cehenrollid, (int)$history->cehstageid);
        return CoachExamHistoryService::result($cehId, $release);
    }
}