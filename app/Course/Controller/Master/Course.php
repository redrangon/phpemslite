<?php

namespace PHPEMS\App\Course\Controller\Master;

use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\ScriptCourse\Service\Model\Library;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseService;
use PHPEMS\Lib\Core\Request\Json;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;


class Course extends Controller implements ControllerInterface
{
    
    static protected array $publicFlows = ['Auth@admin','Json'];

    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'modify' => 'Modify',
            'delete' => 'Delete',
            'add' => 'Add',
            'all' => 'All',
            'features' => 'Features',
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
     * 添加操作
     */
    public function Add():array
    {
        // 获取请求数据
        $user = $this->request->getUser();
        $data = [
            'coursetitle' => $this->request->coursetitle??null,
            'coursemodule' => $this->request->coursemodule??null,
            'coursecsid' => $this->request->coursecsid??null,
            'coursedirid' => $this->request->coursedirid??0,
            'coursethumb' => $this->request->coursethumb??"",
            'courseuserid' => $user->userid,
            'courseinputtime' => TIME,
            'coursemodifytime' => TIME,
            'coursesequence' => $this->request->coursesequence??0,
            'coursedescribe' => $this->request->coursedescribe??"",
            'coursepath' => $this->normalizeCoursePath($this->request->coursemodule??null, $this->request->coursepath??""),
            'coursepasstime' => $this->request->coursepasstime??0,
        ];

        $model = \PHPEMS\App\Course\Service\Model\Course::fillWithInit($data);
        if(!$model->save()) error(['error' => '添加失败']);

        return ['msg' => '添加成功'];
    }

    /**
     * 修改操作
     */
    public function modify():array
    {
        $courseId = $this->request->courseid;
        $model = \PHPEMS\App\Course\Service\Model\Course::find($courseId);
        if(!$model->courseid) error(['error' => '记录不存在']);

        $module = $this->request->coursemodule??null;
        $coursePath = $this->request->coursepath??null;
        $moduleChanged = $module !== null && $module !== $model->coursemodule;
        // 改成 yaml 时必须本次请求带上脚本标识，不能沿用旧课件残留的 URL
        if($moduleChanged && strtolower(trim((string)$module)) === 'yaml' && $coursePath === null)
        {
            error('脚本课程必须选择脚本课程库中的脚本', 400, 'course.script_invalid');
        }
        $effectiveModule = $module ?? $model->coursemodule;

        $data = [
            'coursetitle' => $this->request->coursetitle??null,
            'coursemodule' => $this->request->coursemodule??null,
            'coursecsid' => $this->request->coursecsid??null,
            'coursedirid' => $this->request->coursedirid??null,
            'coursethumb' => $this->request->coursethumb??null,
            'coursemodifytime' => TIME,
            'coursesequence' => $this->request->coursesequence??null,
            'coursedescribe' => $this->request->coursedescribe??null,
            'coursepath' => $coursePath === null ? null : $this->normalizeCoursePath($effectiveModule, $coursePath),
            'coursepasstime' => $this->request->coursepasstime??null,
        ];

        if($data['coursemodule'] != $model->coursemodule)
        {
            if($model->coursemodule == 'dir')
            {
                $number = \PHPEMS\App\Course\Service\Model\Course::getQuery()->where('coursedirid', $courseId)->count();
                if($number > 0)error(['error' => '修改失败，此文件夹下有课件']);
            }
        }

        if($data['coursedirid'])
        {
            if($data['coursedirid'] == $courseId)error(['error' => '修改失败，不能移动到自己目录下']);
        }

        $data = array_filter($data, function($item) {
            return !is_null($item);
        });

        foreach ($data as $key => $value) {
            $model->$key = $value;
        }

        if(!$model->save()) error(['error' => '修改失败']);

        return ['msg' => '修改成功'];
    }

    /**
     * 删除操作
     */
    public function delete():array
    {
        $ids = $this->request->ids;
        if(empty($ids)) error(['error' => '未选择要删除的记录']);

        \PHPEMS\App\Course\Service\Model\Course::getQuery()->whereIn('courseid', $ids)->delete();

        return ['msg' => '删除成功'];
    }

    /**
     * 获取数据列表
     */
    public function Data(): array
    {
        $csid = $this->request->csid ?? null;
        if(!$csid)error(['error' => '缺少课程ID']);
        $model = CourseSubject::find($csid);
        if(!$model->csid)error(['error' => '缺少课程']);
        $query = \PHPEMS\App\Course\Service\Model\Course::getQuery()
            ->where('coursecsid','=',$csid)
            ->orderBy('coursesequence', 'desc')->orderBy('courseid', 'DESC');
        $page = $this->request->page ?? 1;
        $dirid = $this->request->dirid ?? 0;
        $limit = $this->request->limit ?? 20;
        $search = $this->request->search;
        if($search) {
            if($search['keyword'] ?? false) {
                $query->where('coursetitle', 'like', '%'.$search['keyword'].'%');
            }
            if($search['coursemodule'] ?? false) {
                $query->where('coursemodule', $search['coursemodule']);
            }
            if($search['coursecsid'] ?? false) {
                $query->where('coursecsid', $search['coursecsid']);
            }
        }
        $query->where('coursedirid',$dirid);
        $data = $query->paginate($page, $limit);

        if($data['total'] > 0) {
            array_walk($data['data'], function (&$item) {
                $item['courseinputtime'] = date('Y-m-d H:i:s', $item['courseinputtime']);
                $item['coursemodifytime'] = date('Y-m-d H:i:s', $item['coursemodifytime']);
            });
        }

        return $data;
    }

    public function All():array
    {
        $query = \PHPEMS\App\Course\Service\Model\Course::getQuery()
            ->select(['courseid', 'coursetitle', 'coursemodule', 'coursecsid','coursedirid'])
            ->orderBy('coursesequence', 'desc')->orderBy('courseid', 'DESC');
        $csid = $this->request->csid??null;
        if(!$csid)error(['error' => '错误的课程ID']);
        $model = CourseSubject::find($csid);
        if(!$model->csid)error(['error' => '错误的课程ID']);
        return $query->where('coursecsid', '=', $csid)->get();
    }

    public function Index(): array
    {
        $courseId = $this->request->courseid ?? null;
        if($courseId) {
            $data = \PHPEMS\App\Course\Service\Model\Course::find($courseId)->getRaw();
            if($data && $data['courseinputtime']) {
                $data['courseinputtime'] = date('Y-m-d H:i:s', $data['courseinputtime']);
            }
            if($data && $data['coursemodifytime']) {
                $data['coursemodifytime'] = date('Y-m-d H:i:s', $data['coursemodifytime']);
            }
            return $data;
        }
        return [];
    }

    /**
     * 课件表单用到的功能开关。
     *
     * scriptcourse：插件启用（x2_system_app.appstatus=1）时才允许新增「脚本课程」课件类型；
     * 关掉时前端不下发该选项，但已存在的 yaml 课件仍然可以编辑（避免历史数据不可维护）。
     */
    public function Features(): array
    {
        return [
            'scriptcourse' => self::scriptCourseEnabled(),
        ];
    }

    private static function scriptCourseEnabled(): bool
    {
        try {
            return \PHPEMS\Lib\Plugin\Module\ModuleStatus::status('scriptcourse') === 1;
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * 课件字段归一化。
     *
     * - video / pdf / md / html：coursepath 保持原样（历史行为，本次不动）；
     * - yaml（脚本课程）：coursepath 存的是「脚本课程库」的 sclid，必须是纯数字，
     *   且该脚本必须存在并已发布 —— 否则学员端打开就是 course.script_not_found，
     *   所以在保存这一层就拦住。
     */
    private function normalizeCoursePath(?string $module, ?string $path): string
    {
        $module = strtolower(trim((string)($module ?? '')));
        $value = trim((string)($path ?? ''));
        if ($module !== 'yaml') {
            return $value;
        }
        if ($value === '' || !preg_match('/^[1-9][0-9]{0,9}$/', $value)) {
            error('脚本课程标识必须是脚本课程库中的有效 sclid', 400, 'course.script_invalid');
        }
        try {
            $library = Library::find((int)$value);
        } catch (\Throwable $exception) {
            error('脚本课程校验失败，请稍后重试', 400, 'course.script_invalid');
        }
        if (!$library->sclid || (int)$library->sclstatus !== ScriptCourseService::STATUS_PUBLISHED) {
            error('所选脚本不存在或尚未发布，请先在脚本课程库发布', 400, 'course.script_invalid');
        }
        return (string)(int)$value;
    }
}
