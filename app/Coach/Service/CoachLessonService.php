<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachLessonProgress;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Coach\Service\Model\CoachStageLesson;
use PHPEMS\App\Coach\Service\Model\CoachStageProgress;
use PHPEMS\App\Course\Service\Model\Course;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseProgressService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseService;
use PHPEMS\Lib\Utils\RichTextSanitizer;

/**
 * 阶段学习课件服务。
 *
 * 播放列表、课件内容、播放位置和完成状态全部以辅导数据为准，
 * 不读取也不写入课程模块的 CourseLog。
 */
final class CoachLessonService
{
    /**
     * 校验并返回阶段学习上下文。
     *
     * @return array{project:CoachProject,stage:CoachStage,enrollment:CoachEnrollment,progress:CoachStageProgress}
     */
    public static function context(string $passport, int $stageId): array
    {
        $stage = CoachProjectService::findStage($stageId);
        if (!$stage->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }
        $project = CoachProjectService::findProject((int)$stage->csprojectid);
        if (!$project->cpid) {
            throw new \InvalidArgumentException('学习项目不存在');
        }
        $enrollment = CoachProgressService::findEnrollment($passport, (int)$project->cpid);
        if (!$enrollment->ceid) {
            throw new \InvalidArgumentException('请先报名该项目');
        }
        // 报名与阶段进度可能因历史数据不同步（有报名行、没进度行），先补齐再判状态
        CoachProgressService::ensureStageProgress((int)$enrollment->ceid, (int)$project->cpid);
        $progress = CoachProgressService::findStageProgress((int)$enrollment->ceid, $stageId);
        if (!$progress->cspid) {
            throw new \InvalidArgumentException('阶段进度不存在');
        }
        if ((string)$progress->cspstatus === CoachProgressService::STATUS_LOCKED) {
            throw new \InvalidArgumentException('当前阶段尚未解锁');
        }
        return [
            'project' => $project,
            'stage' => $stage,
            'enrollment' => $enrollment,
            'progress' => $progress,
        ];
    }

    /**
     * 本阶段课件列表，只读取阶段课时编排和辅导进度。
     *
     * @return array<int,array<string,mixed>>
     */
    public static function playlist(int $enrollId, int $stageId): array
    {
        $progressMap = [];
        $rows = CoachLessonProgress::getQuery()
            ->where('clspenrollid', $enrollId)
            ->where('clspstageid', $stageId)
            ->get();
        foreach ($rows as $row) {
            $progressMap[(int)$row['clspcourseid']] = $row;
        }

        $items = [];
        foreach (CoachProjectService::stageLessons($stageId, true) as $lesson) {
            $courseId = (int)$lesson['cslcourseid'];
            $progress = $progressMap[$courseId] ?? [];
            $completed = (int)($progress['clspstatus'] ?? 0) === 1;
            $seconds = $completed ? 0 : (int)($progress['clspprogress'] ?? 0);
            $items[] = [
                'courseid' => $courseId,
                'coursetitle' => (string)$lesson['coursetitle'],
                'coursemodule' => (string)$lesson['coursemodule'],
                'required' => (int)$lesson['cslrequired'] === 1,
                'sequence' => (int)$lesson['cslsequence'],
                'duration' => (int)$lesson['csltime'],
                'subject' => (string)$lesson['subject'],
                'completed' => $completed,
                'progress' => $seconds,
            ];
        }
        return $items;
    }

    /**
     * 读取指定阶段课件，内容安全处理与课程模块保持一致。
     *
     * @return array<string,mixed>
     */
    public static function item(int $enrollId, int $stageId, int $courseId): array
    {
        $lesson = self::lessonInfo($stageId, $courseId);
        $course = Course::find($courseId);
        if (!$course->courseid) {
            throw new \InvalidArgumentException('课件不存在');
        }

        $raw = $course->getRaw();
        $module = strtolower((string)($raw['coursemodule'] ?? ''));
        $description = (string)($raw['coursedescribe'] ?? '');
        $raw['coursetype'] = $module;
        $raw['coursepath'] = RichTextSanitizer::url($raw['coursepath'] ?? '');
        $raw['coursedescribe'] = RichTextSanitizer::rich($description);
        $raw['coursedescribeHtml'] = $module === 'md'
            ? RichTextSanitizer::markdown($description)
            : $raw['coursedescribe'];
        if (array_key_exists('coursetext', $raw)) {
            $raw['coursetext'] = RichTextSanitizer::rich($raw['coursetext'] ?? '');
        }

        $progress = self::findProgress($enrollId, $stageId, $courseId);
        $completed = (int)$progress->clspstatus === 1;
        $raw['completed'] = $completed;
        // 已完成视频重新打开时从头复习，不跳到末尾
        $raw['logprogress'] = $completed ? 0 : (int)$progress->clspprogress;
        $raw['required'] = (int)$lesson['cslrequired'] === 1;
        $raw['sequence'] = (int)$lesson['cslsequence'];
        return $raw;
    }

    /**
     * 保存视频播放位置。只更新辅导课时进度，不触碰 CourseLog。
     */
    public static function saveProgress(
        int $enrollId,
        int $stageId,
        int $courseId,
        int $seconds,
        ?int $now = null
    ): CoachLessonProgress {
        $now ??= TIME;
        $lesson = self::lessonInfo($stageId, $courseId);
        $course = Course::find($courseId);
        if (strtolower((string)$course->coursemodule) !== 'video') {
            throw new \InvalidArgumentException('只有视频课件需要保存秒级播放进度');
        }
        $progress = CoachProgressService::findStageProgress($enrollId, $stageId);
        if (!$progress->cspid) {
            throw new \InvalidArgumentException('阶段进度不存在');
        }
        if ((string)$progress->cspstatus === CoachProgressService::STATUS_LOCKED) {
            throw new \InvalidArgumentException('当前阶段尚未解锁');
        }

        $row = self::findProgress($enrollId, $stageId, $courseId);
        if (!$row->clspid) {
            $row = CoachLessonProgress::fillWithInit([
                'clspenrollid' => $enrollId,
                'clspstageid' => $stageId,
                'clspcourseid' => (int)$lesson['cslcourseid'],
                'clspstatus' => 0,
                'clspprogress' => 0,
                'clspfinishtime' => 0,
                'clspcourselogid' => 0,
                'clspcreatetime' => $now,
                'clspupdatetime' => $now,
            ]);
            if ($row->toValidate() !== true || !$row->save()) {
                throw new \RuntimeException('课时进度初始化失败');
            }
        }

        if ((int)$row->clspstatus === 1) {
            return $row;
        }
        if ((string)$progress->cspstatus === CoachProgressService::STATUS_OVERDUE
            && !CoachProgressService::stageAllowsOverdue($stageId)) {
            throw new \InvalidArgumentException('阶段已逾期，无法继续记录学习进度');
        }

        $row->clspprogress = max(0, $seconds);
        $row->clspupdatetime = $now;
        if (!$row->save()) {
            throw new \RuntimeException('播放进度保存失败');
        }
        return $row;
    }

    /**
     * 视频播放结束确认完成。视频不能走手动完成接口。
     */
    public static function finishVideo(int $enrollId, int $stageId, int $courseId, ?int $now = null): CoachStageProgress
    {
        $lesson = self::lessonInfo($stageId, $courseId);
        if (strtolower((string)$lesson['cslmodule']) !== 'video') {
            throw new \InvalidArgumentException('只有视频课件可以通过播放结束完成');
        }
        return CoachProgressService::completeLesson($enrollId, $stageId, $courseId, $now);
    }

    /**
     * 非视频课件手动完成。
     */
    public static function completeMaterial(int $enrollId, int $stageId, int $courseId, ?int $now = null): CoachStageProgress
    {
        self::lessonInfo($stageId, $courseId);
        $course = Course::find($courseId);
        if (strtolower((string)$course->coursemodule) === 'video') {
            throw new \InvalidArgumentException('视频课件不能手动标记完成，请播放结束后自动完成');
        }
        self::assertScriptCompleted($enrollId, $stageId, $courseId);
        return CoachProgressService::completeLesson($enrollId, $stageId, $courseId, $now);
    }

    /**
     * YAML 课时必须已到达末步或写入完成信号。
     */
    private static function assertScriptCompleted(int $enrollId, int $stageId, int $courseId): void
    {
        $course = Course::find($courseId);
        if (strtolower((string)$course->coursemodule) !== 'yaml') {
            return;
        }
        $progress = self::findProgress($enrollId, $stageId, $courseId);
        if ((int)$progress->clspstatus === 1) {
            return;
        }
        $scriptId = (int)($course->getRaw()['coursepath'] ?? 0);
        if ($scriptId <= 0) {
            throw new \InvalidArgumentException('课程未配置有效的脚本课件标识');
        }
        try {
            $data = ScriptCourseService::playerData($scriptId);
        } catch (\Throwable $exception) {
            throw new \InvalidArgumentException($exception->getMessage());
        }
        $enrollment = CoachProgressService::findEnrollmentById($enrollId);
        if (!$enrollment->ceid) {
            throw new \InvalidArgumentException('报名不存在');
        }
        $version = (int)($data['version'] ?? 0);
        $stepCount = (int)($data['ast']['stats']['stepCount'] ?? 0);
        if (!ScriptCourseProgressService::canComplete(
            (string)$enrollment->cepassport,
            'coach',
            $courseId,
            $stageId,
            $scriptId,
            $version,
            $stepCount
        )) {
            throw new \InvalidArgumentException('请先完成脚本课件的全部步骤');
        }
    }

    /**
     * @return array<string,mixed>
     */
    private static function lessonInfo(int $stageId, int $courseId): array
    {
        if ($stageId <= 0 || $courseId <= 0) {
            throw new \InvalidArgumentException('阶段或课件参数无效');
        }
        $lesson = CoachStageLesson::getQuery()
            ->where('cslstageid', $stageId)
            ->where('cslcourseid', $courseId)
            ->where('cslstatus', 1)
            ->first();
        if (!$lesson) {
            throw new \InvalidArgumentException('课件不在当前阶段');
        }
        return $lesson;
    }

    private static function findProgress(int $enrollId, int $stageId, int $courseId): CoachLessonProgress
    {
        $row = CoachLessonProgress::getQuery()
            ->where('clspenrollid', $enrollId)
            ->where('clspstageid', $stageId)
            ->where('clspcourseid', $courseId)
            ->first();
        return new CoachLessonProgress($row ?? []);
    }
}