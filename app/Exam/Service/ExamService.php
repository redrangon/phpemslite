<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\App\Exam\Controller\Master\Paper;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamMember;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\ExamPaperSession;
use PHPEMS\App\Exam\Service\Model\Favor;
use PHPEMS\App\Exam\Service\Model\History;
use PHPEMS\App\Exam\Service\Model\HistoryDetail;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\App\Exam\Service\Model\Relation;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\Exam\Service\Model\Subject;
use PHPEMS\App\Member\Service\Model\Member;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\DataBase\QueryBuilder;

use PHPEMS\Lib\Utils\Env;

class ExamService
{
    public static function getBasicQueryWithMember():QueryBuilder
    {
        $memberTable = ExamMember::getTableName();
        $basicKey = Basic::getPrimaryKey();
        return Basic::getQuery()->join($memberTable, 'embasicid', '=', $basicKey);
    }

    public static function importBasicMember(array $data,int $basicId):void
    {
        $formatMember = [];
        foreach($data as $key => $item)
        {
            if($key)
            {
                if($item[0])
                {
                    $member = Member::findByPassport($item[0]);
                    if(!$member->mId)error('第'.($key + 1).'行出错，通行证号：'.$item[0].'不存在', 422, 'exam.import_invalid');
                }
                elseif($item[1])
                {
                    $user = User::findByUserName($item[1]);
                    if(!$user->userPassport)error('第'.($key + 1).'行出错，用户名：'.$item[1].'不存在', 422, 'exam.import_invalid');
                    $member = Member::findByPassport($user->userPassport);
                    if(!$member->mId)error('第'.($key + 1).'行出错，用户名：'.$item[1].'没有通行证ID', 422, 'exam.import_invalid');
                }
                else error('第'.($key + 1).'行出错，没有设置通行证或者用户名', 422, 'exam.import_invalid');
                $endTime = strtotime($item[2]);
                if($endTime < TIME)error('第'.($key + 1).'行出错，时间格式错误', 422, 'exam.import_invalid');
                $formatMember[] = [
                    'line' => $key + 1,
                    'passport' => $member->mPassport,
                    'endtime' => $endTime
                ];
            }
        }
        Basic::getDB()->transaction(function() use ($formatMember,$basicId){
            foreach($formatMember as $member)
            {
                $model = ExamMember::findByPassportAndSubjectId($member['passport'],$basicId);
                if(!$model->emId)
                {
                    $model = ExamMember::fillWithInit([
                        'embasicid' => $basicId,
                        'emendtime' => $member['endtime'],
                        'emstarttime' => TIME,
                        'empassport' => $member['passport'],
                    ]);
                    $model->toValidate();
                    if(!$model->save()){
                        error('第'.$member['line'].'行出错，该用户无法添加', 422, 'exam.import_invalid');
                    }
                }
                else
                {
                    if($model->emendtime != $member['endtime'])
                    {
                        $model->emendtime = $member['endtime'];
                        if(!$model->save()) {
                            error('第'.$member['line'].'行出错，该用户无法修改', 422, 'exam.import_invalid');
                        }
                    }
                }
            }
        });
    }

    public static function getExamHistoryQueryWithDetail():QueryBuilder
    {
        $detailTable = HistoryDetail::getTableName();
        $detailKey = HistoryDetail::getPrimaryKey();
        return History::getQuery()->join($detailTable, 'ehid', '=', $detailKey);
    }

    public static function getFavorQueryWithQuestion():QueryBuilder
    {
        $questionTable = Question::getTableName();
        $questionKey = Question::getPrimaryKey();
        return Favor::getQuery()->join($questionTable, 'favorquestionid', '=', $questionKey);
    }

    public static function getSubjectPaperNumber(int $subjectId):int
    {
        return ExamPaper::getQuery()->where('examsubject', '=', $subjectId)->count('1');
    }

    public static function getPaperQueryWithSubject():QueryBuilder
    {
        $subjectTable = Subject::getTableName();
        $subjectKey = Subject::getPrimaryKey();
        return ExamPaper::getQuery()->join($subjectTable, 'examsubject', '=', $subjectKey)->orderBy('examid', 'DESC');
    }

    public static function getSubjectPointIds(int $subjectId):array
    {
        $points = self::getPointQueryWithSection()->select(['pointid'])->where('sectionsubjectid', '=', $subjectId)->get();
        $ids = [];
        foreach ($points as $point) {
            $ids[] = $point['pointid'];
        }
        return $ids;
    }

    public static function getPointQueryWithSection():QueryBuilder
    {
        $sectionTable = Section::getTableName();
        $sectionKey = Section::getPrimaryKey();
        return Point::getQuery()->join($sectionTable, 'pointsectionid', '=', $sectionKey);
    }

    public static function getSubjectQuestionNumber(int $subjectId):int
    {
        $numbers = self::getPointQueryWithSection()->select(['pointnumber'])->where('sectionsubjectid', '=', $subjectId)->get();
        $questionNumber = 0;
        foreach ($numbers as $number) {
            $number = json_decode($number['pointnumber'],true)??[];
            $number = array_values($number);
            $questionNumber += array_sum($number);
        }
        return $questionNumber;
    }

    public static function setQuestionRelation(array $points = [], int $questionId = 0):bool
    {
        $relations = Relation::getQuery()->select(['qkid','qkpointid'])->where('qkquestionid', '=', $questionId)->get();
        $relationPoints = [];
        foreach ($relations as $relation) {
            $relationPoints[] = $relation['qkpointid'];
        }
        $points = array_values(array_diff($points, $relationPoints));
        try{
            Relation::getDB()->transaction(function() use($points, $questionId) {
                foreach ($points as $point) {
                    $item = [
                        'qkpointid' => $point,
                        'qkquestionid' => $questionId,
                        'qkstatus' => 1
                    ];
                    Relation::getQuery()->insert($item);
                }
            });
        }catch (\Throwable $e){
            // 不把 SQL / 异常原文透给前端，按系统故障处理
            error('知识点关联保存失败，请稍后再试', 500, 'exam.point_relation_failed');
        }
        return true;
    }

    public static function formatQuestion(array $data, array $raw = []):array
    {
        if(empty($raw))
        {
            if($data['questionselect'])
            {
                $selector = explode("\n",trim($data['questionselect']));
                $data['questionselectnumber'] = count($selector);
                $data['questionhtml'] = json_encode($selector,JSON_UNESCAPED_UNICODE);
            }
        }
        elseif($data['questionselect']??false)
        {
            if($data['questionselect'] !== $raw['questionselect'] || empty($raw['questionhtml']) || $data['questiontype'] !== $raw['questiontype'])
            {
                $selector = explode("\n",trim($data['questionselect']));
                $data['questionselectnumber'] = count($selector);
                $data['questionhtml'] = json_encode($selector,JSON_UNESCAPED_UNICODE);
            }
            else
            {
                $data['questionselectnumber'] = null;
                $data['questionhtml'] = null;
            }
        }
        if(is_array($data['questionanswer']))
        {
            sort($data['questionanswer']);
            $data['questionanswer'] = implode('',$data['questionanswer']);
        }
        return $data;
    }

    public static function getExamHistoryWithDetailById(int $ehId):array
    {
        $data = History::find($ehId)->getRaw();
        if($data) {
            $data['ehstarttime'] = $data['ehstarttime'] > 0 ? date('Y-m-d H:i:s', $data['ehstarttime']) : '';
            $data['ehendtime'] = $data['ehendtime'] > 0 ? date('Y-m-d H:i:s', $data['ehendtime']) : '';
            $data['ehdecidetime'] = $data['ehdecidetime'] > 0 ? date('Y-m-d H:i:s', $data['ehdecidetime']) : '';
            $detail = HistoryDetail::findByEhid($ehId)->getRaw();
            $detail['ehdscores'] = json_decode($detail['ehdscores'], true);
            $detail['ehdsetting'] = json_decode($detail['ehdsetting'], true);
            $detail['ehdquestion'] = json_decode($detail['ehdquestion'], true);
            $detail['ehdanswer'] = json_decode($detail['ehdanswer'], true);
            $detail['ehdtimes'] = json_decode($detail['ehdtimes'], true);
            $data = [...$data, ...$detail];
        }
        return empty($data)?error(['error' => '不存在的记录']):$data;
    }

    static public function refreshPointCache(int $pointId):bool
    {
        $point = Point::find($pointId);
        $data = self::getQuestionQueryWithRelation()->select(['questionid','questiontype','questionchildnumber','questionlevel'])
            ->where('qkpointid',$pointId)
            ->where('questionparent',0)
            ->get();
        $number = [];
        $ids = [];
        foreach ($data as $item) {
            if(!isset($number[$item['questiontype']]))$number[$item['questiontype']] = 0;
            $number[$item['questiontype']] += $item['questionchildnumber'];
            $ids[$item['questiontype']][$item['questionlevel']][] = $item['questionid'];
        }
        $point->pointnumber = json_encode($number,JSON_UNESCAPED_UNICODE);
        $point->pointquestions = json_encode($ids,JSON_UNESCAPED_UNICODE);
        return (bool)$point->save();
    }

    public static function getQuestionQueryWithRelation():QueryBuilder
    {
        $questionTable = Question::getTableName();
        $questionKey = Question::getPrimaryKey();
        return Relation::getQuery()->join($questionTable, 'qkquestionid', '=', $questionKey);
    }

    static public function drawSelfPaper(ExamPaper $paper, array $pointRange = []):array
    {
        $data = [];
        $questionIds = array_column($paper->examQuestions,'questions');
        $rowIds = array_column($paper->examQuestions,'rowsquestions');
        $questionIds = array_merge(...$questionIds);
        $rowIds = array_merge(...$rowIds);
        $totalIds = array_merge($questionIds,$rowIds);
        $relations = Relation::getQuery()->select(['qkquestionid','qkpointid'])
            ->whereIn('qkquestionid',$totalIds)
            ->whereIn('qkpointid',$pointRange)
            ->get();
        $questionRelations = [];
        foreach($relations as $relation)
        {
            $questionRelations[$relation['qkquestionid']][] = $relation['qkpointid'];
        }
        $questions = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionlevel','questionisparent','questionanswer','questionselecttype'])
            ->whereIn('questionid',array_merge($questionIds,$rowIds))
            ->where('questionparent',0)
            ->get();
        $children = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionlevel','questionparent','questionanswer','questionselecttype'])
            ->whereIn('questionparent',$rowIds)
            ->orderBy('questionparent','ASC')
            ->orderBy('questionsequence','ASC')
            // 子题顺序必须稳定：questionsequence 未录入（全为 0）时按 id 兜底，
            // 保证同一题帽下的 ①②③ 与录入顺序一致，不随查询返回顺序漂移
            ->orderBy('questionid','ASC')
            ->get();
        $tmpChildren = [];
        foreach($children as $child)
        {
            $child['questionhtml'] = json_decode($child['questionhtml'],true);
            $tmpChildren[$child['questionparent']][] = $child;
        }
        foreach($questions as $question)
        {
            $question['points'] = $questionRelations[$question['questionid']]??[];
            if($question['questionisparent'])
            {
                $question['children'] = $tmpChildren[$question['questionid']]??null;
                $data[$question['questiontype']]['rowsQuestions'][] = $question;
            }
            else
            {
                $question['questionhtml'] = json_decode($question['questionhtml'],true);
                $data[$question['questiontype']]['questions'][] = $question;
            }
        }
        return $data;
    }

    static public function drawPaper(ExamPaper $paper, array $pointRange):array
    {
        if($paper->examScaleModel)return self::drawScalePaper($paper);
        $points = Point::getQuery()->select(['pointid','pointquestions'])
            ->whereIn('pointid',$pointRange)
            ->get();
        array_walk($points,function(&$item){
            $item['pointquestions'] = json_decode($item['pointquestions'],true);
        });
        $ids = [];
        foreach($points as $point){
            foreach($point['pointquestions'] as $key => $questions){
                foreach($questions as $level => $question){
                    if(!isset($ids[$key][$level]))$ids[$key][$level] = [];
                    $ids[$key][$level] = [...$ids[$key][$level],...$question];
                }
            }
        }
        $questions = [];
        $existsIds = [];
        foreach($paper->examSetting['questionTypes'] as $key => $questionType){
            if($questionType['number'])
            {
                $questions[$key] = [
                    'questions' => [],
                    'rowsQuestions' => [],
                ];
                $numbers = [1 => $questionType['easyNumber'],$questionType['middleNumber'],$questionType['hardNumber']];
                foreach($numbers as $level => $number)
                {
                    if($number < 1)continue;
                    $ids[$key][$level] = array_diff($ids[$key][$level]??[],$existsIds);
                    if(count($ids[$key][$level]) <= $number)
                    {
                        $tmpIds = $ids[$key][$level];
                    }
                    else
                    {
                        $tmpIds = array_rand($ids[$key][$level],$number);
                        if(!is_array($tmpIds))$tmpIds = [$tmpIds];
                        $tmpIds = array_intersect_key($ids[$key][$level], array_flip($tmpIds));
                    }

                    $relations = Relation::getQuery()->select(['qkquestionid','qkpointid'])
                        ->whereIn('qkquestionid',$tmpIds)
                        ->whereIn('qkpointid',$pointRange)
                        ->get();
                    $questionRelations = [];
                    foreach($relations as $relation)
                    {
                        $questionRelations[$relation['qkquestionid']][] = $relation['qkpointid'];
                    }
                    $tmpQuestions = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionisparent','questionanswer','questionselecttype'])
                        ->whereIn('questionid',$tmpIds)
                        ->get();
                    $levelNumber = 0;
                    foreach($tmpQuestions as $question){
                        $question['points'] = $questionRelations[$question['questionid']]??[];
                        if($question['questionisparent'])
                        {
                            $existsIds[] = $question['questionid'];
                            $children = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionlevel','questionparent','questionanswer','questionselecttype'])
                                ->where('questionparent',$question['questionid'])
                                ->orderBy('questionsequence','ASC')
                                ->orderBy('questionid','ASC')
                                ->get();
                            if(($levelNumber + count($children)) < $number)
                            {
                                array_walk($children,function(&$item){
                                    $item['questionhtml'] = json_decode($item['questionhtml'],true);
                                });
                                $question['children'] = $children;
                                $levelNumber += count($children);
                            }
                            else
                            {
                                $question['children'] = [];
                                foreach($children as $child){
                                    $child['questionhtml'] = json_decode($child['questionhtml'],true);
                                    $question['children'][] = $child;
                                    $levelNumber++;
                                    if($levelNumber == $number)break;
                                }
                            }
                            $questions[$key]['rowsQuestions'][] = $question;
                            if($levelNumber == $number)break;
                        }
                        else
                        {
                            $question['questionhtml'] = json_decode($question['questionhtml'],true);
                            $questions[$key]['questions'][] = $question;
                            $existsIds[] = $question['questionid'];
                            $levelNumber++;
                            if($levelNumber == $number)break;
                        }
                    }
                }
            }
        }
        return $questions;
    }

    static private function drawScalePaper(ExamPaper $paper):array
    {
        $questions = [];
        $existsIds = [];
        $points = [];
        foreach($paper->examSetting['questionTypes'] as $key => $questionType){
            if($questionType['number'])
            {
                $questions[$key] = [
                    'questions' => [],
                    'rowsQuestions' => [],
                ];
                if(isset($paper->examSetting['examScale'][$key]) && $paper->examSetting['examScale'][$key])
                {
                    $scales = explode("\n",$paper->examSetting['examScale'][$key]);
                    $scales = array_filter($scales,function($item){
                        return trim($item);
                    });
                    array_walk($scales,function(&$item){
                        $item = explode(":",$item);
                    });
                    foreach($scales as $scale)
                    {
                        $pointIds = explode(",",$scale[0]);
                        $ids = [];
                        foreach($pointIds as $pointId)
                        {
                            if(!isset($points[$pointId]))
                            {
                                $points[$pointId] = Point::find($pointId)->getRaw();
                                $points[$pointId]['pointquestions'] = json_decode($points[$pointId]['pointquestions'],true);
                            }
                            $point = $points[$pointId];
                            if(!empty($point['pointquestions'][$key]))
                            {
                                foreach($point['pointquestions'][$key] as $level => $question){
                                    if(!isset($ids[$level]))$ids[$level] = [];
                                    $ids[$level] = [...$ids[$level],...$question];
                                }
                            }
                        }
                        $numbers = explode(",",$scale[2]);
                        foreach($numbers as $sub => $number)
                        {
                            if($number < 1)continue;
                            $level = $sub + 1;
                            if(isset($ids[$level]))
                            {
                                $ids[$level] = array_diff($ids[$level],$existsIds);
                                if(count($ids[$level]) <= $number)
                                {
                                    $tmpIds = $ids[$level];
                                }
                                else
                                {
                                    $tmpIds = array_rand($ids[$level],$number);
                                    if(!is_array($tmpIds))$tmpIds = [$tmpIds];
                                }
                                $tmpIds = array_intersect_key($ids[$level], array_flip($tmpIds));
                                $relations = Relation::getQuery()->select(['qkquestionid','qkpointid'])
                                    ->whereIn('qkquestionid',$tmpIds)
                                    ->get();
                                $questionRelations = [];
                                foreach($relations as $relation)
                                {
                                    $questionRelations[$relation['qkquestionid']][] = $relation['qkpointid'];
                                }
                                $tmpQuestions = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionisparent','questionanswer','questionselecttype'])
                                    ->whereIn('questionid',$tmpIds)
                                    ->get();
                                $levelNumber = 0;
                                foreach($tmpQuestions as $question){
                                    $question['points'] = $questionRelations[$question['questionid']]??[];
                                    if($question['questionisparent'])
                                    {
                                        $existsIds[] = $question['questionid'];
                                        $children = Question::getQuery()->select(['questionid','questiontype','question','questionhtml','questionlevel','questionparent','questionanswer','questionselecttype'])
                                            ->where('questionparent',$question['questionid'])
                                            ->orderBy('questionsequence','ASC')
                                            ->orderBy('questionid','ASC')
                                            ->get();
                                        if(($levelNumber + count($children)) < $number)
                                        {
                                            array_walk($children,function(&$item){
                                                $item['questionhtml'] = json_decode($item['questionhtml'],true);
                                            });
                                            $question['children'] = $children;
                                        }
                                        else
                                        {
                                            $question['children'] = [];
                                            foreach($children as $child){
                                                $child['questionhtml'] = json_decode($child['questionhtml'],true);
                                                $question['children'][] = $child;
                                                $levelNumber++;
                                                if($levelNumber == $number)break;
                                            }
                                        }
                                        $questions[$key]['rowsQuestions'][] = $question;
                                    }
                                    else
                                    {
                                        $question['questionhtml'] = json_decode($question['questionhtml'],true);
                                        $questions[$key]['questions'][] = $question;
                                        $existsIds[] = $question['questionid'];
                                        $levelNumber++;
                                        if($levelNumber == $number)break;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
        return $questions;
    }

    public static function finishExamSession(ExamPaperSession $examSession):int
    {
        $userAnswers = $examSession->examSessionUserAnswer;
        array_walk($userAnswers,function(&$item){
            if(is_array($item))$item = implode('',$item);
        });
        $questionScore = $examSession->examSessionSetting['questionScore'];
        $defaultScore = [];
        foreach($examSession->examSessionSetting['questionTypes'] as $key => $questionType){
            $defaultScore[$key] = $questionType['score'];
        }
        $questionTypes = QuestionType::getAll();
        $questionTypes = array_column($questionTypes,null,'questid');

        $scores = [];
        $hasSubjective = 0;
        foreach($examSession->examSessionQuestion as $key => $sessionQuestions)
        {
            // 必须加括号：|| 的优先级高于 ??，不加会解析成 $a ?? (false || $b) ?? false
            if(($sessionQuestions['questions'] ?? false) || ($sessionQuestions['rowsQuestions'] ?? false))
            {
                if(!$questionTypes[$key]['questsort'])
                {
                    if(!empty($sessionQuestions['questions']) && is_array($sessionQuestions['questions']))
                    {
                        foreach($sessionQuestions['questions'] as $question)
                        {
                            if(!isset($questionScore[$question['questionid']]))
                            {
                                $questionScore[$question['questionid']] = $defaultScore[$key];
                            }
                            if($userAnswers[$question['questionid']]??false)
                            {
                                if(self::normalizeChoiceAnswer($question['questionanswer']) === self::normalizeChoiceAnswer($userAnswers[$question['questionid']]))
                                {
                                    $scores[$question['questionid']] = $questionScore[$question['questionid']];
                                }
                                else
                                {
                                    if($questionTypes[$key]['questchoice'] == 3)
                                    {
                                        $scores[$question['questionid']] = self::partialChoiceScore($questionScore[$question['questionid']], $question['questionanswer'], $userAnswers[$question['questionid']]);
                                    }
                                    else $scores[$question['questionid']] = 0;
                                }
                            }
                            else
                            {
                                $scores[$question['questionid']] = 0;
                            }
                        }
                    }
                }
                else
                {
                    $hasSubjective = 1;
                    foreach($sessionQuestions['questions'] as $question) {
                        if (!isset($questionScore[$question['questionid']])) {
                            $questionScore[$question['questionid']] = $defaultScore[$key];
                        }
                    }
                }
                if(!empty($sessionQuestions['rowsQuestions']) && is_array($sessionQuestions['rowsQuestions']) )
                {
                    $tmp = $sessionQuestions['rowsQuestions'];
                    foreach($tmp as $rows)
                    {
                        foreach($rows['children'] as $question)
                        {
                            if(!isset($questionScore[$question['questionid']]))
                            {
                                $questionScore[$question['questionid']] = $defaultScore[$key];
                            }
                            if(!$questionTypes[$question['questiontype']]['questsort'])
                            {
                                if($userAnswers[$question['questionid']]??false)
                                {
                                    if(self::normalizeChoiceAnswer($question['questionanswer']) === self::normalizeChoiceAnswer($userAnswers[$question['questionid']]))
                                    {
                                        $scores[$question['questionid']] = $questionScore[$question['questionid']];
                                    }
                                    else
                                    {
                                        if($questionTypes[$question['questiontype']]['questchoice'] == 3)
                                        {
                                            $scores[$question['questionid']] = self::partialChoiceScore($questionScore[$question['questionid']], $question['questionanswer'], $userAnswers[$question['questionid']]);
                                        }
                                        else $scores[$question['questionid']] = 0;
                                    }
                                }
                                else
                                {
                                    $scores[$question['questionid']] = 0;
                                }
                            }
                            else $hasSubjective = 1;
                        }
                    }
                }
            }
        }
        $score = round(array_sum($scores),2);
        $historyData = [
            'ehplanid' => $examSession->examSessionPlanId,
            'ehpaperid' => $examSession->examSessionPaperid,
            'ehexam' => $examSession->examSession,
            'ehtype' => $examSession->examSessionType,
            'ehbasicid' => $examSession->examSessionBasicId,
            'ehtime' => TIME - $examSession->examSessionStartTime,
            'ehscore' => $score,
            'ehpassport' => $examSession->examSessionPassport,
            'ehstarttime' => $examSession->examSessionStartTime,
            'ehendtime' => TIME,
            'ehstatus' => $hasSubjective?0:1,
            'ehneedresit' => 0,
            'ehispass' => $score >= $examSession->examSessionSetting['passMark']?1:0,
            'ehstats' => "",
            'ehstartip' => $examSession->examSessionIp,
            'ehendip' => Env::getClientIp(),
            'ehstartclient' => $examSession->examSessionClient,
            'ehendclient' => Env::getClientEnv()
        ];
        $history = History::fillWithInit($historyData);
        $examSession->examSessionSetting = [...$examSession->examSessionSetting,'questionScore' => $questionScore];
        $detailData = [
            'ehdscores' => json_encode($scores,JSON_UNESCAPED_UNICODE),
            'ehdsetting' => json_encode($examSession->examSessionSetting,JSON_UNESCAPED_UNICODE),
            'ehdquestion' => json_encode($examSession->examSessionQuestion,JSON_UNESCAPED_UNICODE),
            'ehdanswer' => json_encode($userAnswers,JSON_UNESCAPED_UNICODE),
            'ehdfacelist' => json_encode($examSession->examSessionFaceList,true),
            'ehdtimes' => json_encode([],JSON_UNESCAPED_UNICODE)
        ];
        $detail = HistoryDetail::fillWithInit($detailData);
        return History::getDB()->transaction(function () use ($history,$detail,$examSession) {
            $history->toValidate();
            $history->save();
            $ehId = $history->ehid;
            $detail->ehdEhId = $ehId;
            $detail->toValidate();
            $detail->save();
            $examSession->delete();
            return $ehId;
        });
    }

    /**
     * 选择题答案归一化：去空白、转大写、按字母排序去重。
     *
     * 题库里的多选答案存在 BA / CB / CBA 这类非升序录入，前端提交恒为升序，
     * 直接用 == 比对会把正确答案判成错，这里统一口径后再比较。
     * 非纯字母答案（填空、主观题）原样返回，不参与排序。
     */
    public static function normalizeChoiceAnswer(mixed $answer):string
    {
        $answer = preg_replace('/[\s　]+/u','',strtoupper(trim((string)$answer)));
        if($answer === '' || !preg_match('/^[A-Z]+$/',$answer))return $answer;
        $letters = array_values(array_unique(str_split($answer)));
        sort($letters);
        return implode('',$letters);
    }

    /**
     * 不定项选择的部分给分：按命中字母占正确字母的比例折算。
     */
    static private function partialChoiceScore(mixed $score, mixed $rightAnswer, mixed $userAnswer):float
    {
        $rightLetters = str_split(self::normalizeChoiceAnswer($rightAnswer));
        $userLetters = str_split(self::normalizeChoiceAnswer($userAnswer));
        if(!$rightLetters)return 0;
        $hit = count(array_intersect($userLetters,$rightLetters));
        return round((float)$score * $hit / count($rightLetters),2);
    }

    static public function cacheExamHistoryDetail(History $history):History
    {
        $detail = HistoryDetail::findByEhId($history->ehid);
        if($detail->ehdid)
        {
            $detail->ehdscores = json_decode($detail->ehdscores,true);
            $detail->ehdsetting = json_decode($detail->ehdsetting,true);
            $detail->ehdquestion = json_decode($detail->ehdquestion,true);
            $detail->ehdanswer = json_decode($detail->ehdanswer,true);
            $ehstats = [
                'setting' => [
                    'totalScore' => $detail->ehdsetting['totalScore'],
                    'totalTime' => $detail->ehdsetting['totalTime'],
                    'passMark' => $detail->ehdsetting['passMark'],
                ]
            ];
            if($history->ehstatus) {
                $totalTypeNumber = [];
                $rightTypeNumber = [];
                $totalTypeScore = [];
                $rightTypeScore = [];
                $totalPointScore = [];
                $rightPointScore = [];
                $totalPointNumber = [];
                $rightPointNumber = [];
                foreach ($detail->ehdquestion as $key => $questionData) {
                    $totalTypeNumber[$key] = 0;
                    $rightTypeNumber[$key] = 0;
                    $totalTypeScore[$key] = 0;
                    $rightTypeScore[$key] = 0;
                    if ($questionData['questions'] ?? false) {
                        foreach ($questionData['questions'] as $question) {
                            $questionScore = $detail->ehdsetting['questionScore'][$question['questionid']] ?? $detail->ehdsetting['questionTypes'][$key]['score'] ?? 0;
                            $score = $detail->ehdscores[$question['questionid']] ?? 0;
                            $totalTypeNumber[$key]++;
                            if ($questionScore == $score) $rightTypeNumber[$key]++;
                            $totalTypeScore[$key] += $questionScore;
                            $rightTypeScore[$key] += $score;
                            if (!empty($question['points'])) {
                                foreach ($question['points'] as $point) {
                                    if (!isset($totalPointScore[$point])) $totalPointScore[$point] = 0;
                                    if (!isset($totalPointNumber[$point])) $totalPointNumber[$point] = 0;
                                    if (!isset($rightPointNumber[$point])) $rightPointNumber[$point] = 0;
                                    if (!isset($rightPointScore[$point])) $rightPointScore[$point] = 0;
                                    $totalPointScore[$point] += $questionScore;
                                    $totalPointNumber[$point]++;
                                    if ($questionScore == $score) $rightPointNumber[$point]++;
                                    $rightPointScore[$point] += $score;
                                }
                            }
                        }
                    }
                    if ($questionData['rowsQuestions'] ?? false) {
                        foreach ($questionData['rowsQuestions'] as $rows) {
                            foreach ($rows['children'] as $question) {
                                $questionScore = $detail->ehdsetting['questionScore'][$question['questionid']] ?? $detail->ehdsetting['questionTypes'][$key]['score'] ?? 0;
                                $score = $detail->ehdscores[$question['questionid']] ?? 0;
                                $totalTypeNumber[$key]++;
                                if ($questionScore == $score) $rightTypeNumber[$key]++;
                                $totalTypeScore[$key] += $questionScore;
                                $rightTypeScore[$key] += $score;
                                if (!empty($rows['points'])) {
                                    foreach ($rows['points'] as $point) {
                                        if (!isset($totalPointScore[$point])) $totalPointScore[$point] = 0;
                                        if (!isset($totalPointNumber[$point])) $totalPointNumber[$point] = 0;
                                        if (!isset($rightPointNumber[$point])) $rightPointNumber[$point] = 0;
                                        if (!isset($rightPointScore[$point])) $rightPointScore[$point] = 0;
                                        $totalPointScore[$point] += $questionScore;
                                        $totalPointNumber[$point]++;
                                        if ($questionScore == $score) $rightPointNumber[$point]++;
                                        $rightPointScore[$point] += $score;
                                    }
                                }
                            }
                        }
                    }
                }
                $ehstats['pointAnalysis'] = compact('totalPointScore', 'rightPointScore', 'totalPointNumber', 'rightPointNumber');
                $ehstats['questionTypeAnalysis'] = compact('totalTypeScore', 'rightTypeScore', 'totalTypeNumber', 'rightTypeNumber');
                $history->ehstats = json_encode($ehstats, JSON_UNESCAPED_UNICODE);
                $history->save();
            }
            else $history->ehstats = json_encode($ehstats, JSON_UNESCAPED_UNICODE);
        }
        return $history;
    }

    public static function importSectionWithPoint(array $data, int $subjectId):void
    {
        foreach($data as $item)
        {
            if($item['section']??false)
            {
                Section::getDB()->transaction(function () use ($item, $subjectId) {
                    $section = Section::fillWithInit([
                        'section' => $item['section'],
                        'sectionsubjectid' => $subjectId,
                        'sectiondescribe' => '',
                        'sectionsequence' => 0
                    ]);
                    if(!$section->save())error('章节保存失败，请重试', 500, 'exam.section_save_failed');
                    if($item['children']??false)
                    {
                        $sectionId = $section->sectionId;
                        foreach ($item['children'] as $point) {
                            $model = Point::fillWithInit([
                                'point' => $point,
                                'pointdescribe' => '',
                                'pointstatus' => 1,
                                'pointsectionid' => $sectionId,
                                'pointsequence' => 0
                            ]);
                            if(!$model->save())error('知识点保存失败，请重试', 500, 'exam.point_save_failed');
                        }
                    }
                });
            }
        }
    }

    public static function exportSectionWithPoint(int $subjectId):array
    {
        $sections = Section::getQuery()->select(['sectionid','section'])->where('sectionsubjectid', $subjectId)->get();
        array_walk($sections, function (&$item) {
//            $tmpData = Point::getQuery()->select(['pointid','point'])->where('pointsectionid', $item['sectionid'])->get();
//            $item['children'] = array_column($tmpData,'point');
            $item['children'] = Point::getQuery()->select(['pointid','point'])->where('pointsectionid', $item['sectionid'])->get();
        });
        return $sections;
    }
}