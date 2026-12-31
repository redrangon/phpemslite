<?php

namespace PHPEMS\App\Coach\Controller\App;

use PHPEMS\App\Coach\Service\CoachExamService;
use PHPEMS\App\Coach\Service\CoachProgressService;
use PHPEMS\App\Coach\Service\CoachProjectService;
use PHPEMS\App\Coach\Service\Model\CoachExamAttempt;
use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\App\Coach\Service\Model\CoachLessonProgress;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端阶段页：阶段信息、课时清单、考试记录、考试资格。
 */
class Stage extends Controller implements ControllerInterface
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
            'eligibility' => 'Eligibility',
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
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            error(['error' => '请先登录', 'code' => 401, 'errcode' => 'auth.required']);
        }
        $stageId = (int)($this->request->stageId ?? 0);
        $stage = CoachProjectService::findStage($stageId);
        if (!$stage->csid) {
            error(['error' => '阶段不存在', 'code' => 404, 'errcode' => 'exam.coach_stage_not_found']);
        }
        $project = CoachProjectService::findProject((int)$stage->csprojectid);
        $enrollment = CoachProgressService::findEnrollment((string)$user->userpassport, (int)$stage->csprojectid);
        if (!$enrollment->ceid) {
            error(['error' => '请先报名该项目', 'code' => 403, 'errcode' => 'exam.coach_not_enrolled']);
        }
        // 历史数据可能只有报名行、没有阶段进度行，先补齐再看状态
        CoachProgressService::ensureStageProgress((int)$enrollment->ceid, (int)$stage->csprojectid);
        $progress = CoachProgressService::findStageProgress((int)$enrollment->ceid, $stageId);
        $exam = CoachProjectService::stageExam($stageId);
        $paperMeta = ['passMark' => 0.0, 'totalTime' => 0, 'totalScore' => 0];
        if ((int)$exam->csepaperid > 0) {
            try {
                $paperMeta = CoachExamService::paperInfo((int)$exam->csepaperid);
            } catch (\InvalidArgumentException) {
                $paperMeta = ['passMark' => 0.0, 'totalTime' => 0, 'totalScore' => 0];
            }
        }

        $progressMap = [];
        $progressRows = CoachLessonProgress::getQuery()
            ->where('clspenrollid', (int)$enrollment->ceid)
            ->where('clspstageid', $stageId)
            ->get();
        foreach ($progressRows as $row) {
            $progressMap[(int)$row['clspcourseid']] = $row;
        }
        $lessons = [];
        foreach (CoachProjectService::stageLessons($stageId) as $lesson) {
            $courseId = (int)$lesson['cslcourseid'];
            $row = $progressMap[$courseId] ?? [];
            $lessons[] = [
                'id' => (int)$lesson['cslid'],
                'courseid' => $courseId,
                'title' => (string)$lesson['coursetitle'],
                'module' => strtolower((string)$lesson['coursemodule']),
                'subject' => (string)$lesson['subject'],
                'required' => (int)$lesson['cslrequired'] === 1,
                'sequence' => (int)$lesson['cslsequence'],
                'duration' => (int)$lesson['csltime'],
                'completed' => (int)($row['clspstatus'] ?? 0) === 1,
                'progress' => (int)($row['clspprogress'] ?? 0),
            ];
        }

        $records = [];
        $pendingAttempt = CoachExamAttempt::getQuery()
            ->where('ceaenrollid', (int)$enrollment->ceid)
            ->where('ceastageid', $stageId)
            ->where('ceastatus', 'started')
            ->orderBy('ceaid', 'DESC')
            ->first();
        if ($pendingAttempt) {
            $records[] = [
                'id' => 'attempt-' . (int)$pendingAttempt['ceaid'],
                'exam' => '未完成的考试',
                'startText' => date('Y-m-d H:i', (int)$pendingAttempt['ceastartedat']),
                'timeText' => '—',
                'score' => 0,
                'statusName' => '进行中',
                'statusClass' => 'pending',
                'actionText' => '继续考试',
                'sessionId' => (string)$pendingAttempt['ceasessionid'],
            ];
        }
        $historyRows = CoachExamHistory::getQuery()
            ->where('cehenrollid', (int)$enrollment->ceid)
            ->where('cehstageid', $stageId)
            ->orderBy('cehid', 'DESC')
            ->get();
        foreach ($historyRows as $row) {
            $statusClass = (int)$row['cehneedresit'] === 1
                ? 'void'
                : ((int)$row['cehstatus'] === 0 ? 'pending' : ((int)$row['cehispass'] === 1 ? 'pass' : 'fail'));
            $statusName = (int)$row['cehneedresit'] === 1
                ? '作废'
                : ((int)$row['cehstatus'] === 0 ? '待阅卷' : ((int)$row['cehispass'] === 1 ? '已通过' : '未通过'));
            $records[] = [
                'id' => (int)$row['cehid'],
                'exam' => (string)$row['cehexam'],
                'startText' => date('Y-m-d H:i', (int)$row['cehstarttime']),
                'timeText' => (int)$row['cehtime'] > 0 ? (int)round((int)$row['cehtime'] / 60) . '分钟' : '—',
                'score' => (float)$row['cehscore'],
                'statusName' => $statusName,
                'statusClass' => $statusClass,
                'actionText' => '成绩单',
                'sessionId' => '',
            ];
        }

        $eligibility = CoachExamService::eligibility((int)$enrollment->ceid, $stageId);

        return [
            'project' => ['id' => (int)$project->cpid, 'name' => (string)$project->cpname],
            'stage' => [
                'id' => $stageId,
                'name' => (string)$stage->csname,
                'goal' => (string)$stage->csgoal,
                'status' => (string)$progress->cspstatus,
                'statusText' => CoachProgressService::statusText((string)$progress->cspstatus),
                'deadline' => (int)$progress->cspdeadline,
                'deadlineText' => (int)$progress->cspdeadline > 0 ? date('Y-m-d H:i', (int)$progress->cspdeadline) : '',
                'lessonCompleted' => (int)$progress->csplessoncompleted,
                'lessonTotal' => (int)$progress->csplessontotal,
                'lessonProgress' => (int)$progress->csplessontotal > 0
                    ? (int)round((int)$progress->csplessoncompleted / (int)$progress->csplessontotal * 100)
                    : 0,
                'passCount' => (int)$progress->csppasscount,
                'attemptCount' => (int)$progress->cspattemptcount,
                'requiredPass' => (int)$exam->cserequiredpass > 0 ? (int)$exam->cserequiredpass : 2,
                'maxAttempts' => (int)$exam->csemaxattempts,
                'passMark' => (float)$paperMeta['passMark'],
                'duration' => (int)$paperMeta['totalTime'],
                'totalScore' => (int)$paperMeta['totalScore'],
                'hasExam' => (bool)$exam->cseid,
            ],
            'lessons' => $lessons,
            'examRecords' => $records,
            'enrollId' => (int)$enrollment->ceid,
            'canExam' => (bool)$eligibility['ok'],
            'examMessage' => (string)$eligibility['error'],
        ];
    }

    public function Eligibility(): array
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
        $result = CoachExamService::eligibility((int)$enrollment->ceid, $stageId);
        return ['canExam' => (bool)$result['ok'], 'message' => (string)$result['error']];
    }
}