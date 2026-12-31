<?php

namespace PHPEMS\App\Plugin\Controller\Master;

use PHPEMS\App\Plugin\Service\PluginManager;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 插件管理接口（后台）。
 *
 * 只暴露 JSON 接口，界面由 Vue 的 /desktop/master/plugin 承担：
 * - data    列表（支持 keyword/type/status 过滤与分页）
 * - detail  详情（监听器、依赖、被依赖、迁移状态）
 * - scan    扫描新插件并登记为停用
 * - enable / disable  启停
 * - remove  移入回收站（storage/plugin/trash）
 */
class Module extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'detail' => 'Detail',
            'scan' => 'Scan',
            'enable' => 'Enable',
            'disable' => 'Disable',
            'remove' => 'Remove',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        return static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        return [];
    }

    public function Index(): array
    {
        return ['msg' => '插件管理接口，请使用 data/detail/scan/enable/disable/remove'];
    }

    public function Data(): array
    {
        $search = $this->request->search;
        return PluginManager::list(
            is_array($search) ? $search : [],
            (int)($this->request->page ?? 1),
            (int)($this->request->limit ?? 20),
            $this->userId()
        );
    }

    public function Detail(): array
    {
        return PluginManager::detail((string)($this->request->key ?? ''), $this->userId());
    }

    public function Scan(): array
    {
        return PluginManager::scan($this->userId());
    }

    public function Enable(): array
    {
        return PluginManager::enable((string)($this->request->key ?? ''), $this->userId());
    }

    public function Disable(): array
    {
        return PluginManager::disable((string)($this->request->key ?? ''), $this->userId());
    }

    public function Remove(): array
    {
        return PluginManager::remove((string)($this->request->key ?? ''), $this->userId());
    }

    private function userId(): int
    {
        $user = $this->request->getUser();
        return (int)($user->userid ?? 0);
    }
}