<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\AnswerService;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\Model\Exercise as ExerciseModel;
use PHPEMS\App\Exam\Service\Model\Favor;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\App\Exam\Service\Model\Relation;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\Exam\Service\PracticeJudgeService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;


class Exercise extends Controller implements ControllerInterface
{
    
    static protected array $publicFlows = ['Auth','Exam','Json'];
    protected ExamSession $session;
    protected Basic $basic;

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
        $this->session = $this->request->getStore('session');
        $this->basic = $this->request->getStore('basic');
        if($this->basic->examConfig()['model'] == 2)
        {
            error('正式考试期间不能进入练习', 409, 'exam.exercise_blocked');
        }
    }

    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'progress' => 'Progress',
            'answer' => 'Answer',
            'states' => 'States',
            'clear' => 'Clear',
        ];
    }

    static public function withFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action]??static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action]??[];
    }

    public function Data(): array
    {
        $user = $this->request->getUser();
        $sectionIds = array_keys($this->basic->basicpoint);
        $pointIds = array_merge(...$this->basic->basicpoint);
        $sectionPoints = $this->basic->basicpoint;
        $sections = Section::getQuery()->select(['sectionid','section'])->whereIn('sectionid', $sectionIds)->get();
        $points = Point::getQuery()->select(['pointid','point','pointnumber'])->whereIn('pointid', $pointIds)->get();
        $progress = ExerciseModel::getQuery()->select(['exerpointid','exernumber'])
            ->whereIn('exerpointid', $pointIds)
            ->where('exerbasicid',$this->basic->basicid)
            ->where('exeruserid',$user->userid)
            ->get();
        $sections = array_column($sections, null, 'sectionid');
        $points = array_column($points, null, 'pointid');
        $progress = array_column($progress, 'exernumber', 'exerpointid');
        $data = [];
        foreach($sectionPoints as $key => $section)
        {
            $tmpData = [
                ...$sections[$key],
                'points' => []
            ];
            foreach($section as $point)
            {
                // 题量以关系表实际能练到的题为准（材料题父题不计入），与练习页 total 保持一致
                $tmpData['points'][] = [...$points[$point],'pointallnumber' => count($this->pointQuestionIds(intval($point))),'progress' => $progress[$point]??0];
            }
            $data[] = $tmpData;
        }
        return $data;
    }

    public function Progress(): array
    {
        $user = $this->request->getUser();
        $pointId = $this->request->pointid??null;
        // 兜住 basicpoint 为 null/空数组时 spread 报错；?? 用在 array_merge 之后永远不生效
        $pointIds = array_merge([], ...($this->basic->basicpoint ?: []));
        if(!$pointId || !in_array($pointId, $pointIds))error('不存在的知识点', 404, 'exam.point_not_found');
        $pointId = intval($pointId);
        $progress = ExerciseModel::getQuery()->select(['exerid','exerpointid','exernumber'])
            ->where('exerpointid', $pointId)
            ->where('exerbasicid',$this->basic->basicid)
            ->where('exeruserid',$user->userid)
            ->first();
        if(!$progress)
        {
            ExerciseModel::getQuery()->insert([
                'exerpointid' => $pointId,
                'exerplanid' => 0,
                'exeruserid' => $user->userid,
                'exerbasicid' => $this->basic->basicid,
                'exernumber' => 0,
                'exerqutype' => 0
            ]);
        }
        $number = intval($progress['exernumber'] ?? 0);
        $total = count($this->pointQuestionIds($pointId));
        // 已作答的题数也要计入进度，避免只翻页未作答时进度虚高
        $answered = AnswerService::answeredCount(intval($user->userid), intval($this->basic->basicid), $pointId);
        return [
            'number' => $number > 0 ? $number : ($answered > 0 ? 1 : 0),
            'answered' => $answered,
            'total' => $total,
        ];
    }

    public function index():array
    {
        $pointId = intval($this->request->pointid ?? 0);
        $pointIds = $this->allPointIds();
        if(!$pointId || !in_array($pointId, $pointIds, true))error('不存在的知识点', 404, 'exam.point_not_found');
        $user = $this->request->getUser();
        $questionIds = $this->pointQuestionIds($pointId);
        $total = count($questionIds);
        if(!$total)error('该知识点暂无练习题', 404, 'exam.question_not_found');
        $page = max(intval($this->request->page ?? 1), 1);
        $page = min($page, $total);
        // 错题本「重做」按题号直达：题目在知识点内不存在时不静默跳到第一题
        $qid = intval($this->request->questionid ?? 0);
        if($qid > 0)
        {
            $position = array_search($qid, $questionIds, true);
            if($position === false)error('该题不属于当前知识点', 404, 'exam.question_not_found');
            $page = intval($position) + 1;
        }
        if($page > 1)
        {
            $this->touchProgress(intval($user->userid), $pointId, $page, $total);
        }
        $questionId = $questionIds[$page - 1];
        $isFavor = Favor::getQuery()->where('favorquestionid',$questionId)
            ->where('favorpassport',$user->userpassport)
            ->first();
        $question = Question::find($questionId);
        $question->isFavor = (bool)$isFavor;
        if($question->questionparent > 0)
        {
            $parent = Question::find($question->questionparent);
            $question->parent = $parent->question;
            $question->parentQuestionType = $parent->questiontype;
        }
        $states = AnswerService::states(intval($user->userid), intval($this->basic->basicid), $pointId);
        $question->questionhtml = json_decode($question->questionhtml,true);
        $questionType = $this->questionType($question->questiontype);
        if($questionType && in_array(intval($questionType['questchoice'] ?? 0),[1,2,3],true))
        {
            // 选择题答案统一为升序字母串，前端回填「正确答案」时才不会出现 BA 这类录入顺序
            $question->questionanswer = ExamService::normalizeChoiceAnswer($question->questionanswer);
        }
        return [
            'question' => $question->getRaw(),
            'total' => $total,
            'page' => $page,
            'answered' => count($states),
            'state' => $states[$questionId] ?? null,
            'stats' => AnswerService::stats(intval($user->userid), intval($this->basic->basicid), $pointId),
        ];
    }

    /**
     * 单题判题：服务端比对答案并落库，同时推进该知识点的练习进度。
     */
    public function Answer(): array
    {
        $user = $this->request->getUser();
        $userId = intval($user?->userid);
        $pointId = intval($this->request->pointid ?? 0);
        $questionId = intval($this->request->questionid ?? 0);
        $userAnswer = trim((string)($this->request->answer ?? ''));
        if(!$pointId || !in_array($pointId, $this->allPointIds(), true))error('不存在的知识点', 404, 'exam.point_not_found');
        if(!$questionId)error('缺少题目参数', 400, 'exam.question_not_found');
        $questionIds = $this->pointQuestionIds($pointId);
        if(!in_array($questionId, $questionIds, true))error('该题不属于当前知识点', 404, 'exam.question_not_found');
        $question = Question::find($questionId);
        if(!$question->questionid)error('题目不存在', 404, 'exam.question_not_found');
        $type = $this->questionType(intval($question->questiontype));
        $mode = PracticeJudgeService::mode($type);
        if($mode !== PracticeJudgeService::MODE_MANUAL && $userAnswer === '')
        {
            error('请先作答再提交', 422, 'exam.answer_invalid');
        }
        $correct = PracticeJudgeService::judge($question->getRaw(), $type, $userAnswer);
        if($mode !== PracticeJudgeService::MODE_MANUAL && $correct === null)
        {
            error('该题暂无法判定答案，请联系管理员核对题库', 422, 'exam.answer_invalid');
        }
        $total = count($questionIds);
        $record = ['attempts' => 0, 'firstCorrect' => $correct, 'lastCorrect' => $correct];
        $number = 0;
        try {
            $record = Question::getDB()->transaction(function () use ($userId, $pointId, $question, $userAnswer, $correct, $total, &$number) {
                $record = AnswerService::record(
                    $userId,
                    intval($this->basic->basicid),
                    $pointId,
                    $question->getRaw(),
                    $userAnswer,
                    $correct
                );
                $number = $this->touchProgress(
                    $userId,
                    $pointId,
                    AnswerService::answeredCount($userId, intval($this->basic->basicid), $pointId),
                    $total
                );
                return $record;
            });
        } catch (Throwable $e) {
            error('作答记录保存失败，请稍后再试', 500, 'exam.answer_save_failed');
        }
        $rightAnswer = $mode === PracticeJudgeService::MODE_MANUAL ? '' : (string)$question->questionanswer;
        if($mode === PracticeJudgeService::MODE_CHOICE)
        {
            // 选择/判断题展示归一化后的答案，避免题库录入 BA 这类非升序值直接抛给学员
            $rightAnswer = ExamService::normalizeChoiceAnswer($rightAnswer);
        }
        return [
            'correct' => $correct,
            'mode' => $mode,
            'answer' => $rightAnswer,
            'explain' => (string)$question->questiondescribe,
            'number' => $number,
            'total' => $total,
            'attempts' => intval($record['attempts'] ?? 0),
            'firstCorrect' => $record['firstCorrect'] ?? $correct,
            'lastCorrect' => $record['lastCorrect'] ?? $correct,
            'stats' => AnswerService::stats($userId, intval($this->basic->basicid), $pointId),
        ];
    }

    /**
     * 某知识点逐题作答状态，供练习页回填和断点续做。
     */
    public function States(): array
    {
        $user = $this->request->getUser();
        $userId = intval($user->userid);
        $pointId = intval($this->request->pointid ?? 0);
        if(!$pointId || !in_array($pointId, $this->allPointIds(), true))error('不存在的知识点', 404, 'exam.point_not_found');
        $total = count($this->pointQuestionIds($pointId));
        $progress = ExerciseModel::getQuery()->select(['exernumber'])
            ->where('exerpointid', $pointId)
            ->where('exerbasicid', $this->basic->basicid)
            ->where('exeruserid', $userId)
            ->first();
        return [
            'states' => AnswerService::states($userId, intval($this->basic->basicid), $pointId),
            'number' => intval($progress['exernumber'] ?? 0),
            'total' => $total,
            'stats' => AnswerService::stats($userId, intval($this->basic->basicid), $pointId),
        ];
    }

    /**
     * 清空当前考场的练习记录（答题明细、练习进度、强化训练排期）。
     */
    public function Clear(): array
    {
        $user = $this->request->getUser();
        $userId = intval($user->userid);
        $rawPointId = $this->request->pointid ?? null;
        $pointId = 0;
        $pointName = '';
        if($rawPointId !== null && $rawPointId !== '')
        {
            $pointId = intval($rawPointId);
            if($pointId <= 0 || !in_array($pointId, $this->allPointIds(), true))error('不存在的知识点', 404, 'exam.point_not_found');
            $pointName = (string)(Point::find($pointId)->point ?? '');
        }
        try {
            $result = AnswerService::clearPractice($userId, intval($this->basic->basicid), $pointId);
        } catch (Throwable $e) {
            error('清空练习记录失败，请稍后再试', 500, 'exam.exercise_clear_failed');
        }
        return [
            'message' => $pointId > 0 ? '已清空「' . $pointName . '」的练习记录' : '已清空当前考场的练习记录',
            'pointid' => $pointId,
            'data' => $result,
        ];
    }

    /**
     * 知识点题目顺序：先「非子题」（普通题与材料题父题）按题目 ID 升序，
     * 再按父题顺序展开子题，与练习页分页保持一致。
     *
     * @return int[]
     */
    private function pointQuestionIds(int $pointId): array
    {
        $ids = array_values(array_unique(array_map('intval', array_column(
            Relation::getQuery()->select(['qkquestionid'])->where('qkpointid', $pointId)->get(),
            'qkquestionid'
        ))));
        if(!$ids)return [];
        $rows = Question::getQuery()->select(['questionid','questionisparent'])
            ->whereIn('questionid', $ids)
            ->where('questionparent', 0)
            ->orderBy('questionid','ASC')
            ->get();
        $list = [];
        $parentIds = [];
        foreach($rows as $row)
        {
            // 材料题父题本身没有答案，只作为子题的材料题干展示，不单独出题
            if(intval($row['questionisparent'] ?? 0) === 1)
            {
                $parentIds[] = intval($row['questionid']);
                continue;
            }
            $list[] = intval($row['questionid']);
        }
        if($parentIds)
        {
            $children = Question::getQuery()->select(['questionid','questionparent'])
                ->whereIn('questionparent', $parentIds)
                ->orderBy('questionparent','ASC')
                ->orderBy('questionsequence','ASC')
                ->orderBy('questionid','ASC')
                ->get();
            $covered = [];
            foreach($children as $child)
            {
                $list[] = intval($child['questionid']);
                $covered[intval($child['questionparent'])] = true;
            }
            // 兜底：没有子题的材料题仍然出题，避免整题消失
            foreach($parentIds as $parentId)
            {
                if(!isset($covered[$parentId]))$list[] = $parentId;
            }
        }
        return $list;
    }

    /**
     * 把练习进度刷到指定题号（不超过总题量），返回最终题号。
     */
    private function touchProgress(int $userId, int $pointId, int $number, int $total): int
    {
        $basicId = intval($this->basic->basicid);
        $row = ExerciseModel::getQuery()->select(['exerid','exernumber'])
            ->where('exerpointid', $pointId)
            ->where('exerbasicid', $basicId)
            ->where('exeruserid', $userId)
            ->first();
        $target = min($total, max(0, $number));
        if($row)
        {
            $current = intval($row['exernumber'] ?? 0);
            if($target > $current)
            {
                ExerciseModel::getQuery()->where('exerid', intval($row['exerid']))->update(['exernumber' => $target]);
            }
            return max($current, $target);
        }
        ExerciseModel::getQuery()->insert([
            'exerpointid' => $pointId,
            'exerplanid' => 0,
            'exeruserid' => $userId,
            'exerbasicid' => $basicId,
            'exernumber' => $target,
            'exerqutype' => 0,
        ]);
        return $target;
    }

    /**
     * 当前考场配置的全部知识点 id。
     *
     * @return int[]
     */
    private function allPointIds(): array
    {
        $sectionPoints = (array)($this->basic->basicpoint ?? []);
        if(!$sectionPoints)return [];
        return array_values(array_map('intval', array_merge(...array_values($sectionPoints))));
    }

    /**
     * @return array<string, mixed>
     */
    private function questionType(int $typeId): array
    {
        static $types = null;
        if($types === null)
        {
            $types = array_column(QuestionType::getAll(), null, 'questid');
        }
        return $types[$typeId] ?? ['questid' => $typeId, 'questsort' => 0, 'questchoice' => 1];
    }
}