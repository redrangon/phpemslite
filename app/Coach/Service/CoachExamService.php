<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachExamAttempt;
use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\App\Coach\Service\Model\CoachExamHistoryDetail;
use PHPEMS\App\Coach\Service\Model\CoachExamSession;
use PHPEMS\App\Coach\Service\Model\CoachQuestionExposure;
use PHPEMS\App\Coach\Service\Model\CoachStageProgress;
use PHPEMS\App\Exam\Service\ExamScoreCalculator;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\ExamSessionBuilder;
use PHPEMS\App\Exam\Service\ExamToken;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Utils\Env;

/**
 * 阶段考试独立运行层：资格、会话、判分、成绩、阅卷同步。
 *
 * 判分复用考试模块的 ExamScoreCalculator，避免两套计分规则漂移；
 * 会话与成绩只写 coach_exam_session / coach_exam_history / coach_exam_history_detail。
 */
final class CoachExamService
{
    /**
     * @return array{ok:bool,error:string,progress:CoachStageProgress,exam:\PHPEMS\App\Coach\Service\Model\CoachStageExam}
     */
    public static function eligibility(int $enrollId, int $stageId, ?int $now = null): array
    {
        $now ??= TIME;
        $progress = CoachProgressService::findStageProgress($enrollId, $stageId);
        $exam = CoachProjectService::stageExam($stageId);
        if (!$progress->cspid) {
            return ['ok' => false, 'error' => '阶段未解锁', 'progress' => $progress, 'exam' => $exam];
        }
        if (!$exam->cseid || !$exam->csestatus) {
            return ['ok' => false, 'error' => '阶段考试未配置', 'progress' => $progress, 'exam' => $exam];
        }
        if ((string)$progress->cspstatus === CoachProgressService::STATUS_LOCKED) {
            return ['ok' => false, 'error' => '阶段未解锁', 'progress' => $progress, 'exam' => $exam];
        }
        $passed = (string)$progress->cspstatus === CoachProgressService::STATUS_PASSED;
        if (!$passed && (int)$progress->csplessoncompleted < (int)$progress->csplessontotal) {
            return ['ok' => false, 'error' => '请先完成本阶段必修课时', 'progress' => $progress, 'exam' => $exam];
        }
        if (!$passed
            && (string)$progress->cspstatus === CoachProgressService::STATUS_OVERDUE
            && !CoachProgressService::stageAllowsOverdue($stageId)
        ) {
            return ['ok' => false, 'error' => '阶段已逾期，请联系管理员', 'progress' => $progress, 'exam' => $exam];
        }

        $pending = CoachExamAttempt::getQuery()
            ->where('ceaenrollid', $enrollId)
            ->where('ceastageid', $stageId)
            ->whereIn('ceastatus', ['started', 'reviewing'])
            ->orderBy('ceaid', 'DESC')
            ->first();
        if ($pending) {
            return ['ok' => false, 'error' => '存在未完成的考试', 'progress' => $progress, 'exam' => $exam];
        }

        if (!$passed) {
            $maxAttempts = (int)$exam->csemaxattempts;
            if ($maxAttempts > 0 && (int)$progress->cspattemptcount >= $maxAttempts) {
                return ['ok' => false, 'error' => '考试次数已用完', 'progress' => $progress, 'exam' => $exam];
            }

            $cooldown = (int)$exam->csecooldown;
            if ($cooldown > 0) {
                $last = CoachExamAttempt::getQuery()
                    ->where('ceaenrollid', $enrollId)
                    ->where('ceastageid', $stageId)
                    ->where('ceastatus', 'finished')
                    ->orderBy('ceaid', 'DESC')
                    ->first();
                if ($last && (int)$last['ceafinishedat'] > 0 && $now < (int)$last['ceafinishedat'] + $cooldown * 60) {
                    return ['ok' => false, 'error' => '考试冷却中，请稍后再试', 'progress' => $progress, 'exam' => $exam];
                }
            }
        }

        return ['ok' => true, 'error' => '', 'progress' => $progress, 'exam' => $exam];
    }

    /**
     * @return array{passMark:float,totalTime:int,totalScore:int}
     */
    public static function paperInfo(int $paperId): array
    {
        $paper = self::loadPaper($paperId);
        return [
            'passMark' => (float)$paper->examPassMark,
            'totalTime' => (int)$paper->examTotalTime,
            'totalScore' => (int)$paper->examTotalScore,
        ];
    }

    /**
     * 创建阶段考试尝试和独立答题会话。
     *
     * @return array{attempt:CoachExamAttempt,session:CoachExamSession}
     */
    public static function start(int $enrollId, int $stageId, string $passport, ?int $now = null): array
    {
        $now ??= TIME;
        $check = self::eligibility($enrollId, $stageId, $now);
        if (!$check['ok']) {
            throw new \InvalidArgumentException($check['error']);
        }
        $exam = $check['exam'];
        $paperId = (int)$exam->csepaperid;
        if ($paperId <= 0) {
            throw new \InvalidArgumentException('阶段考试未绑定试卷');
        }
        $paper = self::loadPaper($paperId);
        $pointSet = CoachProjectService::stagePointSet($stageId);
        if ($pointSet === []) {
            throw new \InvalidArgumentException('阶段知识点范围为空');
        }

        $attemptId = 0;
        return CoachExamAttempt::getDB()->transaction(function () use ($enrollId, $stageId, $passport, $paper, $paperId, $pointSet, $now, &$attemptId) {
            $attempt = CoachExamAttempt::fillWithInit([
                'ceaenrollid' => $enrollId,
                'ceastageid' => $stageId,
                'ceapapermode' => 0,
                'ceapaperid' => $paperId,
                'ceasessionid' => '',
                'ceaehid' => 0,
                'ceascore' => 0,
                'ceaispass' => 0,
                'ceapassseq' => 0,
                'ceastartedat' => $now,
                'ceafinishedat' => 0,
                'ceastatus' => 'started',
                'ceacreatetime' => $now,
                'ceaupdatetime' => $now,
            ]);
            if ($attempt->toValidate() !== true || !$attempt->save()) {
                throw new \RuntimeException('考试尝试创建失败');
            }
            $attemptId = (int)$attempt->ceaid;

            $questions = self::drawQuestions($paper, $pointSet);
            $setting = (array)$paper->examSetting;
            if (empty($setting['questionTypes'])) {
                throw new \InvalidArgumentException('试卷未配置题型');
            }
            if ((int)$setting['totalTime'] <= 0) {
                throw new \InvalidArgumentException('阶段考试未设置时长');
            }

            $setting['questionTypeSort'] = (array)($setting['questionTypeSort'] ?? ($setting['lite'] ?? []));
            $setting['lite'] = $setting['questionTypeSort'];
            $sessionId = bin2hex(random_bytes(32));
            $token = ExamSessionBuilder::token($sessionId, Auth::getSessionSalt());
            $sessionData = ExamSessionBuilder::build(
                (string)$paper->exam,
                $setting,
                (array)$paper->examScore,
                (int)$paper->examScaleModel,
                2,
                (int)$paper->examType,
                (int)$paper->examid,
                0,
                $passport,
                [],
                $sessionId,
                $token,
                $questions,
                $now
            );

            $session = CoachExamSession::fillWithInit([
                'cesattemptid' => $attemptId,
                'cesenrollid' => $enrollId,
                'cesstageid' => $stageId,
                'cespaperid' => $paperId,
                'cespassport' => $passport,
                'cessessionid' => $sessionId,
                'cesexam' => (string)$paper->exam,
                'cesquestions' => (string)$sessionData['examsessionquestion'],
                'cessetting' => (string)$sessionData['examsessionsetting'],
                'cesanswers' => '{}',
                'cessigns' => '{}',
                'cesstarttime' => $now,
                'cesstatus' => 'answering',
                'cestoken' => $token,
                'cesip' => Env::getClientIp(),
                'cesclient' => Env::getClientEnv(),
                'cescreatetime' => $now,
                'cesupdatetime' => $now,
            ]);
            if ($session->toValidate() !== true || !$session->save()) {
                throw new \RuntimeException('答题会话创建失败');
            }

            $attempt->ceasessionid = $sessionId;
            $attempt->ceaupdatetime = $now;
            if (!$attempt->save()) {
                throw new \RuntimeException('考试尝试更新失败');
            }
            self::increaseAttemptCount($enrollId, $stageId, $now);
            self::recordExposure($questions, $enrollId, $stageId, $attemptId, $now);

            return ['attempt' => $attempt, 'session' => $session];
        });
    }

    /**
     * 交卷：使用同一套判分器，只写辅导自己的成绩与明细。
     */
    public static function finish(CoachExamSession $session, array $userAnswer, ?int $now = null): int
    {
        $now ??= TIME;
        $setting = json_decode((string)$session->cessetting, true) ?: [];
        $questions = json_decode((string)$session->cesquestions, true) ?: [];
        $score = (array)($setting['questionScore'] ?? []);
        $defaultScore = [];
        foreach ((array)($setting['questionTypes'] ?? []) as $key => $type) {
            $defaultScore[$key] = (float)($type['score'] ?? 0);
        }
        $questionTypes = array_column(QuestionType::getAll(), null, 'questid');
        $calc = ExamScoreCalculator::calculate($questions, $userAnswer, $score, $defaultScore, $questionTypes);
        $scores = $calc['scores'];
        $hasSubjective = $calc['hasSubjective'];
        $setting['questionScore'] = $calc['questionScore'];
        $scores = self::scaleScores($scores, $setting);
        $totalScore = round(array_sum($scores), 1);
        $passMark = (float)($setting['passMark'] ?? 0);
        $isPass = $hasSubjective ? 0 : ($totalScore >= $passMark ? 1 : 0);

        $history = CoachExamHistory::fillWithInit([
            'cehattemptid' => (int)$session->cesattemptid,
            'cehenrollid' => (int)$session->cesenrollid,
            'cehstageid' => (int)$session->cesstageid,
            'cehpaperid' => (int)$session->cespaperid,
            'cehpassport' => (string)$session->cespassport,
            'cehexam' => (string)$session->cesexam,
            'cehscore' => $totalScore,
            'cehispass' => $isPass,
            'cehstatus' => $hasSubjective ? 0 : 1,
            'cehneedresit' => 0,
            'cehteacher' => '',
            'cehdecidetime' => 0,
            'cehstarttime' => (int)$session->cesstarttime,
            'cehendtime' => $now,
            'cehtime' => max(0, $now - (int)$session->cesstarttime),
            'cehstats' => '',
            'cehstartip' => (string)$session->cesip,
            'cehendip' => Env::getClientIp(),
            'cehstartclient' => (string)$session->cesclient,
            'cehendclient' => Env::getClientEnv(),
            'cehcreatetime' => $now,
            'cehupdatetime' => $now,
        ]);
        $detail = CoachExamHistoryDetail::fillWithInit([
            'cehdscores' => json_encode($scores, JSON_UNESCAPED_UNICODE),
            'cehdsetting' => json_encode($setting, JSON_UNESCAPED_UNICODE),
            'cehdquestion' => json_encode($questions, JSON_UNESCAPED_UNICODE),
            'cehdanswer' => json_encode($userAnswer, JSON_UNESCAPED_UNICODE),
            'cehdtimes' => json_encode([], JSON_UNESCAPED_UNICODE),
            'cehdcreatetime' => $now,
            'cehdupdatetime' => $now,
        ]);

        $attemptId = (int)$session->cesattemptid;
        $cehId = CoachExamHistory::getDB()->transaction(function () use ($history, $detail, $session) {
            if ($history->toValidate() !== true || !$history->save()) {
                throw new \RuntimeException('成绩保存失败');
            }
            $detail->cehdehid = (int)$history->cehid;
            if ($detail->toValidate() !== true || !$detail->save()) {
                throw new \RuntimeException('成绩明细保存失败');
            }
            CoachExamSession::getQuery()->where('cesid', (int)$session->cesid)->delete();
            return (int)$history->cehid;
        });

        self::syncFinishedAttempt($attemptId, $cehId, $now);
        return $cehId;
    }

    /**
     * 卷面分折算：题库题量不足时，抽到的题会比试卷配置少，逐题满分之和会小于试卷总分。
     * 直接拿原始得分去比 passMark（100 制）会永远不及格，所以统一折算成试卷总分制。
     *
     * @param array<string|int,float|int> $scores
     * @param array<string,mixed> $setting
     * @return array<string|int,float>
     */
    private static function scaleScores(array $scores, array $setting): array
    {
        $factor = self::scoreFactor($setting);
        if ($factor === 1.0) {
            return $scores;
        }
        foreach ($scores as $key => $score) {
            $scores[$key] = round((float)$score * $factor, 1);
        }
        return $scores;
    }

    /**
     * @param array<string,mixed> $setting
     */
    private static function scoreFactor(array $setting): float
    {
        $maxScore = 0.0;
        foreach ((array)($setting['questionScore'] ?? []) as $score) {
            $maxScore += (float)$score;
        }
        $totalScore = (float)($setting['totalScore'] ?? 0);
        if ($maxScore <= 0 || $totalScore <= 0) {
            return 1.0;
        }
        return $totalScore / $maxScore;
    }

    /**
     * 交卷后同步尝试；主观题进入待阅卷。
     */
    public static function syncFinishedAttempt(int $attemptId, int $cehId, ?int $now = null): ?CoachExamAttempt
    {
        $now ??= TIME;
        $attempt = CoachExamAttempt::find($attemptId);
        if (!$attempt->ceaid) {
            return null;
        }
        $history = CoachExamHistory::find($cehId);
        if (!$history->cehid) {
            return $attempt;
        }
        $attempt->ceaehid = $cehId;
        if ((int)$history->cehstatus === 0) {
            $attempt->ceastatus = 'reviewing';
            $attempt->ceascore = (float)$history->cehscore;
            $attempt->ceafinishedat = $now;
            $attempt->ceaupdatetime = $now;
            $attempt->save();
            return $attempt;
        }
        self::applyFinishedResult($attempt, $history, $now);
        return $attempt;
    }

    /**
     * 阅卷完成后回写 attempt 和阶段通过次数；可重复调用。
     */
    public static function syncReviewedAttempt(int $cehId, ?int $now = null): ?CoachExamAttempt
    {
        $now ??= TIME;
        $row = CoachExamAttempt::getQuery()->where('ceaehid', $cehId)->first();
        if (!$row) {
            return null;
        }
        $model = CoachExamAttempt::find((int)$row['ceaid']);
        $history = CoachExamHistory::find($cehId);
        if (!$history->cehid || (int)$history->cehstatus === 0) {
            return $model;
        }
        self::applyFinishedResult($model, $history, $now);
        return $model;
    }

    /**
     * 阅卷：只更新辅导成绩明细，阅卷后由同一套通过规则同步阶段状态。
     */
    public static function review(int $cehId, array $examScore, string $teacher, ?int $now = null): CoachExamHistory
    {
        $now ??= TIME;
        $history = CoachExamHistory::find($cehId);
        if (!$history->cehid) {
            throw new \InvalidArgumentException('成绩记录不存在');
        }
        $detail = self::findDetail($cehId);
        if (!$detail->cehdid) {
            throw new \InvalidArgumentException('成绩明细不存在');
        }
        $setting = json_decode((string)$detail->cehdsetting, true) ?: [];
        $scores = json_decode((string)$detail->cehdscores, true) ?: [];
        // 阅卷按试卷原始分录入，落库前折算成与客观题一致的卷面分制
        $factor = self::scoreFactor($setting);
        foreach ($examScore as $questionId => $score) {
            $questionId = (int)$questionId;
            if (!isset($setting['questionScore'][$questionId])) {
                continue;
            }
            $limit = (float)$setting['questionScore'][$questionId] * $factor;
            $score = max(0, min((float)$score * $factor, $limit));
            $scores[$questionId] = round($score, 1);
        }
        $totalScore = round(array_sum($scores), 1);
        $history->cehscore = $totalScore;
        $history->cehispass = $totalScore >= (float)($setting['passMark'] ?? 0) ? 1 : 0;
        $history->cehteacher = $teacher;
        $history->cehdecidetime = $now;
        $history->cehstatus = 1;
        $history->cehupdatetime = $now;
        $detail->cehdscores = json_encode($scores, JSON_UNESCAPED_UNICODE);
        $detail->cehdupdatetime = $now;

        CoachExamHistory::getDB()->transaction(function () use ($history, $detail) {
            if (!$history->save()) {
                throw new \RuntimeException('成绩保存失败');
            }
            if (!$detail->save()) {
                throw new \RuntimeException('成绩明细保存失败');
            }
        });
        self::syncReviewedAttempt($cehId, $now);
        return $history;
    }

    public static function canReleaseAnswers(int $enrollId, int $stageId): bool
    {
        $progress = CoachProgressService::findStageProgress($enrollId, $stageId);
        return (string)$progress->cspstatus === CoachProgressService::STATUS_PASSED;
    }

    /**
     * 成绩明细（一条成绩对应一条明细）。
     */
    public static function findDetail(int $cehId): CoachExamHistoryDetail
    {
        $row = CoachExamHistoryDetail::getQuery()->where('cehdehid', $cehId)->first();
        return new CoachExamHistoryDetail($row ?? []);
    }

    /**
     * 按 sessionId 找会话，并校验归属。
     */
    public static function findSession(string $sessionId, string $passport): CoachExamSession
    {
        if ($sessionId === '') {
            throw new \InvalidArgumentException('参数错误');
        }
        $row = CoachExamSession::getQuery()->where('cessessionid', $sessionId)->first();
        if (!$row) {
            throw new \InvalidArgumentException('答题会话不存在');
        }
        if ((string)($row['cespassport'] ?? '') !== $passport) {
            throw new \InvalidArgumentException('答题会话不属于当前用户');
        }
        $salt = Auth::getSessionSalt();
        // 校验走 ExamToken::matches()：新算法优先，存量 md5 值也认，避免改造期间打断已开考的辅导答题
        if (!ExamToken::matches((string)($row['cestoken'] ?? ''), $sessionId, $salt)) {
            throw new \InvalidArgumentException('答题会话已失效');
        }
        return CoachExamSession::find((int)$row['cesid']);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function drawQuestions(ExamPaper $paper, array $pointSet): array
    {
        if ((int)$paper->examType === 2) {
            return ExamService::drawSelfPaper($paper, $pointSet);
        }
        return ExamService::drawPaper($paper, $pointSet);
    }

    private static function applyFinishedResult(CoachExamAttempt $attempt, CoachExamHistory $history, int $now): void
    {
        if ((string)$attempt->ceastatus === 'finished') {
            return;
        }
        $enrollId = (int)$attempt->ceaenrollid;
        $stageId = (int)$attempt->ceastageid;
        $progress = CoachProgressService::findStageProgress($enrollId, $stageId);
        $isPass = (int)$history->cehispass === 1;
        $passSeq = (int)$attempt->ceapassseq;
        $requiredPass = max(1, (int)CoachProjectService::stageExam($stageId)->cserequiredpass);
        if ($isPass && $passSeq === 0 && (int)$progress->csppasscount < $requiredPass) {
            $passSeq = (int)$progress->csppasscount + 1;
            $progress->csppasscount = $passSeq;
        }
        if ($isPass && (int)$progress->csppasscount >= $requiredPass) {
            // 已通过后的复习重考不再累加通过次数
            $passSeq = (int)$progress->csppasscount;
        }
        $attempt->ceascore = (float)$history->cehscore;
        $attempt->ceaispass = $isPass ? 1 : 0;
        $attempt->ceapassseq = $passSeq;
        $attempt->ceastatus = 'finished';
        $attempt->ceafinishedat = $now;
        $attempt->ceaupdatetime = $now;
        $attempt->save();
        $progress->cspupdatetime = $now;
        $progress->save();
        CoachProgressService::refreshStage(
            CoachProgressService::findEnrollmentById($enrollId),
            $stageId,
            $now
        );
    }

    private static function increaseAttemptCount(int $enrollId, int $stageId, int $now): void
    {
        $progress = CoachProgressService::findStageProgress($enrollId, $stageId);
        $progress->cspattemptcount = (int)$progress->cspattemptcount + 1;
        $progress->cspupdatetime = $now;
        $progress->save();
    }

    /**
     * 记录题目曝光次数，供后台观察阶段考试的出题覆盖情况。
     *
     * @param array<int,array<string,mixed>> $questions
     */
    private static function recordExposure(array $questions, int $enrollId, int $stageId, int $attemptId, int $now): void
    {
        $ids = [];
        foreach ($questions as $group) {
            foreach ((array)($group['questions'] ?? []) as $question) {
                $ids[] = (int)($question['questionid'] ?? 0);
            }
            foreach ((array)($group['rowsQuestions'] ?? []) as $rows) {
                foreach ((array)($rows['children'] ?? []) as $question) {
                    $ids[] = (int)($question['questionid'] ?? 0);
                }
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if ($ids === []) {
            return;
        }
        $existing = CoachQuestionExposure::getQuery()
            ->where('cqeenrollid', $enrollId)
            ->whereIn('cqequestionid', $ids)
            ->get();
        $map = [];
        foreach ($existing as $row) {
            $map[(int)$row['cqequestionid']] = $row;
        }
        foreach ($ids as $questionId) {
            if (isset($map[$questionId])) {
                CoachQuestionExposure::getQuery()->where('cqeid', (int)$map[$questionId]['cqeid'])->update([
                    'cqeseencount' => (int)$map[$questionId]['cqeseencount'] + 1,
                    'cqelaststageid' => $stageId,
                    'cqelastattemptid' => $attemptId,
                    'cqelastseenat' => $now,
                ]);
                continue;
            }
            $row = CoachQuestionExposure::fillWithInit([
                'cqeenrollid' => $enrollId,
                'cqequestionid' => $questionId,
                'cqelaststageid' => $stageId,
                'cqelastattemptid' => $attemptId,
                'cqeseencount' => 1,
                'cqelastseenat' => $now,
            ]);
            $row->toValidate();
            $row->save();
        }
    }

    private static function loadPaper(int $paperId): ExamPaper
    {
        $paper = ExamPaper::find($paperId);
        if (!$paper->examid) {
            throw new \InvalidArgumentException('试卷不存在');
        }
        $setting = json_decode((string)$paper->examSetting, true) ?: [];
        $paper->examSetting = ExamSessionBuilder::mergePaperMeta(
            $setting,
            (int)$paper->examTotalScore,
            (int)$paper->examTotalTime,
            (float)$paper->examPassMark
        );
        $paper->examQuestions = json_decode((string)$paper->examQuestions, true) ?: [];
        $paper->examScore = json_decode((string)$paper->examScore, true) ?: [];
        return $paper;
    }
}