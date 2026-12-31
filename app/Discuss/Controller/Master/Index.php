<?php

namespace PHPEMS\App\Discuss\Controller\Master;

use PHPEMS\App\Discuss\Service\DiscussService;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 后台讨论审核：列表筛选、单条审核、批量通过 / 批量撤销。
 */
class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    public static function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'audit' => 'Audit',
            'batchaudit' => 'BatchAudit',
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
     * 页面初始化数据：状态字典与待审核数。
     */
    public function Index(): array
    {
        return [
            'pending' => DiscussService::pendingCount(),
            'statusMap' => [
                DiscussService::STATUS_PENDING => DiscussService::statusText(DiscussService::STATUS_PENDING),
                DiscussService::STATUS_APPROVED => DiscussService::statusText(DiscussService::STATUS_APPROVED),
                DiscussService::STATUS_REJECTED => DiscussService::statusText(DiscussService::STATUS_REJECTED),
                DiscussService::STATUS_DELETED => DiscussService::statusText(DiscussService::STATUS_DELETED),
            ],
            'maxLength' => DiscussService::MAX_CONTENT_LENGTH,
        ];
    }

    public function Data(): array
    {
        return DiscussService::adminList(
            [
                'status' => $this->request->status ?? null,
                'keyword' => (string)($this->request->keyword ?? ''),
            ],
            intval($this->request->page ?? 1),
            intval($this->request->limit ?? 30)
        );
    }

    public function Audit(): array
    {
        $admin = $this->request->getUser();
        return DiscussService::audit(
            intval($admin?->userid),
            intval($this->request->postId ?? 0),
            intval($this->request->action ?? 0),
            (string)($this->request->note ?? '')
        );
    }

    public function BatchAudit(): array
    {
        $admin = $this->request->getUser();
        $postIds = $this->request->postIds ?? [];
        if (is_string($postIds)) {
            $decoded = json_decode($postIds, true);
            $postIds = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($postIds)) {
            $postIds = [];
        }

        return DiscussService::batchAudit(
            intval($admin?->userid),
            $postIds,
            intval($this->request->action ?? 0)
        );
    }
}