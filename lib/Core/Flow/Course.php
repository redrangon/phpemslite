<?php

namespace PHPEMS\Lib\Core\Flow;

use PHPEMS\App\Course\Service\Model\CourseSession;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\Lib\Core\Request\RequestInterface;


class Course
{
    public function __construct(
        private readonly RequestInterface $request
    ){}
    private function init(): CourseSession
    {
        $user = $this->request->getUser();
        $session = CourseSession::findByPassport($user->userpassport);
        if(!$session->csnid) {
            error(['error' => '会话不存在']);
        }
        $subject = CourseSubject::find($session->csncsid);
        if(!$subject->csid) {
            error(['error' => '课程不存在']);
        }
        $this->request->setStore('session', $session);
        $this->request->setStore('subject', $subject);
        return $session;
    }

    public function handle(callable $next)
    {
        // init() 内部用 error() 抛 ApiException 中断，正常返回时一定拿到了会话
        $this->init();

        return $next();
    }
}