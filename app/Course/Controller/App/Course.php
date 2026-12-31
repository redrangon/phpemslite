<?php

namespace PHPEMS\App\Course\Controller\App;

use PHPEMS\App\Course\Service\CourseService;
use PHPEMS\App\Course\Service\Model\CourseLog;
use PHPEMS\App\Course\Service\Model\CourseSession;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;


class Course extends Controller implements ControllerInterface
{

    static protected array $publicFlows = ['Auth','Course','Json'];
    protected CourseSession $session;
    protected CourseSubject $subject;

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
        $this->session = $this->request->getStore('session');
        $this->subject = $this->request->getStore('subject');

    }

    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'subject' => 'Subject',
            'finish' => 'Finish',
            'progress' => 'Progress',
            'verify' => 'FaceVerify'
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

    public function FaceVerify(): array
    {
        $user = $this->request->getUser();
        $courseId = $this->request->courseid??null;
        $course = \PHPEMS\App\Course\Service\Model\Course::find($courseId);
        if(!$course->courseid || $course->coursecsid != $this->subject->csid)error(['error' => '课程不存在']);
        $face = $this->request->face??null;
        if(!$face)error(['error' => '人脸不存在']);
        $log = CourseLog::findByUserCourse($user->userpassport, $courseId);
        $log->logfaces = $log->logfaces?json_decode($log->logfaces, true):[];
        $log->logfaces = json_encode($log->logfaces, JSON_UNESCAPED_UNICODE);
        $log->save();
        $this->session->csnfadtime = TIME;
        $this->session->save();
        return ['faceVerify' => 1];
    }

    public function Finish(): array
    {
        $user = $this->request->getUser();
        $courseId = $this->request->courseid??null;
        $course = \PHPEMS\App\Course\Service\Model\Course::find($courseId);
        if(!$course->courseid || $course->coursecsid != $this->subject->csid)error(['error' => '课程不存在']);
        $log = CourseLog::findByUserCourse($user->userpassport, $courseId);
        if(!$log->logid)error(['error' => '课程记录不存在']);
        if($this->isScriptCourse($course)) $this->assertScriptCompleted($user->userpassport, $course);
        if(!$log->logstatus)
        {
            $log->logstatus = 1;
            $log->logendtime = TIME;
            $log->logprogress = 0;
        }
        else $log->logprogress = 0;
        if(!$log->save())error(['error' => '保存失败']);
        CourseService::getCourseProgress($user->userpassport,$course->coursecsid);
        return ['msg' => '保存成功'];
    }

    public function Progress(): array
    {
        $user = $this->request->getUser();
        $courseId = $this->request->courseid??null;
        $course = \PHPEMS\App\Course\Service\Model\Course::find($courseId);
        if(!$course->courseid || $course->coursecsid != $this->subject->csid)error(['error' => '课程不存在']);
        $log = CourseLog::findByUserCourse($user->userpassport, $courseId);
        $time = $this->request->time??0;
        // 脚本课件的学习进度由脚本课程插件按步骤记录，这里不写 logprogress（否则会把步骤号当秒数）
        if($this->isScriptCourse($course))
        {
            if($this->subject->csfacetime && (TIME - $this->session->csnfadtime > $this->subject->csfacetime * 60))
            {
                return ['faceVerify' => 1];
            }
            return ['msg' => '脚本课件进度由脚本课程插件维护'];
        }
        if(!$log->logid)$log = CourseLog::fillWithInit([
            'logpassport' => $user->userpassport,
            'logcourseid' => $courseId,
            'logstatus' => 0,
            'logtime' => TIME,
            'logprogress' => $time,
            'logendtime' => 0
        ]);
        else $log->logprogress = max($time, $log->logprogress);
        $log->save();
        if($this->subject->csfacetime && (TIME - $this->session->csnfadtime > $this->subject->csfacetime * 60))
        {
            return ['faceVerify' => 1];
        }
        return ['msg' => '保存成功'];
    }

    public function Data(): array
    {
        $query = \PHPEMS\App\Course\Service\Model\Course::getQuery()
            ->select(['courseid', 'coursetitle', 'coursemodule', 'coursecsid','coursedirid'])
            ->orderBy('coursesequence', 'desc')
            ->orderBy('courseid', 'DESC');
        $courses = $query->where('coursecsid', $this->subject->csid)->get();
        $ids = [];
        foreach ($courses as $course)
        {
            $ids[] = $course['courseid'];
        }
        $user = $this->request->getUser();
        $logs = CourseLog::findByUserCourses($user->userpassport,$ids);
        $swap = [];
        foreach ($logs as $log)
        {
            $swap[$log['logcourseid']] = $log;
        }
        array_walk($courses, function (&$course) use ($swap) {
            $course['logstatus'] = $swap[$course['courseid']]['logstatus']??0;
            $course['logprogress'] = $swap[$course['courseid']]['logprogress']??0;
        });
        return $courses;
    }

    public function Subject(): array
    {
        return $this->subject->getRaw();
    }

    public function index():array
    {        $courseId = $this->request->courseid??null;
        $course = \PHPEMS\App\Course\Service\Model\Course::find($courseId);
        if(!$course->courseid || $course->coursecsid != $this->subject->csid)error(['error' => '课程不存在']);
        $user = $this->request->getUser();
        $log = CourseLog::findByUserCourse($user->userpassport, $courseId);
        if(!$log->logid)
        {
            $log = CourseLog::fillWithInit([
                'logpassport' => $user->userpassport,
                'logcourseid' => $courseId,
                'logstatus' => in_array(strtolower((string)$course->coursemodule), ['video', 'yaml'], true)?0:1,
                'logtime' => TIME,
                'logprogress' => 0,
                'logendtime' => 0
            ]);
            $log->save();
            $course->logprogress = 0;
        }
        else $course->logprogress = $log->logprogress??0;
        return $course->getRaw();
    }

    /**
     * 是否为 YAML 脚本课件（coursepath 存的是脚本课程库的 sclid）。
     */
    private function isScriptCourse(object $course): bool
    {
        return strtolower((string)($course->coursemodule ?? '')) === 'yaml';
    }

    /**
     * 脚本课件完成校验：必须把脚本的所有步骤走完才能标记课时完成。
     *
     * 进度由脚本课程插件按 (passport, context, courseid, stageid, scriptid) 记录，
     * 这里只做「能不能完成」的判定，避免学员直接点完成跳过内容。
     */
    private function assertScriptCompleted(string $passport, object $course): void
    {
        $scriptId = (int)($course->coursepath ?? 0);
        if ($scriptId <= 0) {
            error('该课时未配置有效的脚本课件', 422, 'course.script_invalid');
        }
        try {
            $data = \PHPEMS\App\ScriptCourse\Service\ScriptCourseService::playerData($scriptId);
        } catch (\Throwable $exception) {
            error('脚本课件不可用：' . $exception->getMessage(), 422, 'course.script_not_found');
        }
        $version = (int)($data['version'] ?? 0);
        $stepCount = (int)($data['ast']['stats']['stepCount'] ?? 0);
        $completed = \PHPEMS\App\ScriptCourse\Service\ScriptCourseProgressService::canComplete(
            $passport,
            \PHPEMS\App\ScriptCourse\Service\ScriptCourseAccessService::CONTEXT_COURSE,
            (int)$course->courseid,
            0,
            $scriptId,
            $version,
            $stepCount
        );
        if (!$completed) {
            error('请先完成脚本课件的全部步骤', 422, 'course.script_incomplete');
        }
    }
}