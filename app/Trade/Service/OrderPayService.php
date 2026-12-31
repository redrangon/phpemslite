<?php

namespace PHPEMS\App\Trade\Service;

/**
 * 订单支付：请求参数、订单状态校验和支付响应组装。
 */
final class OrderPayService
{
    public static function validateRequest(string $orderSn, string $type): ?string
    {
        if (!in_array($type, ['wechatpay', 'wechat', 'alipay'], true)) {
            return '选择支付方式';
        }
        if ($orderSn === '') {
            return '缺少订单号';
        }
        return null;
    }

    /**
     * @param array<string,mixed> $order
     */
    public static function validateOrder(array $order, string $userPassport, string $type, bool $payEnabled): ?string
    {
        if ((string)($order['ordersn'] ?? '') === '') {
            return '订单记录不存在';
        }
        if ((string)($order['orderpassport'] ?? '') !== $userPassport) {
            return '订单记录不存在';
        }
        $status = intval($order['orderstatus'] ?? 0);
        if ($status === 2) {
            return '订单已支付';
        }
        if ($status !== 1) {
            return '订单当前不可支付';
        }
        if (!$payEnabled) {
            return ($type === 'alipay' ? '支付宝' : '微信') . '支付未启用';
        }
        return null;
    }

    public static function resolveEnv(string $env): ?string
    {
        if ($env === 'pc') {
            return 'pc';
        }
        if (in_array($env, ['mobile', 'wechat', 'alipay', 'qq'], true)) {
            return $env;
        }
        return null;
    }

    public static function buildResponse(string $env, string $type, string $result, callable $qrcode): array
    {
        $response = ['data' => $result];
        if ($env === 'pc' && in_array($type, ['wechatpay', 'wechat'], true)) {
            try {
                $response['qr'] = 'data:image/png;base64,' . base64_encode($qrcode($result));
            } catch (\Throwable $e) {
                // 二维码生成失败时降级为展示支付链接。
            }
        }
        return $response;
    }
}
