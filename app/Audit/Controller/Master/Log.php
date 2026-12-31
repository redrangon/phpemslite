<?php

namespace PHPEMS\App\Audit\Controller\Master;

use PHPEMS\App\Audit\Service\AuditService;
use PHPEMS\App\Audit\Service\Model\AuditLog;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

class Log extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    public static function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'detail' => 'Detail',
            'verify' => 'Verify',
        ];
    }

    public static function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    public static function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    /**
     * 页面初始化数据：审计开关状态 + 模块字典。
     */
    public function Index(): array
    {
        return [
            'auditStatus' => AuditService::status(),
            'modules' => [
                'core' => '核心',
                'audit' => '审计',
                'user' => '用户',
                'member' => '会员',
                'exam' => '考试',
                'cert' => '证书',
                'trade' => '交易',
                'plugin' => '插件',
                'scriptcourse' => '脚本课程',
            ],
            'results' => [
                'success' => '成功',
                'failure' => '失败',
                'denied' => '拒绝',
                'error' => '异常',
                'unknown' => '未知',
            ],
            'risks' => [
                'low' => '低',
                'medium' => '中',
                'high' => '高',
                'critical' => '严重',
            ],
        ];
    }

    public function Data(): array
    {
        $query = AuditLog::getQuery();
        $keyword = trim((string)($this->request->keyword ?? ''));
        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $query->whereRaw(
                '(`logusername` LIKE ? OR `logaction` LIKE ? OR `logtargetid` LIKE ? OR `logip` LIKE ?)',
                [$like, $like, $like, $like]
            );
        }

        $module = trim((string)($this->request->module ?? ''));
        if ($module !== '') {
            $query->where('logmodule', $module);
        }

        $result = trim((string)($this->request->result ?? ''));
        if ($result !== '') {
            $query->where('logresult', $result);
        }

        $risk = trim((string)($this->request->risk ?? ''));
        if ($risk !== '') {
            $query->where('logrisk', $risk);
        }

        $startText = trim((string)($this->request->start ?? ''));
        if ($startText !== '') {
            $start = strtotime($startText);
            if ($start !== false) {
                $query->where('logtime', '>=', $start);
            }
        }
        $endText = trim((string)($this->request->end ?? ''));
        if ($endText !== '') {
            $end = strtotime($endText);
            if ($end !== false) {
                $query->where('logtime', '<=', $end + 86399);
            }
        }

        $page = max(1, (int)($this->request->page ?? 1));
        $limit = min(100, max(1, (int)($this->request->limit ?? 20)));
        $query->orderBy('logid', 'desc');
        $pageData = $query->paginate($page, $limit);

        $items = [];
        foreach ($pageData['data'] as $row) {
            $items[] = $this->formatRow($row);
        }

        return [
            'items' => $items,
            'page' => (int)$pageData['page'],
            'total' => (int)$pageData['total'],
            'limit' => (int)$pageData['limit'],
        ];
    }

    public function Detail(): array
    {
        $logId = (int)($this->request->logid ?? 0);
        if ($logId <= 0) {
            error('缺少日志编号', 400, 'system.audit_log_required');
        }

        $row = AuditLog::getQuery()->where('logid', $logId)->first();
        if (!$row) {
            error('日志不存在', 404, 'system.audit_log_not_found');
        }

        return [
            'item' => $this->formatRow($row, true),
            'hashValid' => AuditService::verifyRow($row),
        ];
    }

    /**
     * 校验整条哈希链。
     */
    public function Verify(): array
    {
        return AuditService::verifyChain();
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatRow(array $row, bool $withDetail = false): array
    {
        $time = (int)($row['logtime'] ?? 0);
        $detail = [];
        if ($withDetail) {
            $decoded = json_decode((string)($row['logdetail'] ?? ''), true);
            $detail = is_array($decoded) ? $decoded : ['raw' => (string)($row['logdetail'] ?? '')];
        }

        return [
            'logid' => (int)($row['logid'] ?? 0),
            'traceId' => (string)($row['logtraceid'] ?? ''),
            'userId' => (int)($row['loguserid'] ?? 0),
            'username' => (string)($row['logusername'] ?? ''),
            'role' => (string)($row['logrole'] ?? ''),
            'ip' => (string)($row['logip'] ?? ''),
            'ua' => (string)($row['logua'] ?? ''),
            'module' => (string)($row['logmodule'] ?? ''),
            'action' => (string)($row['logaction'] ?? ''),
            'targetType' => (string)($row['logtargettype'] ?? ''),
            'targetId' => (string)($row['logtargetid'] ?? ''),
            'result' => (string)($row['logresult'] ?? ''),
            'risk' => (string)($row['logrisk'] ?? ''),
            'time' => $time > 0 ? date('Y-m-d H:i:s', $time) : '',
            'timeValue' => $time,
            'details' => $detail,
            'hash' => (string)($row['loghash'] ?? ''),
            'prevHash' => (string)($row['logprevhash'] ?? ''),
            'hashAlgo' => (string)($row['loghashalgo'] ?? ''),
        ];
    }
}