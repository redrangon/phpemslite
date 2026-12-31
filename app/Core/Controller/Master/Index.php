<?php

namespace PHPEMS\App\Core\Controller\Master;

use PHPEMS\App\Core\Service\Model\App;
use PHPEMS\Lib\Config\Site\License;
use PHPEMS\Lib\Private\BuildMeta;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;

class Index extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin','Json'];
    static public function getRoutes():array
    {
        return [
            'index' => 'Index',
            'info' => 'Info',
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

    public function Index(): array
    {
        return [];
    }

    /**
     * 构建信息（授权状态）。社区版没有私有内核，回落到 community 且不报错。
     */
    public function Info(): array
    {
        $status = $this->buildStatus();
        $this->heartbeat($status);

        return ['build' => $status];
    }

    /**
     * 静默心跳：管理员进后台时按天触发一次，任何异常/超时都不影响响应。
     *
     * @param array<string, mixed> $status
     */
    private function heartbeat(array $status): void
    {
        $class = 'PHPEMS\\Lib\\Private\\Heartbeat';
        if (!class_exists($class)) {
            return;
        }
        try {
            (new $class())->maybeSend($status);
        } catch (Throwable) {
            // 心跳失败一律吞掉：授权状态展示不依赖上报结果
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStatus(): array
    {
        $fallback = [
            'api' => 1,
            'edition' => 'community',
            'valid' => true,
            'reason' => 'community',
            'customer' => '',
            'domain' => (string)($_SERVER['HTTP_HOST'] ?? ''),
            'expiresAt' => '',
            'daysLeft' => -1,
            'features' => [],
            'sites' => 0,
            'sitesSeen' => 0,
            'overQuota' => false,
            'fingerprint' => '',
        ];

        if (!class_exists(BuildMeta::class) || !class_exists(License::class)) {
            return $fallback;
        }

        try {
            if (!(new License())->isEnabled()) {
                return $fallback;
            }

            return (new BuildMeta())->status();
        } catch (Throwable) {
            return $fallback;
        }
    }
}