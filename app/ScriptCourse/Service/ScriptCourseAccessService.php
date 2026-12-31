<?php

namespace PHPEMS\App\ScriptCourse\Service;

use PHPEMS\App\Course\Service\Model\Course;
use PHPEMS\App\Course\Service\Model\CourseLog;
use PHPEMS\App\Course\Service\Model\CourseMember;
use PHPEMS\App\Course\Service\Model\CourseSession;

/**
 * 脚本课件前台访问上下文。
 *
 * 以 CourseSession + 有效课程成员校验后放行。
 * 原版还有一条 coach（辅导模块）分支，本项目没有 Coach 模块，已移除；
 * 保留 $context 参数是为了让课程那套调用签名和前端协议不用跟着改。
 */
final class ScriptCourseAccessService
{
    public const CONTEXT_COURSE = 'course';

    /**
     * @return array{
     *   course:Course,
     *   scriptId:int,
     *   context:string,
     *   stageId:int,
     *   subjectId:int,
     *   moduleCompleted:bool,
     *   canTrack:bool
     * }
     */
    public static function resolve(
        string $passport,
        int $courseId,
        string $context,
        int $stageId = 0
    ): array {
        if ($passport === '' || $courseId <= 0) {
            throw new ScriptCourseException('缺少学习身份或课程参数', [], 403);
        }
        $context = strtolower(trim($context));
        if ($context !== self::CONTEXT_COURSE) {
            throw new ScriptCourseException('学习上下文无效', [], 400);
        }

        $course = Course::find($courseId);
        if (!$course->courseid) {
            throw new ScriptCourseException('课程不存在', [], 404);
        }
        if (strtolower((string)$course->coursemodule) !== 'yaml') {
            throw new ScriptCourseException('该课程不是 YAML 脚本课件', [], 400);
        }
        $scriptId = (int)($course->getRaw()['coursepath'] ?? 0);
        if ($scriptId <= 0) {
            throw new ScriptCourseException('课程未配置有效的脚本课件标识', [], 400);
        }

        $session = CourseSession::findByPassport($passport);
        if (!$session->csnid) {
            throw new ScriptCourseException('请从课程学习页进入', [], 403);
        }
        $subjectId = (int)$session->csncsid;
        if ($course->coursecsid !== $subjectId) {
            throw new ScriptCourseException('该课时不属于当前课程', [], 403);
        }
        $member = CourseMember::findByPassportAndSubjectIdWithTime($passport, $subjectId);
        if (!$member->cmid) {
            throw new ScriptCourseException('课程未开通或已到期', [], 403);
        }
        $log = CourseLog::findByUserCourse($passport, $courseId);

        return [
            'course' => $course,
            'scriptId' => $scriptId,
            'context' => $context,
            'stageId' => 0,
            'subjectId' => $subjectId,
            'moduleCompleted' => (int)$log->logstatus === 1,
            'canTrack' => true,
        ];
    }

    /**
     * @param array<string,mixed> $context
     */
    public static function assertCanTrack(array $context): void
    {
        if (($context['canTrack'] ?? false) !== true) {
            throw new ScriptCourseException('当前阶段已逾期，无法继续记录学习进度', [], 403);
        }
    }

    public static function scopeKey(array $context): string
    {
        return implode(':', [
            (string)($context['context'] ?? ''),
            (int)($context['stageId'] ?? 0),
            (int)($context['course']->courseid ?? 0),
            (int)($context['scriptId'] ?? 0),
        ]);
    }
}