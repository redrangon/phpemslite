<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Question as MasterQuestion;
use PHPEMS\App\Exam\Service\ExamService;
use PHPEMS\App\Exam\Service\Model\Question as QuestionModel;
use PHPEMS\App\Exam\Service\Model\QuestionType;
use PHPEMS\App\Exam\Service\Model\Relation;
use PHPEMS\App\Exam\Service\Model\Subject;
use PHPEMS\App\User\Service\TeacherScopeService;
use PHPEMS\Lib\DataBase\QueryBuilder;

/**
 * 教师端试题：仅在授权考试科目（章节、知识点）范围内维护。
 */
class Question extends MasterQuestion
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return array_merge(parent::getRoutes(), ['meta' => 'Meta', 'item' => 'Item']);
    }

    /** @var array<int, int>|null */
    private ?array $pointSubjects = null;

    /** @var array<int, string>|null */
    private ?array $subjectNames = null;

    public function Data(): array
    {
        $search = $this->request->get('search');
        $search = is_array($search) ? $search : [];
        $points = $this->scopedPointIds($search);
        if ($points === []) {
            return $this->emptyQuestionPage();
        }
        $search['points'] = $points;

        $page = max(1, (int)($this->request->page ?? 1));
        $limit = max(1, min(100, (int)($this->request->limit ?? 20)));
        $query = ExamService::getQuestionQueryWithRelation()
            ->orderBy('qkid', 'DESC')
            ->where('questionparent', '0')
            ->where('questionisparent', !empty($search['haschildren']) ? '1' : '0');
        $query = $this->buildScopedSearchQuery($query, $search);
        $data = $query->paginate($page, $limit);
        $this->formatPointColumn($data['data']);

        return $data;
    }

    private function buildScopedSearchQuery(QueryBuilder $query, array $search): QueryBuilder
    {
        if (empty($search)) {
            return $query;
        }
        if (!empty($search['ids'])) {
            $query->whereIn('questionid', $search['ids']);
        }
        if (!empty($search['questionid'])) {
            $query->where('questionid', (int)$search['questionid']);
        }
        if (!empty($search['keyword'])) {
            $query->where('question', 'like', '%' . $search['keyword'] . '%');
        }
        if (!empty($search['points'])) {
            $query->whereIn('qkpointid', $search['points']);
        }
        if (!empty($search['questiontype'])) {
            $query->where('questiontype', (int)$search['questiontype']);
        }
        if (!empty($search['level'])) {
            $query->where('questionlevel', (int)$search['level']);
        }
        if (!empty($search['range']) && is_array($search['range'])) {
            if (!empty($search['range'][0])) {
                $query->where('questioncreatetime', '>=', strtotime((string)$search['range'][0]));
            }
            if (!empty($search['range'][1])) {
                $query->where('questioncreatetime', '<=', strtotime((string)$search['range'][1]));
            }
        }
        return $query;
    }

    /**
     * 把请求里的科目 / 章节 / 知识点筛选收敛到当前教师授权知识点。
     *
     * @param array<string, mixed> $search
     * @return int[]
     */
    private function scopedPointIds(array $search): array
    {
        $allowed = $this->allowedPointSubjects();
        if ($allowed === []) {
            return [];
        }
        $points = array_keys($allowed);

        $subjectId = (int)($search['subjectid'] ?? 0);
        if ($subjectId > 0) {
            TeacherScopeService::assertExamSubject($subjectId);
            $points = array_values(array_filter(
                $points,
                static fn(int $pointId): bool => ($allowed[$pointId] ?? 0) === $subjectId
            ));
        }

        $sections = $search['sections'] ?? [];
        if (!is_array($sections)) {
            $sections = $sections ? [$sections] : [];
        }
        $sections = array_values(array_filter(array_map('intval', $sections)));
        if ($sections !== []) {
            foreach ($sections as $sectionId) {
                TeacherScopeService::assertExamSection($sectionId);
            }
            $points = array_values(array_intersect($points, $this->pointIdsForSections($sections)));
        }

        $searchPoints = $search['points'] ?? [];
        if (!is_array($searchPoints)) {
            $searchPoints = $searchPoints ? [$searchPoints] : [];
        }
        $searchPoints = array_values(array_filter(array_map('intval', $searchPoints)));
        if ($searchPoints !== []) {
            foreach ($searchPoints as $pointId) {
                TeacherScopeService::assertExamPoint($pointId);
            }
            $points = array_values(array_intersect($points, $searchPoints));
        }

        return $points;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function formatPointColumn(array &$rows): void
    {
        foreach ($rows as &$item) {
            $info = $this->pointInfo((int)($item['qkpointid'] ?? 0));
            $item['point'] = $info['subject'] . ' / ' . $info['section'] . ' / ' . $info['point'];
        }
        unset($item);
    }

    private function emptyQuestionPage(): array
    {
        return ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20];
    }

    public function Import(): array
    {
        error(['error' => '教师端暂不支持批量导入，请联系管理员导入', 'code' => 403]);
    }

    public function Add(): array
    {
        $parentId = (int)($this->request->questionparent ?? 0);
        if ($parentId > 0) {
            $this->assertQuestionAccess($parentId);
        } else {
            $this->assertPoints((array)($this->request->points ?? []));
        }
        return parent::Add();
    }

    public function Modify(): array
    {
        $questionId = (int)($this->request->questionid ?? 0);
        $this->assertQuestionAccess($questionId);
        $parentId = (int)($this->request->questionparent ?? 0);
        if ($parentId > 0) {
            $this->assertQuestionAccess($parentId);
        }
        return parent::Modify();
    }

    public function Delete(): array
    {
        $ids = array_values(array_filter(array_map('intval', (array)($this->request->ids ?? []))));
        if ($ids === []) {
            $search = $this->request->get('search');
            $search = is_array($search) ? $search : [];
            $points = $this->scopedPointIds($search);
            if ($points === []) {
                error(['error' => '请选择要删除的试题', 'code' => 422]);
            }
            $search['points'] = $points;
            $query = ExamService::getQuestionQueryWithRelation()->select(['qkid']);
            $query = $this->buildScopedSearchQuery($query, $search);
            foreach ($query->get() as $row) {
                $ids[] = (int)$row['qkid'];
            }
        }
        if ($ids === []) {
            error(['error' => '请选择要删除的试题', 'code' => 422]);
        }

        $relations = Relation::getQuery()
            ->select(['qkid', 'qkquestionid'])
            ->whereIn('qkid', $ids)
            ->get();
        if ($relations === []) {
            error(['error' => '试题关系不存在', 'code' => 404]);
        }
        foreach ($relations as $relation) {
            $this->assertQuestionAccess((int)$relation['qkquestionid']);
        }
        Relation::getQuery()->whereIn('qkid', $ids)->delete();
        return ['msg' => '删除成功'];
    }

    public function DeleteChildren(): array
    {
        foreach ((array)($this->request->ids ?? []) as $id) {
            $this->assertQuestionAccess((int)$id);
        }
        return parent::DeleteChildren();
    }

    public function SetRelation(): array
    {
        $this->assertQuestionAccess((int)($this->request->questionid ?? 0));
        $this->assertPoints((array)($this->request->points ?? []));
        return parent::SetRelation();
    }

    public function Point(): array
    {
        $ids = array_values(array_filter(array_map('intval', (array)($this->request->ids ?? []))));
        $relations = Relation::getQuery()
            ->select(['qkid', 'qkquestionid'])
            ->whereIn('qkid', $ids)
            ->get();
        foreach ($relations as $relation) {
            $this->assertQuestionAccess((int)$relation['qkquestionid']);
        }
        $this->assertPoints((array)($this->request->points ?? []));
        return parent::Point();
    }

    public function Item(): array
    {
        $questionId = (int)($this->request->questionid ?? 0);
        $this->assertQuestionAccess($questionId);
        $question = QuestionModel::find($questionId);
        $item = $question->getRaw();
        $points = Relation::getQuery()
            ->select(['qkpointid'])
            ->where('qkquestionid', $questionId)
            ->get();
        $item['points'] = array_map(static fn(array $row): int => (int)$row['qkpointid'], $points);
        return $item;
    }

    public function Meta(): array
    {
        $subjectIds = TeacherScopeService::examSubjectIds();
        $subjects = $subjectIds === [] ? [] : Subject::getQuery()
            ->select(['subjectid', 'subject'])
            ->whereIn('subjectid', $subjectIds)
            ->orderBy('subjectid', 'DESC')
            ->get();

        $points = [];
        foreach ($this->allowedPointSubjects() as $pointId => $subjectId) {
            $info = $this->pointInfo($pointId);
            $points[] = [
                'pointid' => $pointId,
                'point' => $info['point'],
                'section' => $info['section'],
                'subjectid' => $subjectId,
            ];
        }

        $types = QuestionType::getQuery()
            ->select(['questid', 'questype'])
            ->orderBy('questid', 'ASC')
            ->get();

        return [
            'subjects' => $subjects,
            'points' => $points,
            'types' => array_map(static fn(array $row): array => [
                'value' => (int)$row['questid'],
                'label' => (string)$row['questype'],
            ], $types),
        ];
    }

    /**
     * @return array<int, int>
     */
    private function allowedPointSubjects(): array
    {
        if ($this->pointSubjects === null) {
            $this->pointSubjects = TeacherScopeService::examPointSubjectMap();
        }
        return $this->pointSubjects;
    }

    /**
     * @param int[] $sectionIds
     * @return int[]
     */
    private function pointIdsForSections(array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }
        $rows = ExamService::getPointQueryWithSection()
            ->select(['pointid'])
            ->whereIn('sectionid', $sectionIds)
            ->get();
        return array_map(static fn(array $row): int => (int)$row['pointid'], $rows);
    }

    /**
     * @return array{subject: string, section: string, point: string}
     */
    private function pointInfo(int $pointId): array
    {
        $row = ExamService::getPointQueryWithSection()
            ->select(['point', 'section', 'sectionsubjectid'])
            ->where('pointid', $pointId)
            ->first();
        $subjectId = (int)($row['sectionsubjectid'] ?? 0);
        return [
            'subject' => $this->subjectName($subjectId),
            'section' => trim((string)($row['section'] ?? '')),
            'point' => trim((string)($row['point'] ?? '')),
        ];
    }

    private function subjectName(int $subjectId): string
    {
        if ($this->subjectNames === null) {
            $this->subjectNames = [];
            foreach (Subject::getQuery()->select(['subjectid', 'subject'])->get() as $subject) {
                $this->subjectNames[(int)$subject['subjectid']] = (string)$subject['subject'];
            }
        }
        return $this->subjectNames[$subjectId] ?? '';
    }

    /**
     * @param array<int, mixed> $points
     */
    private function assertPoints(array $points): void
    {
        if ($points === []) {
            error(['error' => '请选择题库知识点', 'code' => 422]);
        }
        $allowed = $this->allowedPointSubjects();
        foreach ($points as $pointId) {
            if (!isset($allowed[(int)$pointId])) {
                error(['error' => '知识点不在授权考试科目内', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
            }
        }
    }

    private function assertQuestionAccess(int $questionId): void
    {
        if ($questionId <= 0) {
            error(['error' => '试题不存在', 'code' => 404]);
        }
        $raw = QuestionModel::find($questionId)->getRaw();
        if (empty($raw['questionid'])) {
            error(['error' => '试题不存在', 'code' => 404]);
        }
        $allowed = $this->allowedPointSubjects();
        $checked = false;
        $relations = Relation::getQuery()
            ->select(['qkpointid'])
            ->where('qkquestionid', $questionId)
            ->get();
        foreach ($relations as $relation) {
            if (!isset($allowed[(int)$relation['qkpointid']])) {
                error(['error' => '无权访问该试题', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
            }
            $checked = true;
        }
        $parentId = (int)($raw['questionparent'] ?? 0);
        if ($parentId > 0) {
            $parentRelations = Relation::getQuery()
                ->select(['qkpointid'])
                ->where('qkquestionid', $parentId)
                ->get();
            foreach ($parentRelations as $relation) {
                if (!isset($allowed[(int)$relation['qkpointid']])) {
                    error(['error' => '无权访问该试题', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
                }
                $checked = true;
            }
        }
        if (!$checked) {
            error(['error' => '试题未关联授权知识点', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
        }
    }
}