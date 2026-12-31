<?php

namespace PHPEMS\App\Coach\Controller\Master;

use PHPEMS\App\Coach\Service\CoachExamHistoryService;
use PHPEMS\App\Coach\Service\CoachExamService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 后台辅导成绩：成绩列表、成绩单（含阅卷）。
 */
class History extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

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
            'review' => 'Review',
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

    public function Data(): array
    {
        return CoachExamHistoryService::adminList(
            [
                'stageid' => (int)($this->request->stageId ?? 0),
                'projectid' => (int)($this->request->projectId ?? 0),
                'enrollid' => (int)($this->request->enrollId ?? 0),
                'passport' => (string)($this->request->passport ?? ''),
                'status' => $this->request->status ?? '',
            ],
            (int)($this->request->page ?? 1),
            (int)($this->request->limit ?? 20)
        );
    }

    /**
     * 成绩单：后台始终带参考答案，便于阅卷。
     */
    public function Result(): array
    {
        $cehId = (int)($this->request->cehId ?? 0);
        try {
            return CoachExamHistoryService::result($cehId, true);
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_history_not_found']);
        }
    }

    /**
     * 阅卷：提交各题得分，服务端裁剪到题分值上限后重算总分与是否通过。
     */
    public function Review(): array
    {
        $cehId = (int)($this->request->cehId ?? 0);
        $scores = $this->request->scores ?? [];
        if (!is_array($scores)) {
            error(['error' => '得分参数错误', 'code' => 422, 'errcode' => 'exam.coach_review_invalid']);
        }
        $user = $this->request->getUser();
        $teacher = (string)($user?->userpassport ?? 'admin');
        try {
            $history = CoachExamService::review($cehId, $scores, $teacher);
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_history_not_found']);
        } catch (\RuntimeException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 500, 'errcode' => 'exam.coach_review_failed']);
        }
        return [
            'score' => (float)$history->cehscore,
            'isPass' => (int)$history->cehispass === 1,
            'status' => (int)$history->cehstatus,
        ];
    }
}