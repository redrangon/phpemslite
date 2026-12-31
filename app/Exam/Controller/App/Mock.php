<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\ExamMockService;

/**
 * 模拟考试前台接口：与 compe12 App\Mock 命名统一，返回 JSON。
 */
class Mock extends Exam
{
    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
        ];
    }

    public function Index(): array
    {
        return $this->Data();
    }

    public function Data(): array
    {
        return ExamMockService::paperData($this->basic, (string)$this->request->getUser()->userpassport);
    }
}