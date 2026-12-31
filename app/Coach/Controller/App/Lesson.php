<?php

namespace PHPEMS\App\Coach\Controller\App;

use PHPEMS\App\Coach\Service\CoachLessonService;
use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端课时学习：课时清单、课件内容、播放进度、完成课时。
 */
class Lesson extends Controller implements ControllerInterface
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
            'playlist' => 'Playlist',
            'item' => 'Item',
            'progress' => 'Progress',
            'complete' => 'Complete',
            'finishvideo' => 'FinishVideo',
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
        $context = $this->context();
        return [
            'project' => ['id' => (int)$context['project']->cpid, 'name' => (string)$context['project']->cpname],
            'stage' => [
                'id' => (int)$context['stage']->csid,
                'name' => (string)$context['stage']->csname,
                'status' => (string)$context['progress']->cspstatus,
                'statusText' => CoachProgressService::statusText((string)$context['progress']->cspstatus),
                'deadlineText' => (int)$context['progress']->cspdeadline > 0
                    ? date('Y-m-d H:i', (int)$context['progress']->cspdeadline)
                    : '',
            ],
            'lessons' => CoachLessonService::playlist((int)$context['enrollment']->ceid, (int)$context['stage']->csid),
        ];
    }

    public function Playlist(): array
    {
        $context = $this->context();
        return CoachLessonService::playlist((int)$context['enrollment']->ceid, (int)$context['stage']->csid);
    }

    public function Item(): array
    {
        $context = $this->context();
        try {
            return CoachLessonService::item(
                (int)$context['enrollment']->ceid,
                (int)$context['stage']->csid,
                (int)($this->request->courseId ?? 0)
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_lesson_not_found']);
        }
    }

    public function Progress(): array
    {
        $context = $this->context();
        try {
            $row = CoachLessonService::saveProgress(
                (int)$context['enrollment']->ceid,
                (int)$context['stage']->csid,
                (int)($this->request->courseId ?? 0),
                (int)($this->request->seconds ?? 0)
            );
        } catch (\InvalidArgumentException $exception) {
            $errcode = str_contains($exception->getMessage(), '逾期') ? 'exam.coach_stage_overdue' : 'exam.coach_lesson_not_found';
            error(['error' => $exception->getMessage(), 'errcode' => $errcode]);
        }
        return ['seconds' => (int)$row->clspprogress];
    }

    public function Complete(): array
    {
        $context = $this->context();
        try {
            $progress = CoachLessonService::completeMaterial(
                (int)$context['enrollment']->ceid,
                (int)$context['stage']->csid,
                (int)($this->request->courseId ?? 0)
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'errcode' => $this->errcodeOf($exception->getMessage())]);
        }
        return $this->progressPayload($progress);
    }

    public function FinishVideo(): array
    {
        $context = $this->context();
        try {
            $progress = CoachLessonService::finishVideo(
                (int)$context['enrollment']->ceid,
                (int)$context['stage']->csid,
                (int)($this->request->courseId ?? 0)
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'errcode' => $this->errcodeOf($exception->getMessage())]);
        }
        return $this->progressPayload($progress);
    }

    /**
     * @return array{project:\PHPEMS\App\Coach\Service\Model\CoachProject,stage:\PHPEMS\App\Coach\Service\Model\CoachStage,enrollment:\PHPEMS\App\Coach\Service\Model\CoachEnrollment,progress:\PHPEMS\App\Coach\Service\Model\CoachStageProgress}
     */
    private function context(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $stageId = (int)($this->request->stageId ?? 0);
        try {
            return CoachLessonService::context((string)$user->userpassport, $stageId);
        } catch (\InvalidArgumentException $exception) {
            $message = $exception->getMessage();
            $code = match ($message) {
                '阶段不存在' => 404,
                '请先报名该项目' => 403,
                '当前阶段尚未解锁' => 409,
                default => 400,
            };
            error(['error' => $message, 'code' => $code, 'errcode' => $this->errcodeOf($message)]);
        }
    }

    private function errcodeOf(string $message): string
    {
        return match (true) {
            str_contains($message, '逾期') => 'exam.coach_stage_overdue',
            str_contains($message, '尚未解锁'), str_contains($message, '不可学习') => 'exam.coach_stage_locked',
            str_contains($message, '手动') => 'exam.coach_lesson_video_manual',
            str_contains($message, '脚本课件') => 'exam.coach_script_incomplete',
            str_contains($message, '报名') => 'exam.coach_not_enrolled',
            default => 'exam.coach_lesson_not_found',
        };
    }

    /**
     * @param \PHPEMS\App\Coach\Service\Model\CoachStageProgress $progress
     * @return array<string,mixed>
     */
    private function progressPayload(object $progress): array
    {
        return [
            'status' => (string)$progress->cspstatus,
            'statusText' => CoachProgressService::statusText((string)$progress->cspstatus),
            'lessonCompleted' => (int)$progress->csplessoncompleted,
            'lessonTotal' => (int)$progress->csplessontotal,
            'passCount' => (int)$progress->csppasscount,
        ];
    }
}