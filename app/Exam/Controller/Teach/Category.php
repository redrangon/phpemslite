<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Category as MasterCategory;

/**
 * 教师端考场分类：只读。
 * 分类是全站字典（考场归属用），不按科目裁剪；增删改仍只在后台。
 */
class Category extends MasterCategory
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return ['tree' => 'Tree'];
    }
}