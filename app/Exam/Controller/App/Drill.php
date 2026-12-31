<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\AnswerService;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\Model\Favor;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\Review;
use PHPEMS\App\Exam\Service\Model\ReviewLog;
use PHPEMS\App\Exam\Service\PracticeJudgeService;
use PHPEMS\App\Exam\Service\RenderService;
use PHPEMS\App\Exam\Service\ReviewService;
use PHPEMS\App\Exam\Service\WrongBookService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;

/**
 * 强化训练：按复习排期做「今日复习」，并查看复习记录。
 *
 * 排期与掌握阈值都归 ReviewService：答对累加阶段、答错归零，连续 5 次视为掌握。
 */
class Drill extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Exam', 'Json'];
    protected ExamSession $session;
    protected Basic $basic;

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
        $this->session = $this->request->getStore('session');
        $this->basic = $this->request->getStore('basic');
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'submit' => 'Submit',
            'history' => 'History',
            'historydata' => 'HistoryData',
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

    /**
     * 强化训练首屏：到期题（前 10 条）、到期总数、阶段分布。
     */
    public function Index(): array
    {
        $this->guard();
        $userId = intval($this->request->getUser()?->userid);
        $basicId = intval($this->basic->basicid);
        $rows = ReviewService::dueRows($userId, $basicId, 10)['data'];
        return [
            'basic' => [
                'basicid' => $basicId,
                'basic' => (string)$this->basic->basic,
            ],
            'dueTotal' => ReviewService::dueCount($userId, $basicId),
            'questions' => $this->formatRows((array)$rows),
            'stats' => $this->stats($userId, $basicId),
            'masteredStage' => ReviewService::MASTERED_STAGE,
        ];
    }

    /**
     * 到期题分页。
     */
    public function Data(): array
    {
        $this->guard();
        $userId = intval($this->request->getUser()?->userid);
        $basicId = intval($this->basic->basicid);
        $page = max(1, intval($this->request->page ?? 1));
        $limit = max(1, min(50, intval($this->request->limit ?? 10)));
        $result = ReviewService::dueQuery($userId, $basicId)->paginate($page, $limit);
        return [
            'data' => $this->formatRows((array)($result['data'] ?? [])),
            'total' => intval($result['total'] ?? 0),
            'page' => $page,
            'limit' => $limit,
            'stats' => $this->stats($userId, $basicId),
        ];
    }

    /**
     * 复习记录：数据只来自 x2_exam_review_log，不从答题表反推。
     */
    public function HistoryData(): array
    {
        $this->guard();
        $userId = intval($this->request->getUser()?->userid);
        $basicId = intval($this->basic->basicid);
        $page = max(1, intval($this->request->page ?? 1));
        $limit = max(1, min(50, intval($this->request->limit ?? 20)));
        $result = ReviewService::historyRows($userId, $basicId, $page, $limit);
        $rows = (array)($result['data'] ?? []);
        $pointIds = [];
        foreach ($rows as $row) {
            $pointIds[] = intval($row['reviewlogpointid'] ?? 0);
        }
        $points = $pointIds
            ? array_column(Point::getQuery()->whereIn('pointid', array_values(array_unique($pointIds)))->get(), 'point', 'pointid')
            : [];
        $logs = [];
        $types = WrongBookService::typeMap();
        foreach ($rows as $row) {
            $stageBefore = intval($row['reviewlogstagebefore'] ?? 0);
            $stageAfter = intval($row['reviewlogstageafter'] ?? 0);
            $typeId = intval($row['questiontype'] ?? 0);
            $correct = intval($row['reviewlogresult'] ?? 0) === 1;
            $logs[] = [
                'id' => intval($row['reviewlogid'] ?? 0),
                'questionId' => intval($row['reviewlogquestionid'] ?? 0),
                'pointId' => intval($row['reviewlogpointid'] ?? 0),
                'pointName' => (string)($points[intval($row['reviewlogpointid'] ?? 0)] ?? ''),
                'content' => (string)($row['question'] ?? ''),
                'typeName' => (string)($types[$typeId]['name'] ?? ''),
                'tagClass' => RenderService::typeTagClass($typeId),
                'isCorrect' => $correct,
                'resultText' => $correct ? '答对' : '答错',
                'answer' => trim((string)($row['questionanswer'] ?? '')),
                'correct' => $correct,
                'stageBefore' => $stageBefore,
                'stageAfter' => $stageAfter,
                'stageText' => '阶段 ' . $stageBefore . ' → ' . $stageAfter,
                'nextTime' => intval($row['reviewlognexttime'] ?? 0),
                'nextTimeText' => date('Y-m-d H:i', intval($row['reviewlognexttime'] ?? 0)),
                'timeText' => date('Y-m-d H:i', intval($row['reviewlogtime'] ?? 0)),
            ];
        }
        return [
            'data' => $logs,
            'total' => intval($result['total'] ?? 0),
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * 提交一道到期复习题的作答，并按结果推进排期。
     */
    public function Submit(): array
    {
        $this->guard();
        $userId = intval($this->request->getUser()?->userid);
        $basicId = intval($this->basic->basicid);
        $questionId = intval($this->request->questionid ?? 0);
        $userAnswer = trim((string)($this->request->answer ?? ''));
        if (!$questionId) {
            error('缺少题目参数', 400, 'exam.drill_question_required');
        }

        $review = Review::getQuery()
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId)
            ->where('reviewquestionid', $questionId)
            ->first();
        if (!$review) {
            error('该题不在复习队列中', 404, 'exam.drill_not_queued');
        }
        if (intval($review['reviewnexttime'] ?? 0) > TIME) {
            error('该题还未到复习时间', 409, 'exam.drill_not_due');
        }

        $question = Question::find($questionId);
        if (!$question || !$question->questionid) {
            error('题目不存在', 404, 'exam.question_not_found');
        }
        $typeId = intval($question->questiontype);
        $type = $this->questionType($typeId);
        $mode = PracticeJudgeService::mode($type);
        $isMastery = $mode === PracticeJudgeService::MODE_MANUAL;
        if ($isMastery) {
            // 主观题按 compe12 口径：A=掌握、B=未掌握，由学员自评后参与排期
            $mastery = strtoupper($userAnswer);
            if (!in_array($mastery, ['A', 'B'], true)) {
                error('请选择掌握情况', 422, 'exam.answer_invalid');
            }
            $userAnswer = $mastery;
            $correct = $mastery === 'A';
        } else {
            if ($userAnswer === '') {
                error('请先作答再提交', 422, 'exam.answer_invalid');
            }
            $correct = PracticeJudgeService::judge($question->getRaw(), $type, $userAnswer);
            if ($correct === null) {
                error('该题暂无法判定答案，请联系管理员核对题库', 422, 'exam.answer_invalid');
            }
        }

        $pointId = intval($review['reviewpointid'] ?? 0);
        try {
            Question::getDB()->transaction(function () use ($userId, $basicId, $pointId, $question, $userAnswer, $correct) {
                AnswerService::record($userId, $basicId, $pointId, $question->getRaw(), $userAnswer, $correct);
            });
        } catch (Throwable $e) {
            error('作答记录保存失败，请稍后再试', 500, 'exam.answer_save_failed');
        }

        $updated = Review::getQuery()->where('reviewid', intval($review['reviewid']))->first() ?: [];
        $stage = intval($updated['reviewstage'] ?? 0);
        $nextTime = intval($updated['reviewnexttime'] ?? 0);
        $answer = trim((string)($question->questionanswer ?? ''));
        if ($mode === PracticeJudgeService::MODE_CHOICE) {
            // 选择题答案统一成升序字母，避免题库录入 BA 这类顺序直接抛给学员
            $answer = ExamService::normalizeChoiceAnswer($answer);
        }
        $point = Point::find($pointId);

        return [
            'correct' => $correct,
            'mode' => $mode,
            'answerMode' => $isMastery ? 'mastery' : $mode,
            'answer' => $isMastery ? '' : $answer,
            'answerLetters' => $mode === PracticeJudgeService::MODE_CHOICE ? str_split($answer) : [],
            'explain' => (string)($question->questiondescribe ?? ''),
            'pointName' => (string)($point->point ?? ''),
            'stage' => $stage,
            'streak' => intval($updated['reviewstreak'] ?? 0),
            'mastered' => $stage >= ReviewService::MASTERED_STAGE,
            'nextTime' => $nextTime,
            'nextTimeText' => $nextTime > 0 ? date('Y-m-d H:i', $nextTime) : '',
            'intervalDays' => ReviewService::intervalDays($stage),
            'dueTotal' => ReviewService::dueCount($userId, $basicId),
            'stats' => $this->stats($userId, $basicId),
        ];
    }

    /**
     * 复习队列结构：到期题 + 每题的排期阶段。
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function formatRows(array $rows): array
    {
        if (!$rows) {
            return [];
        }
        $types = WrongBookService::typeMap();
        $pointIds = [];
        $parentIds = [];
        foreach ($rows as $row) {
            $pointIds[] = intval($row['reviewpointid'] ?? 0);
            $parentId = intval($row['questionparent'] ?? 0);
            if ($parentId > 0) {
                $parentIds[] = $parentId;
            }
        }
        $points = $pointIds
            ? array_column(Point::getQuery()->whereIn('pointid', array_values(array_unique($pointIds)))->get(), 'point', 'pointid')
            : [];
        $parents = $parentIds
            ? array_column(Question::getQuery()->whereIn('questionid', array_values(array_unique($parentIds)))->get(), 'question', 'questionid')
            : [];

        $favorites = [];
        $passport = (string)($this->request->getUser()?->userpassport ?? '');
        if ($passport !== '') {
            $rows = array_values($rows);
            $ids = [];
            foreach ($rows as $row) {
                $ids[] = intval($row['questionid'] ?? 0);
            }
            if ($ids) {
                $favored = Favor::getQuery()
                    ->where('favorpassport', $passport)
                    ->whereIn('favorquestionid', array_values(array_unique(array_filter($ids))))
                    ->get();
                foreach ($favored as $item) {
                    $favorites[intval($item['favorquestionid'] ?? 0)] = true;
                }
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $questionId = intval($row['questionid'] ?? 0);
            if (!$questionId) {
                continue;
            }
            $typeId = intval($row['questiontype'] ?? 0);
            $type = $types[$typeId] ?? [
                'id' => $typeId,
                'name' => '未知题型',
                'sort' => 0,
                'choice' => 1,
                'isChoice' => true,
                'isMastery' => false,
            ];
            $answer = trim((string)($row['questionanswer'] ?? ''));
            if ($type['isChoice']) {
                $answer = ExamService::normalizeChoiceAnswer($answer);
            }
            $stage = intval($row['reviewstage'] ?? 0);
            $parentId = intval($row['questionparent'] ?? 0);
            $isMastery = (bool)$type['isMastery'];
            $result[] = [
                'id' => $questionId,
                'pointId' => intval($row['reviewpointid'] ?? 0),
                'pointName' => (string)($points[intval($row['reviewpointid'] ?? 0)] ?? ''),
                'typeId' => $typeId,
                'typeName' => (string)$type['name'],
                'tagClass' => RenderService::typeTagClass($typeId),
                'levelName' => RenderService::levelName(intval($row['questionlevel'] ?? 1)),
                'questchoice' => intval($type['choice']),
                'isChoice' => (bool)$type['isChoice'],
                'isMastery' => $isMastery,
                'isMulti' => intval($type['choice']) === 2 || intval($type['choice']) === 3,
                'answerMode' => $isMastery ? 'mastery' : (intval($type['choice']) === 5 ? 'text' : 'choice'),
                'content' => (string)($row['question'] ?? ''),
                'parentContent' => $parentId > 0 ? (string)($parents[$parentId] ?? '') : '',
                'options' => $type['isChoice'] ? WrongBookService::options($row['questionhtml'] ?? '', $answer, $row['questionselect'] ?? '') : [],
                'answer' => $isMastery ? '' : $answer,
                'answerLetters' => $isMastery ? [] : str_split($answer),
                'explain' => (string)($row['questiondescribe'] ?? ''),
                'favorited' => isset($favorites[$questionId]),
                'stage' => $stage,
                'streak' => intval($row['reviewstreak'] ?? 0),
                'wrongCount' => intval($row['reviewwrongcount'] ?? 0),
                'mastered' => $stage >= ReviewService::MASTERED_STAGE,
                'masteredText' => $stage >= ReviewService::MASTERED_STAGE ? '已掌握' : '复习中',
                'nextTime' => intval($row['reviewnexttime'] ?? 0),
                'nextTimeText' => date('Y-m-d H:i', intval($row['reviewnexttime'] ?? 0)),
            ];
        }
        return $result;
    }

    /**
     * 队列阶段分布，给页面上的概览条用。
     *
     * @return array{due:int,mastered:int,total:int}
     */
    private function stats(int $userId, int $basicId): array
    {
        $total = Review::getQuery()
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId)
            ->count('reviewid');
        $mastered = Review::getQuery()
            ->where('reviewuserid', $userId)
            ->where('reviewbasicid', $basicId)
            ->where('reviewstage', '>=', ReviewService::MASTERED_STAGE)
            ->count('reviewid');
        return [
            'due' => ReviewService::dueCount($userId, $basicId),
            'mastered' => $mastered,
            'total' => $total,
        ];
    }

    /**
     * 正式考试期间不允许进强化训练。
     */
    private function guard(): void
    {
        if (intval($this->basic->examConfig()['model'] ?? 0) === 2) {
            error('正式考试期间不能进入强化训练', 409, 'exam.drill_blocked');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function questionType(int $typeId): array
    {
        static $types = null;
        if ($types === null) {
            $types = [];
            foreach (WrongBookService::typeMap() as $id => $item) {
                $types[$id] = [
                    'questid' => $id,
                    'questype' => $item['name'],
                    'questsort' => $item['sort'],
                    'questchoice' => $item['choice'],
                ];
            }
        }
        return $types[$typeId] ?? ['questid' => $typeId, 'questype' => '', 'questsort' => 0, 'questchoice' => 1];
    }
}