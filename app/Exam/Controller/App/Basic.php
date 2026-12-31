<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\ExamMember;
use PHPEMS\App\Exam\Service\Model\ExamPrice;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\App\Exam\Service\Model\Relation;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\Exam\Service\Model\Subject;
use PHPEMS\App\Exam\Service\RenderService;
use PHPEMS\App\User\Service\Model\UserExpense;
use PHPEMS\App\User\Service\Model\UserMoney;
use PHPEMS\Lib\Core\Request\Json;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;


class Basic extends Controller implements ControllerInterface
{
    
    static protected array $publicFlows = ['Auth','Exam','Json'];

    protected ExamSession $session;
    protected \PHPEMS\App\Exam\Service\Model\Basic $basic;

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
        $this->session = $this->request->getStore('session');
        $this->basic = $this->request->getStore('basic');
    }

    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'current' => 'CurrentBasic',
            'detail' => 'QuestionDetail',
            'point' => 'SectionPoint',
            'subject' => 'Subject'
        ];
    }

    static public function withFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [
            'current' => ['Auth','Exam','Json']
        ];
        return $flows[$action]??static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'):array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action]??[];
    }



    public function Subject(): array
    {
        $subject = Subject::find($this->basic->basicsubjectid);
        return $subject->getRaw();
    }

    public function SectionPoint(): array
    {
        $sectionIds = array_keys($this->basic->basicpoint);
        $pointIds = array_merge(...$this->basic->basicpoint);
        $sections = Section::getQuery()->select(['sectionid','section'])->whereIn('sectionid', $sectionIds)->get();
        $tmpPoints = Point::getQuery()->select(['pointid','point','pointsectionid'])->whereIn('pointid', $pointIds)->get();
        $points = [];
        foreach($tmpPoints as $point)
        {
            $points[$point['pointsectionid']][] = [
                'pointid' => $point['pointid'],
                'point' => $point['point'],
            ];
        }
        return ['sections' => $sections,'points' => $points];
    }


    public function CurrentBasic(): array
    {
        $basic = $this->basic->getRaw();
        return $basic??[];
    }

    public function Data(): array
    {
        if($this->basic->examConfig()['model'])
        {
            error(['error' => '错误的模式']);
        }
        // basicpoint 正常情况下已被 Exam 流程解码成数组；套一层空数组避免绑定为 null 时 spread 报错
        $points = array_merge([], ...($this->basic->basicpoint ?: []));
        $query = ExamService::getQuestionQueryWithRelation()->select(['DISTINCT questionid','question','questiontype','questionlevel','questionisparent'])
            ->whereIn('qkpointid',$points)
            ->where('questionparent',0)
            ->orderBy('questionid','ASC');
        $search = $this->request->search;
        // ?? 必须写在 intval() 里面：intval(null) 是 0，写在外面默认值永远不生效
        $page = intval($this->request->page ?? 1);
        $limit = intval($this->request->limit ?? 20);
        if($search['questionid']??false)$query->where('questionid',$search['questionid']);
        if($search['keyword']??false)$query->where('question','like','%'.$search['keyword'].'%');
        if($search['questiontype']??false)$query->where('questiontype',$search['questiontype']);
        if($search['questionlevel']??false)$query->where('questionlevel',$search['questionlevel']);
        if($search['questionisparent']??false)$query->where('questionisparent',$search['questionisparent'] - 1);
        if($search['points']??false){
            $query->whereIn('qkpointid',$search['points']);
        }
        elseif($search['sections']??false){
            $points = [];
            foreach($search['sections'] as $section)
            {
                $points = array_merge($points,$this->basic->basicpoint[$section]??[]);
            }
            $query->whereIn('qkpointid',$points);
        }
        $result = $query->paginate($page,$limit);
        array_walk($result['data'],function(&$item){
            $item['levelName'] = RenderService::levelName(intval($item['questionlevel'] ?? 1));
        });
        return $result;
    }

    public function QuestionDetail(): array
    {
        if($this->basic->examConfig()['model'])
        {
            error(['error' => '错误的模式']);
        }
        $questionId = intval($this->request->questionid ?? 0);
        if(!$questionId)error(['error' => '试题不存在或不在当前考场范围内','code' => 404,'errcode' => 'exam.question_not_found']);
        $question = Question::find($questionId)->getRaw();
        if(!($question['questionid'] ?? false))error(['error' => '试题不存在或不在当前考场范围内','code' => 404,'errcode' => 'exam.question_not_found']);

        // 越权防护：只允许看本考场 basicpoint 范围内的题；子题跟随父题校验
        $points = array_merge([], ...($this->basic->basicpoint ?: []));
        $scopeId = intval($question['questionparent'] ?? 0) ?: $questionId;
        $inRange = $points && Relation::getQuery()
            ->where('qkquestionid',$scopeId)
            ->whereIn('qkpointid',$points)
            ->count();
        if(!$inRange)error(['error' => '试题不存在或不在当前考场范围内','code' => 404,'errcode' => 'exam.question_not_found']);

        $question['levelName'] = RenderService::levelName(intval($question['questionlevel'] ?? 1));
        if($question['questionisparent'])
        {
            // 子题按录入顺序展示：questionsequence 正序，未录入时按 id 兜底
            $children = Question::getQuery()->orderBy('questionsequence','ASC')->orderBy('questionid','ASC')
                ->select(['questionid','questiontype','question','questionselect','questionselectnumber','questionselecttype','questionanswer','questiondescribe','questionsequence','questionlevel','questionhtml'])
                ->where('questionparent', '=', $questionId)
                ->get();
            array_walk($children,function(&$item){
                $item['questionhtml'] = json_decode($item['questionhtml'],true)??[];
                $item['levelName'] = RenderService::levelName(intval($item['questionlevel'] ?? 1));
            });
            $question['data'] = $children;
        }
        else $question['questionhtml'] = json_decode($question['questionhtml'],true)??[];
        return $question;
    }

    public function Index(): array
    {
        return [];
    }
}
