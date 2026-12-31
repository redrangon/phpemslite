<?php

namespace PHPEMS\App\Exam\Controller\App;

use PHPEMS\App\Exam\Service\AnswerService;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\ExamSession;
use PHPEMS\App\Exam\Service\WrongBookService;
use PHPEMS\App\Exam\Service\WrongExportService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 错题本：按当前考场列出待重做 / 已掌握的错题，可导出 Word。
 */
class Wrong extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Exam', 'Json'];
    protected ExamSession $session;
    protected Basic $basic;

    /** @var int[]|null */
    private ?array $allowedIds = null;

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
        $this->session = $this->request->getStore('session');
        $this->basic = $this->request->getStore('basic');
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'export' => 'Export',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [
            // 导出要直接吐 docx 二进制，不能包 Json
            'export' => ['Auth', 'Exam'],
        ];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    /**
     * 错题本首屏：统计、题型筛选、第一页数据。
     */
    public function Index(): array
    {
        $this->guard();
        $user = $this->request->getUser();
        $userId = intval($user?->userid);
        $basicId = intval($this->basic->basicid);
        $status = $this->status();
        $allowed = $this->allowedTypeIds();
        $typeId = $this->normalizeTypeId(intval($this->request->typeId ?? 0), $allowed);
        $result = WrongBookService::list($userId, $basicId, $status, $typeId, 1, 10, $allowed);
        return [
            'basic' => [
                'basicid' => $basicId,
                'basic' => (string)$this->basic->basic,
            ],
            'types' => WrongBookService::typeTabs($allowed),
            'status' => $status,
            'typeId' => $typeId,
            'stats' => AnswerService::wrongStats($userId, $basicId, $allowed),
            'wrongs' => $result['data'],
            'total' => $result['total'],
            'limit' => 10,
        ];
    }

    /**
     * 分页拉取，带同样的筛选条件。
     */
    public function Data(): array
    {
        $this->guard();
        $user = $this->request->getUser();
        $userId = intval($user?->userid);
        $basicId = intval($this->basic->basicid);
        $page = max(1, intval($this->request->page ?? 1));
        $limit = max(1, min(50, intval($this->request->limit ?? 10)));
        $allowed = $this->allowedTypeIds();
        $typeId = $this->normalizeTypeId(intval($this->request->typeId ?? 0), $allowed);
        $result = WrongBookService::list($userId, $basicId, $this->status(), $typeId, $page, $limit, $allowed);
        return [
            'data' => $result['data'],
            'types' => WrongBookService::typeTabs($allowed),
            'typeId' => $typeId,
            'total' => $result['total'],
            'page' => $result['page'],
            'limit' => $result['limit'],
            'stats' => AnswerService::wrongStats($userId, $basicId, $allowed),
        ];
    }

    /**
     * 导出当前筛选条件下的错题 Word，最多 100 题。
     */
    public function Export(): void
    {
        $this->guard();
        $user = $this->request->getUser();
        $userId = intval($user?->userid);
        $basicId = intval($this->basic->basicid);
        $status = $this->status();
        $allowed = $this->allowedTypeIds();
        $typeId = $this->normalizeTypeId(intval($this->request->typeId ?? 0), $allowed);
        $rows = WrongBookService::exportRows($userId, $basicId, $status, $typeId, 100, $allowed);
        if (!$rows) {
            error('当前没有可导出的错题', 404, 'exam.wrong_empty');
        }

        $typeText = '全部题型';
        if ($typeId > 0) {
            foreach (WrongBookService::typeTabs($allowed) as $tab) {
                if (intval($tab['id']) === $typeId) {
                    $typeText = (string)$tab['name'];
                    break;
                }
            }
        }

        $content = WrongExportService::build($rows, [
            'basic' => (string)$this->basic->basic,
            'statusText' => $status === 'mastered' ? '已掌握' : '待重做',
            'typeText' => $typeText,
            'exportTime' => date('Y-m-d H:i'),
        ]);

        $filename = '错题本-' . date('Ymd-Hi') . '.docx';
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="wrong-book.docx"; filename*=UTF-8\'\'' . rawurlencode($filename));
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-store');
        echo $content;
        exit;
    }

    /**
     * 正式考试期间不允许看错题本。
     */
    private function guard(): void
    {
        if (intval($this->basic->examConfig()['model'] ?? 0) === 2) {
            error('正式考试期间不能查看错题本', 409, 'exam.wrong_blocked');
        }
    }

    private function status(): string
    {
        $status = (string)($this->request->status ?? 'pending');
        if (!in_array($status, ['pending', 'mastered', 'all'], true)) {
            return 'pending';
        }
        return $status;
    }

    /**
     * 当前考场科目配置的题型白名单。
     *
     * @return int[]
     */
    private function allowedTypeIds(): array
    {
        if ($this->allowedIds !== null) {
            return $this->allowedIds;
        }
        $ids = WrongBookService::allowedTypeIds(intval($this->basic->basicsubjectid ?? 0));
        return $this->allowedIds = $ids;
    }

    /**
     * 非法或未配置的题型回退成「全部题型」。
     *
     * @param int[] $allowed
     */
    private function normalizeTypeId(int $typeId, array $allowed): int
    {
        if ($typeId <= 0) {
            return 0;
        }
        return (!$allowed || in_array($typeId, $allowed, true)) ? $typeId : 0;
    }
}