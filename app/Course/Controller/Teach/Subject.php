<?php

namespace PHPEMS\App\Course\Controller\Teach;

use PHPEMS\App\Course\Controller\Master\Subject as MasterSubject;
use PHPEMS\App\Course\Service\Model\CourseCategory;
use PHPEMS\App\Course\Service\Model\CourseSubject;
use PHPEMS\App\User\Service\TeacherScopeService;

class Subject extends MasterSubject
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['index' => 'Index', 'data' => 'Data'];
    }

    public function Data(): array
    {
        $ids = TeacherScopeService::courseSubjectIds();
        $query = CourseSubject::getQuery()->orderBy('cssequence', 'desc')->orderBy('csid', 'DESC');
        $query->whereIn('csid', $ids ?: [0]);
        $page = $this->request->page ?? 1;
        $limit = $this->request->limit ?? 20;
        $search = $this->request->search ?? null;
        if($search) {
            if($search['keyword'] ?? false) $query->where('cstitle', 'like', '%' . $search['keyword'] . '%');
            if($search['cscatid'] ?? false) $query->where('cscatid', $search['cscatid']);
        }
        $data = $query->paginate($page, $limit);
        if($data['total'] > 0) {
            $cats = [];
            foreach ($data['data'] as $item) $cats[] = $item['cscatid'];
            $categories = CourseCategory::getQuery()->whereIn('catid', array_unique($cats))->get();
            $cats = [];
            foreach ($categories as $category) $cats[$category['catid']] = $category['catname'];
            array_walk($data['data'], function (&$item) use ($cats) {
                $item['catname'] = $cats[$item['cscatid']] ?? '';
                $item['cstime'] = date('Y-m-d', $item['cstime']);
            });
        }
        return $data;
    }
}
