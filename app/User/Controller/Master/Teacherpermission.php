<?php

namespace PHPEMS\App\User\Controller\Master;

use PHPEMS\App\User\Service\Model\User;
use PHPEMS\App\User\Service\TeacherScopeService;
use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 后台教师授权：教师候选列表 + 课程/考试科目、辅导项目的教师绑定。
 */
class Teacherpermission extends Controller implements ControllerInterface
{
    /** @var array<int, string> */
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'teachers' => 'Teachers',
            'detail' => 'Detail',
            'save' => 'Save',
            'clear' => 'Clear',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        error(['error' => '接口不存在', 'code' => 404]);
    }

    /**
     * 教师组用户列表（授权弹窗候选项）。
     */
    public function Teachers(): array
    {
        $keyword = trim((string)($this->request->keyword ?? ''));
        $query = User::getQuery()
            ->select(['userid', 'username', 'usertruename', 'useremail'])
            ->where('usergroupid', User::GROUP_TEACHER)
            ->orderBy('userid', 'DESC');
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->where('username', 'like', $like)
                ->orWhere('usertruename', 'like', $like)
                ->orWhere('useremail', 'like', $like);
        }
        $rows = $query->get();
        $items = array_map(static fn(array $row): array => [
            'id' => (int)$row['userid'],
            'username' => (string)$row['username'],
            'truename' => (string)($row['usertruename'] ?? ''),
            'email' => (string)($row['useremail'] ?? ''),
        ], $rows);
        return ['items' => $items, 'total' => count($items)];
    }

    public function Detail(): array
    {
        $scope = (string)($this->request->scope ?? '');
        $subjectId = (int)($this->request->subjectId ?? 0);
        TeacherScopeService::assertSubjectScope($scope, $subjectId);
        return [
            'scope' => $scope,
            'subjectId' => $subjectId,
            'userIds' => TeacherScopeService::teacherIdsForSubject($scope, $subjectId),
        ];
    }

    public function Save(): array
    {
        $scope = (string)($this->request->scope ?? '');
        $subjectId = (int)($this->request->subjectId ?? 0);
        $userIds = $this->request->userIds ?? [];
        if (!is_array($userIds)) {
            $userIds = [];
        }
        TeacherScopeService::replaceSubjectTeachers($scope, $subjectId, $userIds, (int)Auth::id());
        return ['msg' => '授权已保存'];
    }

    public function Clear(): array
    {
        $scope = (string)($this->request->scope ?? '');
        $subjectId = (int)($this->request->subjectId ?? 0);
        TeacherScopeService::clearSubject($scope, $subjectId);
        return ['msg' => '授权已清空'];
    }
}
