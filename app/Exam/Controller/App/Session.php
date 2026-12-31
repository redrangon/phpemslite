<?php

namespace PHPEMS\App\Exam\Controller\App;

use Exception;
use PHPEMS\App\Core\Service\Model\App;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\ExamSessionBuilder;
use PHPEMS\App\Exam\Service\ExamToken;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\ExamPaperSession;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Face\FaceProvider;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

use PHPEMS\App\Member\Service\Model\Member;
use PHPEMS\Lib\Utils\Env;

class Session extends Controller implements ControllerInterface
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
            'subject' => 'Subject',
            'verify' => 'FaceVerify',
            'draw' => 'Draw',
            'save' => 'Save',
            'recover' => 'Recover',
            'time' => 'Time',
            'finish' => 'Finish',
            'drop' => 'Drop',
            'retest' => 'ReTest'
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

    /**
     * 读取后台考试水印配置（x2_system_app.appcode=exam 的 appsetting）
     * 注意：这里不能直接调 Master\Setting::getConfig()，那个方法会写库，
     * 前台考试流程里只做只读读取 + 默认值兜底。
     */
    protected static function getWatermarkSetting(): array
    {
        $default = ['watermark' => 0, 'fontsize' => 16, 'color' => '#333333', 'rotate' => 0];
        $app = App::getAppByCode('exam');
        $setting = json_decode($app->appsetting ?? '', true);
        if(!is_array($setting))$setting = [];
        return [
            'watermark' => (int)($setting['watermark'] ?? $default['watermark']),
            'fontsize' => (int)($setting['fontsize'] ?? $default['fontsize']),
            'color' => (string)($setting['color'] ?? $default['color']),
            'rotate' => (int)($setting['rotate'] ?? $default['rotate']),
        ];
    }

    public function ReTest(): array
    {
        $ehId = $this->request->ehId??null;
        if(!$ehId)error(['error' => '错误的参数']);
        if($this->basic->examConfig()['model'] == 2)error(['error' => '错误的考场模式']);
        $history = ExamService::getExamHistoryWithDetailById($ehId);
        $session = [];
        $session['examsessionfacelist'] = [];
        $session['examsessionpaperid'] = $history['ehpaperid'];
        $session['examsessionpassport'] = $history['ehpassport'];
        $session['examsessionplanid'] = $history['ehplanid'];
        $session['examsessionbasicid'] = $history['ehbasicid'];
        $session['examsessiontype'] = 1;
        $session['examsession'] = $history['ehexam'];
        $session['examsessionstarttime'] = TIME;
        $session['examsessionid'] = bin2hex(random_bytes(32));
        $session['examsessiontoken'] = ExamToken::make($session['examsessionid'], Auth::getSessionSalt());
        $session['examsessionsetting'] = json_encode($history['ehdsetting'],JSON_UNESCAPED_UNICODE);
        $session['examsessionquestion'] = json_encode($history['ehdquestion'],JSON_UNESCAPED_UNICODE);
        $session['examsessionip'] = Env::getClientIp();
        $session['examsessionclient'] = Env::getClientEnv();
        $session = ExamPaperSession::fillWithInit($session);
        $session->toValidate();
        if($session->save())return ['sessionid' => $session->examSessionId];
        else error(['error' => '参数错误']);
    }

    public function Time()
    {
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        $leftTime = TIME - $session->examSessionStartTime;
        if($leftTime < 0 )
        {
            $leftTime = 0;
        }
        return ['time' => $leftTime];
    }

    public function Drop(): array
    {
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        if($session->examSessionPassport == $this->request->getUser()->userpassport)
        {
            $session->delete();
            return [];
        }
        error(['error' => '错误的参数请求']);
    }

    public function Recover(): array
    {
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        if($session->examSessionPassport == $this->request->getUser()->userpassport)
        {
            $token = ExamToken::make($session->examSessionId, Auth::getSessionSalt());
            if($session->examSessionToken == $token)
            {
                return [];
            }
            else
            {
                $session->examSessionToken = $token;
                if($session->save())return [];
                else error(['error' => '参数错误']);
            }
        }
        else error(['error' => '参数错误']);
    }

    public function Save(): array
    {
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        if(!$session->examsessionid)error(['error' => '会话不存在']);
        $token = ExamToken::make($session->examsessionid, Auth::getSessionSalt());
        // 会话 token 是「会话 + 当前登录盐」的摘要，换设备/会话重建后会失配。
        // 原实现失配时静默不保存、前端也拿不到任何回执，考生会以为已经存上了。
        // 现在：只要会话归属人仍是本人（身份已由 Auth 校验），失配就刷新 token 继续保存；
        // 并统一回传 saved，让前端能明确提示"未保存到服务器"。
        $saved = 0;
        if($token != $session->examSessionToken
            && $session->examSessionPassport == $this->request->getUser()->userpassport)
        {
            $session->examSessionToken = $token;
        }
        // 前端必须以「题目id => 答案」的对象提交。若传成非空下标数组（稀疏数组，
        // 例如 arr[454]='C' 得到的 472 个 null），落库就是垃圾数据，直接拒收。
        $answer = $this->request->userAnswer??[];
        $answerLegit = is_array($answer) && ($answer === [] || !array_is_list($answer));
        if($token == $session->examSessionToken && $answerLegit)
        {
            $session->examSessionUserAnswer = json_encode($answer,JSON_UNESCAPED_UNICODE);
            $session->examSessionSign = json_encode($this->request->signs??[],JSON_UNESCAPED_UNICODE);
            $saved = $session->save() ? 1 : 0;
        }
        $result = ['saved' => $saved];
        if($this->basic->basicfacetime && $this->basic->examConfig()['model'] == 2)
        {
            if(TIME - $this->session->esfadtime >= $this->basic->basicfacetime * 60)
            {
                $result['faceVerify'] = 1;
            }
        }
        return $result;
    }

    public function Finish(): array
    {
        if($this->basic->examConfig()['model'] == 2){
            if($this->basic->examConfig()['examnumber'] > 0)
            {
                $user = $this->request->getUser();
                $historyNumber = \PHPEMS\App\Exam\Service\Model\History::getQuery()->where('ehtype',2)
                    ->where('ehpassport',$user->userpassport)
                    ->where('ehbasicid',$this->basic->basicid)
                    ->count();
                if($historyNumber >= $this->basic->examConfig()['examnumber'])
                {
                    error(['error' => '考试次数已用完', 'code' => 409, 'errcode' => 'exam.times_exhausted']);
                }
            }
        }
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误，请联系监考老师！']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        // token 校验走 matches()：新算法优先，存量 md5 值也认，改造期间不会打断已开考的会话
        if(ExamToken::matches($session->examSessionToken, $session->examsessionid, Auth::getSessionSalt()))
        {
            $session->examSessionUserAnswer = $this->request->userAnswer??[];
            $session->examSessionSetting = json_decode($session->examSessionSetting,true);
            $session->examSessionQuestion = json_decode($session->examSessionQuestion,true);
            $session->examSessionFaceList = json_decode($session->examSessionFaceList,true);
            $result = ExamService::finishExamSession($session);
            return ['ehid' => $result];
        }
        error(['error' => '参数错误，请联系监考老师！']);
    }

    public function Delete(): array
    {
        $sessionId = $this->request->sessionid??null;
        $token = $this->request->token??null;
        if(!$sessionId || !$token)error(['error' => '参数错误']);
        $user = $this->request->getUser();
        $result = ExamPaperSession::getQuery()->where('sessionid', $sessionId)
            ->where('examsessiontoken', $token)
            ->where('examsessionpassport', $user->userpassport)
            ->where('examsessiontype',$this->basic->examConfig()['model'] === 2?:1)
            ->delete();
        if($result)return ['msg' => '删除成功'];
        else error(['error' => '操作失败']);
    }

    public function FaceVerify(): array
    {
        if(!$this->basic->basicfacetime)return ['faceVerify' => 1];
        $user = $this->request->getUser();
        $face = $this->request->face??null;
        if(!$face)error(['error' => '未上传照片', 'code' => 422, 'errcode' => 'exam.face_required']);
        $member = Member::findByPassport($user->userpassport);
        $photoPath = $member->photoPath();
        if(!$photoPath || !file_exists($photoPath))error(['error' => '用户未认证照片', 'code' => 422, 'errcode' => 'exam.face_profile_missing']);
        $source = base64_encode(file_get_contents($photoPath));
        if(!FaceProvider::FaceComparison($face,$source))error(['error' => '人脸识别校验失败', 'errcode' => 'exam.face_verify_failed']);
        else
        {
            try{
                $sessionId = $this->request->sessionid??null;
                $session = ExamPaperSession::findBySessionId($sessionId);
                // token 校验走 matches()：新算法优先，存量 md5 值也认，改造期间不会打断已开考的会话
                if(ExamToken::matches($session->examSessionToken, $session->examsessionid, Auth::getSessionSalt()))
                {
                    $examSessionFaceList = json_decode($session->examSessionFaceList,true)??[];
                    $imagePath = FaceProvider::PreventCheatingAndSave(
                        $face,
                        $examSessionFaceList,
                        null,
                        (string)$user->userpassport,
                        (string)$session->examsessionid
                    );
                    $examSessionFaceList[] = $imagePath;
                    $session->examSessionFaceList = json_encode($examSessionFaceList,JSON_UNESCAPED_UNICODE);
                    $this->session->esfadtime = TIME;
                    $this->session->save();
                }
                else throw new Exception('人脸识别校验失败');
            }catch (Exception $e){
                error(['error' => '人脸识别校验失败', 'errcode' => 'exam.face_verify_failed']);
            }
        }
        $this->session->esfadtime = TIME;
        $this->session->save();
        return [];
    }

    public function Data(): array
    {
        $user = $this->request->getUser();
        $data = ExamPaperSession::getQuery()->orderBy('esid','DESC')
            ->select(['esid','examsessionid','examsession','examsessionstarttime','examsessiontoken','examsessionsetting'])
            ->where('examsessiontype',$this->basic->examConfig()['model'] === 2?:1)
            ->where('examsessionplanid',0)
            ->where('examsessionpassport',$user->userpassport)
            ->where('examsessionbasicid',$this->basic->basicid)
            ->first();
        return $data??[];
    }

    public function Draw(): array
    {
        $paperId = $this->request->paperId??null;
        if(!$paperId)
        {
            if($this->basic->examConfig()['model'] == 2 && $this->basic->examConfig()['selectrule'] == 0)
            {
                $ids = $this->basic->examConfig()['self'];
                if(empty($ids))error(['error' => '后台配置错误']);
                $paperId = $ids[array_rand($ids)];
            }
            else error(['error' => '参数错误']);
        }
        $user = $this->request->getUser();
        $examSessionFaceList = [];
        if($this->basic->examConfig()['model'] == 2){
            if(!$this->basic->intime)error(['error' => '不在考试时间段', 'code' => 409, 'errcode' => 'exam.not_in_time']);
            if($this->basic->examConfig()['examnumber'] > 0)
            {
                $historyNumber = \PHPEMS\App\Exam\Service\Model\History::getQuery()->where('ehtype',2)
                    ->where('ehpassport',$user->userpassport)
                    ->where('ehbasicid',$this->basic->basicid)
                    ->where('ehplanid',0)
                    ->count();
                if($historyNumber >= $this->basic->examConfig()['examnumber'])
                {
                    error(['error' => '考试次数已用完', 'code' => 409, 'errcode' => 'exam.times_exhausted']);
                }
            }
            if($this->basic->basicfacetime > 0)
            {
                $face = $this->request->face??null;
                if(!$face)error(['error' => '未上传照片', 'code' => 422, 'errcode' => 'exam.face_required']);
                $member = Member::findByPassport($user->userpassport);
                $photoPath = $member->photoPath();
                if(!$photoPath || !file_exists($photoPath))error(['error' => '用户未认证照片', 'code' => 422, 'errcode' => 'exam.face_profile_missing']);
                $source = base64_encode(file_get_contents($photoPath));
                if(!FaceProvider::FaceComparison($face,$source))error(['error' => '人脸识别校验失败', 'errcode' => 'exam.face_verify_failed']);
                else
                {
                    $face = explode('base64,',$face,2);
                    $face = $face[1];
                    $imagePath = FaceProvider::PreventCheatingAndSave(
                        $face,
                        [],
                        null,
                        (string)$user->userpassport,
                        (string)$this->basic->basicid
                    );
                    $examSessionFaceList[] = $imagePath;
                    $this->session->esfadtime = TIME;
                    $this->session->save();
                }
            }
        }
        $paper = ExamPaper::find($paperId);
        if(!$paper->examid)error(['error' => '试卷配置错误', 'code' => 500, 'errcode' => 'exam.paper_invalid']);
        $paper->examSetting = json_decode($paper->examSetting,true);
        $paper->examQuestions = json_decode($paper->examQuestions,true);
        $paper->examScore = json_decode($paper->examScore,true);
        $session = [];
        $session['examsessionfacelist'] = $examSessionFaceList;
        $session['examsessionpaperid'] = $paperId;
        $session['examsessionpassport'] = $user->userpassport;
        $session['examsessionplanid'] = 0;
        $session['examsessionbasicid'] = $this->basic->basicid;
        $session['examsessiontype'] = match($this->basic->examConfig()['model']){
            2 => 2,
            default => 1,
        };
        $session['examsession'] = $paper->exam;
        $session['examsessionstarttime'] = TIME;
        $session['examsessionid'] = bin2hex(random_bytes(32));
        $session['examsessiontoken'] = ExamToken::make($session['examsessionid'], Auth::getSessionSalt());
        // 水印配置来自 x2_system_app(appcode=exam).appsetting，由 Master\Setting::setConfig 维护
        // 历史上该配置从未写入会话设置，导致前端水印功能形同虚设，此处补齐
        $watermark = self::getWatermarkSetting();
        $session['examsessionsetting'] = json_encode([
            'totalScore' => $paper->examTotalScore,
            'totalTime' => $paper->examTotalTime,
            'passMark' => $paper->examPassMark,
            // 选项乱序：试卷设置项，默认关闭；会话内固化，考试过程中不再变化
            'shuffleOptions' => ((int)($paper->examSetting['shuffleOptions'] ?? 0) === 1) ? 1 : 0,
            'questionTypeSort' => $paper->examSetting['lite'],
            'scaleModel' => $paper->examScaleModel,
            'type' => $paper->examType,
            'questionTypes' => $paper->examSetting['questionTypes'],
            'questionScore' => $paper->examScore??[],
            'watermark' => $watermark['watermark'],
            'fontsize' => $watermark['fontsize'],
            'color' => $watermark['color'],
            'rotate' => $watermark['rotate'],
            // 自动保存基准间隔（秒）：每个考生抽卷时随机 20-30，固化在会话里；
            // 前端每轮再叠 0-5 秒抖动，把全场保存请求的相位打散，避免同一秒集中冲击
            // （原实现是前端写死每 5 秒一次全量上传，300 人同场会形成同步尖峰）
            'saveInterval' => random_int(20, 30),
        ],JSON_UNESCAPED_UNICODE);
        // 兜住 basicpoint 为 null/空数组时 spread 报错；?? 用在 array_merge 之后永远不生效
        $pointIds = array_merge([], ...($this->basic->basicpoint ?: []));
        if($paper->examType == 2)
        {
            $session['examsessionquestion'] = ExamService::drawSelfPaper($paper,$pointIds);
        }
        else
        {
            $session['examsessionquestion'] = ExamService::drawPaper($paper,$pointIds);
        }
        $session['examsessionquestion'] = json_encode($session['examsessionquestion'],JSON_UNESCAPED_UNICODE);
        $session['examsessionip'] = Env::getClientIp();
        $session['examsessionclient'] = Env::getClientEnv();
        $session = ExamPaperSession::fillWithInit($session);
        $session->toValidate();
        if($session->save())return ['sessionid' => $session->examSessionId];
        else error(['error' => '参数错误']);
    }

    /**
     * 是否对选项做展示层乱序：仅考试模式 + 试卷开启 + 会话快照里确认为 1。
     *
     * @param array<string,mixed> $basicExam
     */
    private function shouldShuffleOptions(array $basicExam, string $sessionId, mixed $setting): bool
    {
        if ((int)($basicExam['model'] ?? 0) !== 2) return false;
        if ($sessionId === '') return false;
        if (!is_array($setting)) return false;
        return (int)($setting['shuffleOptions'] ?? 0) === 1;
    }

    public function index():array
    {
        $sessionId = $this->request->sessionId??null;
        if(!$sessionId)error(['error' => '参数错误']);
        $session = ExamPaperSession::findBySessionId($sessionId);
        // token 校验走 matches()：新算法优先，存量 md5 值也认，改造期间不会打断已开考的会话
        if(ExamToken::matches($session->examSessionToken, $session->examsessionid, Auth::getSessionSalt()))
        {
            $session->examSessionSetting = json_decode($session->examSessionSetting,true);
            $session->examSessionSign = json_decode($session->examSessionSign,true);
            $session->examSessionQuestion = json_decode($session->examSessionQuestion,true);
            $session->examSessionUserAnswer = json_decode($session->examSessionUserAnswer,true);
            $session->examSessionTimeList = json_decode($session->examSessionTimeList,true);
            $basicExam = $this->basic->examConfig();
            if($basicExam['model'] == 2)$basicExam['template'] = $basicExam['selftemplate'];
            else $basicExam['template'] = $basicExam['autotemplate'];
            $session->basicExam = $basicExam;
            // 选项乱序只在“考试模式 + 试卷开启”时生效，且以会话快照为准（旧会话缺字段按关闭处理）
            $shuffleOptions = $this->shouldShuffleOptions($basicExam, (string)$session->examsessionid, $session->examSessionSetting);
            $questionTypes = array_column(QuestionType::getAll(), null, 'questid');
            $formatedQuestions = ExamSessionBuilder::flatten(
                (array)$session->examSessionQuestion,
                (int)$basicExam['changesequence'],
                $shuffleOptions,
                (string)$session->examsessionid,
                $questionTypes
            );
            $session->examSessionQuestion = $formatedQuestions;
            return $session->getRaw();
        }
        else error(['error' => '参数错误']);
    }
}
