<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\ExamPaperSession;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\Model\History;
use PHPEMS\App\Exam\Service\Model\Subject;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;


class Exam extends Controller implements ControllerInterface
{
    
    static protected array $publicFlows = ['Auth','Exam','Json'];
    protected Basic $basic;
    protected ExamSession $session;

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
            'history' => 'ExamHistory',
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

    public function ExamHistory(): array
    {
        $page = $this->request->page ?? 1;
        $limit = $this->request->limit ?? 20;
        $query = History::getQuery()->orderBy('ehid', 'desc')
            ->where('ehbasicid',$this->basic->basicid)
            ->where('ehplanid',0)
            ->where('ehpassport',$this->request->getUser()->userpassport)
            ->where('ehtype',2);
        $data = $query->paginate($page,$limit);
        array_walk($data['data'], function (&$item) {
            $item['ehstarttime'] = date('Y-m-d H:i:s',$item['ehstarttime']);
            $item['ehendtime'] = date('Y-m-d H:i:s',$item['ehendtime']);
        });
        return $data;
    }

    public function FaceVerify(): array
    {
        $user = $this->request->getUser();
        $face = $this->request->face??null;
        if(!$face)error(['error' => '人脸不存在']);
        $this->session->esfadtime = TIME;
        $this->session->save();
        return ['faceVerify' => 1];
    }
    public function Data(): array
    {
        return \PHPEMS\App\Exam\Service\ExamMockService::paperData(
            $this->basic,
            (string)$this->request->getUser()->userpassport
        );
    }

    public function Subject(): array
    {
        $subject = Subject::find($this->basic->basicsubjectid);
        return $subject->getRaw();
    }

    public function index():array
    {
        return $this->basic->getRaw();
    }
}