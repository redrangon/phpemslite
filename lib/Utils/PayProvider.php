<?php

namespace PHPEMS\Lib\Utils;

use PHPEMS\App\Trade\Service\PaySettingService;
use PHPEMS\Lib\Utils\Pay\Alipay;
use PHPEMS\Lib\Utils\Pay\PayInterface;
use PHPEMS\Lib\Utils\Pay\Wechat;

class PayProvider
{
    public PayInterface $pay;

    public function __construct(string $payType, string $configName = 'default')
    {
        $this->pay = match (strtolower($payType)) {
            'wechatpay', 'wechat' => new Wechat(
                $configName === 'default' ? 'wechat' : $configName,
                PaySettingService::accountFor('wechat')
            ),
            'alipay' => new Alipay($configName, PaySettingService::accountFor('alipay')),
            default => (function () use ($payType) {
                error(['error' => '不支持的支付方式：' . $payType]);
            })(),
        };
    }

    public function __call(string $name, array $arguments)
    {
        if (method_exists($this->pay, $name)) {
            return $this->pay->$name(...$arguments);
        }
        error(['error' => '错误的支付方法：' . $name]);
    }

    /**
     * 只读取配置，不实例化 SDK，用于前端展示和入口前置校验。
     */
    public static function isEnabled(string $payType): bool
    {
        return PaySettingService::isEnabled($payType);
    }
}
