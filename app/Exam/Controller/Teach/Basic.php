<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Basic as MasterBasic;
use PHPEMS\App\Exam\Service\Model\Basic as BasicModel;
use PHPEMS\App\Exam\Service\Model\ExamCategory;
use PHPEMS\App\Exam\Service\Model\ExamPaperSession;
use PHPEMS\App\Exam\Service\Model\Section;
use PHPEMS\App\User\Service\TeacherScopeService;

/**
 * 教师端考场：
 * - 只读考场列表/明细，可改“考场设置”（考试范围 + 考场配置）
 * - 不能新增、修改基础信息、删除考场
 */
class Basic extends MasterBasic
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'session' => 'Session',
            'force' => 'ForceSave',
            'decide' => 'Decide',
            'ai' => 'AI',
            'config' => 'Config',
        ];
    }

    private function assertBasic(int $basicId): void
    {
        $row = BasicModel::find($basicId);
        if ((int)$row->basicid <= 0) error(['error' => '考场不存在', 'code' => 404]);
        TeacherScopeService::assertExamSubject((int)$row->basicsubjectid);
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::examSubjectIds();
        $query = BasicModel::getQuery()->select(['basicid','basic','basicfacetime','basicnumber','basiccatid','basicsubjectid','basicthumb','basicdescribe','basictext'])->orderBy('basicid', 'DESC');
        $search = $this->request->search ?? null;
        if($search) {
            if($search['basicid'] ?? false) $query->where('basicid', $search['basicid']);
            if($search['basiccatid'] ?? false) $query->where('basiccatid', $search['basiccatid']);
            if($search['keyword'] ?? false) $query->where('basic', 'like', '%' . $search['keyword'] . '%');
            if($search['basicsubjectid'] ?? false) {
                TeacherScopeService::assertExamSubject((int)$search['basicsubjectid']);
                $query->where('basicsubjectid', $search['basicsubjectid']);
            }
        }
        if (!($search['basicsubjectid'] ?? false)) $query->whereIn('basicsubjectid', $ids ?: [0]);
        $data = $query->paginate($this->request->page ?? 1, $this->request->limit ?? 20);
        if($data['total'] > 0) {
            $cats = array_unique(array_column($data['data'], 'basiccatid'));
            $categories = ExamCategory::getQuery()->whereIn('catid', $cats ?: [0])->get();
            $map = [];
            foreach ($categories as $category) $map[$category['catid']] = $category['catname'];
            array_walk($data['data'], function (&$item) use ($map) { $item['catname'] = $map[$item['basiccatid']] ?? ''; });
        }
        return $data;
    }

    public function Decide(): array
    {
        TeacherScopeService::assertExamBasic((int)($this->request->basicId ?? 0));
        $ehid = (int)($this->request->ehid ?? 0);
        if ($ehid > 0) {
            $history = \PHPEMS\App\Exam\Service\Model\History::find($ehid);
            if ($history && $history->ehid) {
                TeacherScopeService::assertExamBasic((int)$history->ehbasicid);
            }
        }
        return parent::Decide();
    }

    public function Index(): array
    {
        $basicId = (int)($this->request->basicid ?? 0);
        if ($basicId > 0) $this->assertBasic($basicId);
        return parent::Index();
    }

    /**
     * 考场设置：只允许改考试范围（basicpoint）与考场配置（basicexam）。
     * 名称、分类、科目、缩略图、简介、状态等基础信息教师不可改。
     */
    public function Config(): array
    {
        $basicId = (int)($this->request->basicid ?? 0);
        $this->assertBasic($basicId);

        $basicPoint = $this->request->basicpoint ?? null;
        $basicExam = $this->request->basicexam ?? null;
        if (!is_array($basicPoint) && !is_array($basicExam)) {
            error(['error' => '没有可保存的设置', 'code' => 422, 'errcode' => 'user.teacher_scope_invalid']);
        }

        $model = BasicModel::find($basicId);
        if (!$model->basicid) error(['error' => '考场不存在', 'code' => 404]);

        if (is_array($basicPoint)) {
            $sectionIds = Section::getQuery()->select(['sectionid'])
                ->where('sectionsubjectid', (int)$model->basicsubjectid)
                ->get();
            $sectionIds = array_column($sectionIds, 'sectionid');
            $scoped = [];
            foreach ($sectionIds as $sectionId) {
                if (isset($basicPoint[$sectionId])) $scoped[$sectionId] = $basicPoint[$sectionId];
            }
            $model->basicpoint = json_encode($scoped, JSON_UNESCAPED_UNICODE);
        }
        if (is_array($basicExam)) {
            $model->basicexam = json_encode($basicExam, JSON_UNESCAPED_UNICODE);
        }
        if (!$model->save()) error(['error' => '保存失败']);

        return ['msg' => '保存成功'];
    }

    public function Session(): array
    {
        $basicId = (int)($this->request->basicId ?? 0);
        if ($basicId > 0) $this->assertBasic($basicId);
        return parent::Session();
    }

    public function ForceSave(): array
    {
        $sessionId = (string)($this->request->sessionid ?? '');
        if ($sessionId === '') error(['error' => '参数错误', 'code' => 422]);
        $session = ExamPaperSession::findBySessionId($sessionId);
        if (!$session || !$session->esid) error(['error' => '考试会话不存在', 'code' => 404]);
        TeacherScopeService::assertExamBasic((int)$session->examsessionbasicid);
        return parent::ForceSave();
    }

    public function Add(): array
    {
        error(['error' => '教师端不允许新增考场', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    public function Modify(): array
    {
        error(['error' => '教师端不允许修改考场基础信息', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }

    public function Delete(): array
    {
        error(['error' => '教师端不允许删除考场', 'code' => 403, 'errcode' => 'user.teacher_scope_forbidden']);
    }
}