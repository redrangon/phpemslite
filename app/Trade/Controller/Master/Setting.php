<?php

namespace PHPEMS\App\Trade\Controller\Master;

use PHPEMS\App\Trade\Service\PaySettingService;
use PHPEMS\Lib\Config\Site\Site;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

class Setting extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'getconfig' => 'GetConfig',
            'setconfig' => 'SetConfig',
            'check' => 'Check',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return [];
    }

    public function GetConfig(): array
    {
        $base = rtrim((string)Site::getConfig('baseUri'), '/');
        return [
            'settings' => PaySettingService::publicSettings(),
            'status' => PaySettingService::status(),
            'urls' => [
                'alipayNotify' => $base . '/index.php/trade/app/alipay/notify',
                'alipayReturn' => $base . '/index.php/trade/app/alipay/index',
                'wechatNotify' => $base . '/index.php/trade/app/wechat/notify',
            ],
        ];
    }

    public function SetConfig(): array
    {
        try {
            $result = PaySettingService::save([
                'alipay' => $this->request->alipay ?? [],
                'wechat' => $this->request->wechat ?? [],
            ]);
            return array_merge(['msg' => '支付设置保存成功'], $result);
        } catch (\Throwable $e) {
            error(['error' => $e->getMessage()]);
        }
    }

    public function Check(): array
    {
        try {
            return [
                'status' => PaySettingService::check([
                    'alipay' => $this->request->alipay ?? [],
                    'wechat' => $this->request->wechat ?? [],
                ]),
            ];
        } catch (\Throwable $e) {
            error(['error' => $e->getMessage()]);
        }
    }
}
