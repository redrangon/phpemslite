<?php

namespace PHPEMS\App\Coach\Controller\App;

use PHPEMS\App\Coach\Service\CoachExamService;
use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\Model\CoachExamAttempt;
use PHPEMS\App\Coach\Service\Model\CoachExamSession;
use PHPEMS\App\Exam\Service\ExamSessionBuilder;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端阶段考试（答题会话）。
 *
 * 会话落在 coach_exam_session，字段名 ces*；对前端输出统一的 examsession* 键，
 * 这样 PC 与移动端可以直接复用考试模块的答题页。
 */
class Session extends Controller implements ControllerInterface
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
            'start' => 'Start',
            'data' => 'Data',
            'save' => 'Save',
            'time' => 'Time',
            'finish' => 'Finish',
            'drop' => 'Drop',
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
        return ['msg' => '辅导阶段考试'];
    }

    /**
     * 开考：校验资格后建 attempt + 答题会话。
     */
    public function Start(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $stageId = (int)($this->request->stageId ?? 0);
        $stage = CoachProjectService::findStage($stageId);
        if (!$stage->csid) {
            error(['error' => '阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        $enrollment = CoachProgressService::findEnrollment((string)$user->userpassport, (int)$stage->csprojectid);
        if (!$enrollment->ceid) {
            error(['error' => '请先报名该项目', 'code' => 403, 'errcode' => 'exam.coach_not_enrolled']);
        }
        try {
            $result = CoachExamService::start((int)$enrollment->ceid, $stageId, (string)$user->userpassport);
        } catch (\InvalidArgumentException $exception) {
            error([
                'error' => $exception->getMessage(),
                'code' => 409,
                'errcode' => $this->errcodeOf($exception->getMessage()),
            ]);
        } catch (\Throwable $exception) {
            throw $exception;
        }
        return [
            'sessionId' => (string)$result['session']->cessessionid,
            'attemptId' => (int)$result['attempt']->ceaid,
            'stageId' => $stageId,
        ];
    }

    /**
     * 答题页数据：键名与正式考试会话保持一致，前端复用同一套组件。
     */
    public function Data(): array
    {
        $session = $this->session();
        $setting = json_decode((string)$session->cessetting, true) ?: [];
        $questionTypes = array_column(QuestionType::getAll(), null, 'questid');
        // 与正式考试同一套下发结构：按题型摊平成题目数组，并剥离参考答案
        $questions = ExamSessionBuilder::flatten(
            json_decode((string)$session->cesquestions, true) ?: [],
            0,
            (int)($setting['shuffleOptions'] ?? 0) === 1,
            (string)$session->cessessionid,
            $questionTypes
        );
        return [
            'examsession' => (string)$session->cesexam,
            'examsessionid' => (string)$session->cessessionid,
            'examsessionstarttime' => (int)$session->cesstarttime,
            'examsessionsetting' => $setting,
            'examsessionuseranswer' => json_decode((string)$session->cesanswers, true) ?: [],
            'examsessionsign' => json_decode((string)$session->cessigns, true) ?: [],
            'examsessionquestion' => $questions,
            'examsessionquestiontypes' => $questionTypes,
            'basicexam' => [
                'template' => 2,
                'changesequence' => 0,
                'screenSwitchNumber' => 0,
                'model' => 2,
            ],
            'stageId' => (int)$session->cesstageid,
            'attemptId' => (int)$session->cesattemptid,
        ];
    }

    public function Save(): array
    {
        $session = $this->session();
        $answer = $this->request->userAnswer ?? [];
        $signs = $this->request->signs ?? [];
        $session->cesanswers = json_encode(is_array($answer) ? $answer : [], JSON_UNESCAPED_UNICODE);
        $session->cessigns = json_encode(is_array($signs) ? $signs : [], JSON_UNESCAPED_UNICODE);
        $session->cesupdatetime = TIME;
        $session->save();
        return [];
    }

    /**
     * 计时基准：与正式考试 session/time 接口保持一致，返回「已用秒数」。
     * 前端 clock 里 time 字段按「已用时长」处理（总时长 - 已用 = 剩余），
     * 这里若返回剩余秒数会被前端当成已用，导致进入答题页立刻倒计时结束自动交卷。
     */
    public function Time(): array
    {
        $session = $this->session();
        $setting = json_decode((string)$session->cessetting, true) ?: [];
        $total = max(0, (int)($setting['totalTime'] ?? 0)) * 60;
        $used = max(0, TIME - (int)$session->cesstarttime);
        return ['time' => $used, 'used' => $used, 'left' => max(0, $total - $used)];
    }

    public function Finish(): array
    {
        $session = $this->session();
        $answer = $this->request->userAnswer ?? [];
        if (!is_array($answer)) {
            $answer = [];
        }
        // 交卷时以本次提交为准，并落回会话，保证成绩明细与答案一致
        $session->cesanswers = json_encode($answer, JSON_UNESCAPED_UNICODE);
        $session->cesupdatetime = TIME;
        $session->save();
        $cehId = CoachExamService::finish($session, $answer);
        return ['cehid' => $cehId, 'stageId' => (int)$session->cesstageid];
    }

    /**
     * 放弃考试：尝试置为 abandoned，删除会话。
     */
    public function Drop(): array
    {
        $session = $this->session();
        $attempt = CoachExamAttempt::find((int)$session->cesattemptid);
        if ($attempt->ceaid) {
            $attempt->ceastatus = 'abandoned';
            $attempt->ceafinishedat = TIME;
            $attempt->ceaupdatetime = TIME;
            $attempt->save();
        }
        CoachExamSession::getQuery()->where('cesid', (int)$session->cesid)->delete();
        return ['msg' => '已放弃本次考试'];
    }

    /**
     * 取会话并校验归属与 token。
     */
    private function session(): CoachExamSession
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        try {
            return CoachExamService::findSession(
                (string)($this->request->sessionId ?? ''),
                (string)$user->userpassport
            );
        } catch (\InvalidArgumentException $exception) {
            error(['error' => $exception->getMessage(), 'code' => 404, 'errcode' => 'exam.coach_session_invalid']);
        }
    }

    private function errcodeOf(string $message): string
    {
        return match (true) {
            str_contains($message, '冷却') => 'exam.coach_exam_cooldown',
            str_contains($message, '次数') => 'exam.coach_exam_times',
            str_contains($message, '未完成') => 'exam.coach_exam_attempt_exists',
            str_contains($message, '逾期') => 'exam.coach_stage_overdue',
            str_contains($message, '未解锁') => 'exam.coach_stage_locked',
            str_contains($message, '未配置') => 'exam.coach_exam_not_ready',
            str_contains($message, '必修') => 'exam.coach_lesson_incomplete',
            default => 'exam.coach_exam_not_ready',
        };
    }
}
