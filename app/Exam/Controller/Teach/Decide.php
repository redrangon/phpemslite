<?php

namespace PHPEMS\App\Exam\Controller\Teach;

use PHPEMS\App\Exam\Controller\Master\Decide as MasterDecide;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\History;
use PHPEMS\App\Exam\Service\RenderService;
use PHPEMS\App\Member\Service\Model\Member;
use PHPEMS\App\User\Service\TeacherScopeService;

class Decide extends MasterDecide
{
    static protected array $publicFlows = ['Auth@teacher', 'Json'];

    static public function getRoutes(): array
    {
        return array_merge(parent::getRoutes(), ['basics' => 'Basics']);
    }

    public function Basics(): array
    {
        $subjectIds = TeacherScopeService::examSubjectIds();
        if ($subjectIds === []) {
            return [];
        }

        return Basic::getQuery()
            ->select(['basicid', 'basic', 'basicsubjectid'])
            ->whereIn('basicsubjectid', $subjectIds)
            ->orderBy('basicid', 'DESC')
            ->get();
    }

    public function Data(): array
    {
        $basicIds = $this->allowedBasicIds();
        if ($basicIds === []) {
            return ['data' => [], 'total' => 0, 'page' => 1, 'limit' => 20];
        }

        $basicId = (int)($this->request->basicId ?? 0);
        if ($basicId > 0) {
            TeacherScopeService::assertExamBasic($basicId);
        }

        $query = History::getQuery()
            ->where('ehstatus', 0)
            ->whereIn('ehbasicid', $basicId > 0 ? [$basicId] : $basicIds)
            ->orderBy('ehid', 'DESC');

        $page = max(1, (int)($this->request->page ?? 1));
        $limit = max(1, min(100, (int)($this->request->limit ?? 20)));
        $histories = $query->paginate($page, $limit);

        $passports = array_values(array_unique(array_map(
            static fn(array $row): string => (string)$row['ehpassport'],
            $histories['data']
        )));
        $members = $passports === [] ? [] : Member::getQuery()
            ->select(['mpassport', 'mname'])
            ->whereIn('mpassport', $passports)
            ->get();
        $memberMap = array_column($members, 'mname', 'mpassport');

        foreach ($histories['data'] as &$item) {
            $item['ehendtime'] = RenderService::dateText((int)$item['ehendtime'], 'Y-m-d H:i:s', '');
            $item['ehstarttime'] = RenderService::dateText((int)$item['ehstarttime'], 'Y-m-d H:i:s', '');
            $item['ehdecidetime'] = RenderService::dateText((int)$item['ehdecidetime'], 'Y-m-d H:i:s', '');
            $item['typeName'] = RenderService::examTypeName((int)$item['ehtype']);
            $item['mname'] = $memberMap[$item['ehpassport']] ?? '';
        }
        unset($item);

        return $histories;
    }

    public function Detail(): array
    {
        $this->assertPendingHistory((int)($this->request->ehId ?? 0));
        return parent::Detail();
    }

    public function Decide(): array
    {
        $this->assertPendingHistory((int)($this->request->ehid ?? 0));
        return parent::Decide();
    }

    private function assertPendingHistory(int $ehId): void
    {
        $raw = History::find($ehId)->getRaw();
        if (empty($raw['ehid'])) {
            error(['error' => '记录不存在', 'code' => 404]);
        }
        TeacherScopeService::assertExamBasic((int)($raw['ehbasicid'] ?? 0));
        if ((int)($raw['ehstatus'] ?? 0) !== 0) {
            error(['error' => '该试卷已经批改', 'code' => 403]);
        }
    }

    /**
     * @return int[]
     */
    private function allowedBasicIds(): array
    {
        $subjectIds = TeacherScopeService::examSubjectIds();
        if ($subjectIds === []) {
            return [];
        }

        $rows = Basic::getQuery()
            ->select(['basicid'])
            ->whereIn('basicsubjectid', $subjectIds)
            ->get();

        return array_map(static fn(array $row): int => (int)$row['basicid'], $rows);
    }
}
