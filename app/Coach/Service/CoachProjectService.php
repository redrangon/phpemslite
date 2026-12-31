<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\App\Coach\Service\Model\CoachEnrollment;
use PHPEMS\App\Coach\Service\Model\CoachExamAttempt;
use PHPEMS\App\Coach\Service\Model\CoachExamHistory;
use PHPEMS\App\Coach\Service\Model\CoachLessonProgress;
use PHPEMS\App\Coach\Service\Model\CoachProject;
use PHPEMS\App\Coach\Service\Model\CoachProjectTeacher;
use PHPEMS\App\Coach\Service\Model\CoachStage;
use PHPEMS\App\Coach\Service\Model\CoachStageExam;
use PHPEMS\App\Coach\Service\Model\CoachStageLesson;
use PHPEMS\App\Coach\Service\Model\CoachStageProgress;
use PHPEMS\App\Course\Service\Model\Course;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\Exam\Service\Model\ExamPaper;
use PHPEMS\App\Exam\Service\Model\Point;
use PHPEMS\App\Exam\Service\Model\Section;

/**
 * 辅导项目/阶段的读写与发布范围计算。
 */
final class CoachProjectService
{
    public static function findProject(int $projectId): CoachProject
    {
        return CoachProject::find($projectId);
    }

    public static function findStage(int $stageId): CoachStage
    {
        return CoachStage::find($stageId);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function stageList(int $projectId, bool $activeOnly = false): array
    {
        $query = CoachStage::getQuery()
            ->where('csprojectid', $projectId)
            ->orderBy('cssequence', 'ASC')
            ->orderBy('csid', 'ASC');
        if ($activeOnly) {
            $query->where('csstatus', 1);
        }
        return $query->get();
    }

    /**
     * 阶段课时编排，默认只取启用中的课时，并回填课程标题与模块。
     *
     * @return array<int,array<string,mixed>>
     */
    public static function stageLessons(int $stageId, bool $activeOnly = true): array
    {
        $query = CoachStageLesson::getQuery()
            ->where('cslstageid', $stageId)
            ->orderBy('cslsequence', 'ASC')
            ->orderBy('cslid', 'ASC');
        if ($activeOnly) {
            $query->where('cslstatus', 1);
        }
        $rows = $query->get();
        foreach ($rows as &$row) {
            $course = Course::find((int)($row['cslcourseid'] ?? 0));
            $row['coursetitle'] = (string)($course->coursetitle ?: ($row['csltitle'] ?? ''));
            $row['coursemodule'] = (string)($course->coursemodule ?: ($row['cslmodule'] ?? ''));
            $row['coursecsid'] = (int)($course->coursecsid ?: ($row['cslsourcesubjectid'] ?? 0));
            $subject = CourseSubject::find((int)$row['coursecsid']);
            $row['subject'] = (string)($subject->cstitle ?? '');
        }
        unset($row);
        return $rows;
    }

    public static function stageExam(int $stageId): CoachStageExam
    {
        $row = CoachStageExam::getQuery()->where('csestageid', $stageId)->first();
        return new CoachStageExam($row ?? []);
    }

    /**
     * 阶段考试的知识点范围，由后台按考试科目人工指定。
     *
     * @return array<int,int>
     */
    public static function stagePointSet(int $stageId): array
    {
        $exam = self::stageExam($stageId);
        $raw = $exam->csepointset;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return array_values(array_unique(array_map('intval', $decoded)));
            }
        }
        return [];
    }

    /**
     * 校验知识点范围全部属于指定考试科目。
     *
     * @param array<int,int> $pointSet
     */
    public static function pointSetBelongsToSubject(int $subjectId, array $pointSet): bool
    {
        if ($subjectId <= 0 || $pointSet === []) {
            return false;
        }
        $points = Point::getQuery()
            ->select(['pointid', 'pointsectionid'])
            ->whereIn('pointid', $pointSet)
            ->get();
        if (count($points) !== count($pointSet)) {
            return false;
        }
        $sectionIds = array_values(array_unique(array_map(
            static fn(array $row): int => (int)$row['pointsectionid'],
            $points
        )));
        if ($sectionIds === []) {
            return false;
        }
        $matched = Section::getQuery()
            ->whereIn('sectionid', $sectionIds)
            ->where('sectionsubjectid', $subjectId)
            ->count();
        return (int)$matched === count($sectionIds);
    }

    public static function saveProject(int $projectId, array $data): CoachProject
    {
        $project = $projectId > 0 ? self::findProject($projectId) : CoachProject::fillWithInit([]);
        if ($projectId > 0 && !$project->cpid) {
            throw new \InvalidArgumentException('项目不存在');
        }
        $project->cpname = trim((string)($data['name'] ?? $project->cpname));
        $project->cpsubjectid = (int)($data['subjectid'] ?? $project->cpsubjectid);
        $project->cpcover = (string)($data['cover'] ?? $project->cpcover);
        $project->cpintro = (string)($data['intro'] ?? $project->cpintro);
        $project->cpgoal = (string)($data['goal'] ?? $project->cpgoal);
        $project->cpaudience = (string)($data['audience'] ?? $project->cpaudience);
        $project->cpdays = max(0, (int)($data['days'] ?? $project->cpdays));
        $project->cpstatus = (int)($data['status'] ?? $project->cpstatus);
        $project->cpupdatetime = TIME;
        if (!$project->cpid) {
            $project->cpversion = 1;
            $project->cpcreatetime = TIME;
        }
        if ($project->cpname === '') {
            throw new \InvalidArgumentException('项目名称不能为空');
        }
        if ($project->toValidate() !== true || !$project->save()) {
            throw new \RuntimeException('项目保存失败');
        }
        return $project;
    }

    /**
     * 删除项目。已有报名、学习进度或考试记录时拒绝，避免误删学员数据。
     */
    public static function deleteProject(int $projectId): void
    {
        $project = self::findProject($projectId);
        if (!$project->cpid) {
            throw new \InvalidArgumentException('项目不存在');
        }
        if (CoachEnrollment::getQuery()->where('ceprojectid', $projectId)->count() > 0) {
            throw new \RuntimeException('该项目已有报名学员，不能删除；可先将项目停用');
        }

        $stageIds = array_values(array_map(
            static fn(array $stage): int => (int)$stage['csid'],
            self::stageList($projectId)
        ));
        if ($stageIds !== []) {
            if (CoachStageProgress::getQuery()->whereIn('cspstageid', $stageIds)->count() > 0
                || CoachLessonProgress::getQuery()->whereIn('clspstageid', $stageIds)->count() > 0
                || CoachExamAttempt::getQuery()->whereIn('ceastageid', $stageIds)->count() > 0
                || CoachExamHistory::getQuery()->whereIn('cehstageid', $stageIds)->count() > 0) {
                throw new \RuntimeException('该项目已有学习进度或考试记录，不能删除；可先将项目停用');
            }
        }

        CoachProject::getDB()->transaction(function () use ($projectId, $stageIds) {
            if ($stageIds !== []) {
                CoachStageExam::getQuery()->whereIn('csestageid', $stageIds)->delete();
                CoachStageLesson::getQuery()->whereIn('cslstageid', $stageIds)->delete();
                CoachStage::getQuery()->whereIn('csid', $stageIds)->delete();
            }
            CoachProjectTeacher::getQuery()->where('cptprojectid', $projectId)->delete();
            CoachProject::getQuery()->where('cpid', $projectId)->delete();
        });
    }

    public static function saveStage(int $stageId, int $projectId, array $data): CoachStage
    {
        $stage = $stageId > 0 ? self::findStage($stageId) : CoachStage::fillWithInit([]);
        if ($stageId > 0 && !$stage->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }
        if (!self::findProject($projectId)->cpid) {
            throw new \InvalidArgumentException('项目不存在');
        }
        $stage->csprojectid = $projectId;
        $stage->csname = trim((string)($data['name'] ?? $stage->csname));
        $stage->csgoal = (string)($data['goal'] ?? $stage->csgoal);
        $stage->cssequence = (int)($data['sequence'] ?? $stage->cssequence);
        $stage->csdays = max(1, (int)($data['days'] ?? $stage->csdays));
        $stage->csallowoverdue = (int)($data['allowoverdue'] ?? $stage->csallowoverdue) === 0 ? 0 : 1;
        $stage->csstatus = (int)($data['status'] ?? $stage->csstatus);
        $stage->csupdatetime = TIME;
        if (!$stage->csid) {
            $stage->cscreatetime = TIME;
        }
        if ($stage->csname === '') {
            throw new \InvalidArgumentException('阶段名称不能为空');
        }
        if ($stage->toValidate() !== true || !$stage->save()) {
            throw new \RuntimeException('阶段保存失败');
        }
        return $stage;
    }

    /**
     * 删除阶段。只检查辅导阶段进度/课时进度/考试记录，原课程进度不受影响。
     */
    public static function deleteStage(int $stageId, int $projectId = 0): void
    {
        $stage = self::findStage($stageId);
        if (!$stage->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }
        if ($projectId > 0 && (int)$stage->csprojectid !== $projectId) {
            throw new \InvalidArgumentException('阶段不属于当前项目');
        }
        if (CoachStageProgress::getQuery()->where('cspstageid', $stageId)->count() > 0
            || CoachLessonProgress::getQuery()->where('clspstageid', $stageId)->count() > 0
            || CoachExamAttempt::getQuery()->where('ceastageid', $stageId)->count() > 0) {
            throw new \RuntimeException('该阶段已有辅导学习进度或考试记录，不能删除');
        }
        CoachStage::getDB()->transaction(function () use ($stageId) {
            CoachStageExam::getQuery()->where('csestageid', $stageId)->delete();
            CoachStageLesson::getQuery()->where('cslstageid', $stageId)->delete();
            CoachStage::getQuery()->where('csid', $stageId)->delete();
        });
    }

    /**
     * 保存阶段课时编排，按课程 ID 去重。
     *
     * @param array<int,array<string,mixed>> $lessons
     */
    public static function saveStageLessons(int $stageId, array $lessons): void
    {
        if (!self::findStage($stageId)->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }
        $seen = [];
        $clean = [];
        foreach ($lessons as $index => $lesson) {
            $courseId = (int)($lesson['courseid'] ?? 0);
            if ($courseId <= 0 || isset($seen[$courseId])) {
                continue;
            }
            $course = Course::find($courseId);
            if (!$course->courseid) {
                throw new \InvalidArgumentException('课时不存在：' . $courseId);
            }
            $seen[$courseId] = true;
            $clean[] = [
                'courseid' => $courseId,
                'sourcesubjectid' => (int)$course->coursecsid,
                'sequence' => (int)($lesson['sequence'] ?? ($index + 1) * 10),
                'required' => (int)($lesson['required'] ?? 1) === 0 ? 0 : 1,
                'title' => (string)$course->coursetitle,
                'module' => (string)$course->coursemodule,
                'time' => max(0, (int)($lesson['time'] ?? 0)),
            ];
        }
        if ($clean === []) {
            throw new \InvalidArgumentException('阶段至少需要一节课时');
        }

        CoachStageLesson::getDB()->transaction(function () use ($stageId, $clean) {
            CoachStageLesson::getQuery()->where('cslstageid', $stageId)->delete();
            foreach ($clean as $item) {
                $row = CoachStageLesson::fillWithInit([
                    'cslstageid' => $stageId,
                    'cslcourseid' => $item['courseid'],
                    'cslsourcesubjectid' => $item['sourcesubjectid'],
                    'cslsequence' => $item['sequence'],
                    'cslrequired' => $item['required'],
                    'csltitle' => $item['title'],
                    'cslmodule' => $item['module'],
                    'csltime' => $item['time'],
                    'cslstatus' => 1,
                    'cslcreatetime' => TIME,
                    'cslupdatetime' => TIME,
                ]);
                if ($row->toValidate() !== true || !$row->save()) {
                    throw new \RuntimeException('课时编排保存失败');
                }
            }
        });
    }

    /**
     * 保存阶段考试配置：科目、知识点范围、试卷。
     */
    public static function saveStageExam(int $stageId, array $data): CoachStageExam
    {
        if (!self::findStage($stageId)->csid) {
            throw new \InvalidArgumentException('阶段不存在');
        }
        $exam = self::stageExam($stageId);
        if (!$exam->cseid) {
            $exam = CoachStageExam::fillWithInit(['csestageid' => $stageId]);
        }
        $subjectId = (int)($data['subjectid'] ?? $exam->csesubjectid);
        $paperId = (int)($data['paperid'] ?? $exam->csepaperid);
        if ($subjectId <= 0) {
            throw new \InvalidArgumentException('请选择考试科目');
        }
        if ($paperId <= 0) {
            throw new \InvalidArgumentException('请选择试卷');
        }
        $paper = ExamPaper::getQuery()
            ->select(['examid', 'examsubject'])
            ->where('examid', $paperId)
            ->first();
        if (!$paper || !$paper['examid']) {
            throw new \InvalidArgumentException('试卷不存在');
        }
        if ($subjectId !== (int)$paper['examsubject']) {
            throw new \InvalidArgumentException('试卷不属于所选考试科目');
        }

        $pointset = $data['pointset'] ?? null;
        $pointset = is_array($pointset) ? $pointset : [];
        $pointset = array_values(array_unique(array_filter(array_map('intval', $pointset))));
        if ($pointset === []) {
            throw new \InvalidArgumentException('请选择知识点范围');
        }
        if (!self::pointSetBelongsToSubject($subjectId, $pointset)) {
            throw new \InvalidArgumentException('知识点范围不属于所选考试科目');
        }

        $exam->csestageid = $stageId;
        $exam->csesubjectid = $subjectId;
        $exam->csepaperid = $paperId;
        $exam->csepointset = json_encode($pointset, JSON_UNESCAPED_UNICODE);
        $exam->csepointversion = max(1, (int)($data['pointversion'] ?? $exam->csepointversion));
        $exam->cserequiredpass = max(1, (int)($data['requiredpass'] ?? $exam->cserequiredpass));
        $exam->csemaxattempts = max(0, (int)($data['maxattempts'] ?? $exam->csemaxattempts));
        $exam->csecooldown = max(0, (int)($data['cooldown'] ?? $exam->csecooldown));
        $exam->csestatus = (int)($data['status'] ?? $exam->csestatus) === 0 ? 0 : 1;
        $exam->cseupdatetime = TIME;
        if (!$exam->cseid) {
            $exam->csecreatetime = TIME;
        }
        if ($exam->toValidate() !== true || !$exam->save()) {
            throw new \RuntimeException('阶段考试配置保存失败');
        }
        return $exam;
    }

    /**
     * 发布前校验。
     *
     * @return array<int,string>
     */
    public static function validateStage(int $stageId): array
    {
        $errors = [];
        $lessons = self::stageLessons($stageId);
        if ($lessons === []) {
            $errors[] = '阶段至少需要一节课时';
        }
        $required = array_filter($lessons, static fn(array $row): bool => (int)($row['cslrequired'] ?? 0) === 1);
        if ($required === []) {
            $errors[] = '阶段至少需要一节必修课时';
        }
        $exam = self::stageExam($stageId);
        if (!$exam->cseid) {
            $errors[] = '阶段考试未配置';
            return $errors;
        }
        if ((int)$exam->csesubjectid <= 0) {
            $errors[] = '阶段考试未选择考试科目';
        }
        if ((int)$exam->csepaperid <= 0) {
            $errors[] = '阶段考试未选择试卷';
        } else {
            $paper = ExamPaper::getQuery()
                ->select(['examid', 'examsubject'])
                ->where('examid', (int)$exam->csepaperid)
                ->first();
            if (!$paper || !$paper['examid']) {
                $errors[] = '阶段考试试卷不存在';
            } elseif ((int)$paper['examsubject'] !== (int)$exam->csesubjectid) {
                $errors[] = '阶段考试试卷与考试科目不匹配';
            }
        }
        $pointset = json_decode((string)$exam->csepointset, true);
        if (!is_array($pointset) || $pointset === []) {
            $errors[] = '阶段考试未选择知识点范围';
        } elseif (!self::pointSetBelongsToSubject((int)$exam->csesubjectid, array_map('intval', $pointset))) {
            $errors[] = '阶段考试知识点范围不属于考试科目';
        }
        return $errors;
    }
}