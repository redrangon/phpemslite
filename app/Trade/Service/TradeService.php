<?php

namespace PHPEMS\App\Trade\Service;

use PHPEMS\App\User\Service\Model\UserExpense;
use Throwable;
use PHPEMS\App\Trade\Service\Model\TradeOrder;
use PHPEMS\App\User\Service\Model\UserMoney;

class TradeService
{
    /**
     * 订单履约。
     *
     * 目前只有充值积分业务：只给 itemtype=recharge 的订单加积分；
     * 其他订单类型保留履约分支占位，暂不发货、不加积分。
     *
     * @param string $orderSn 商户订单号
     * @param string $payType alipay/wechat/offLine
     * @param array $notify 渠道回调数据，paid_amount 统一为分
     */
    static public function finishOrder(string $orderSn, string $payType = 'offLine', array $notify = []): bool
    {
        $orderSn = trim($orderSn);
        if ($orderSn === '') return false;

        $payType = match ($payType) {
            'alipay' => 'alipay',
            'wechat', 'wechatpay' => 'wechat',
            default => 'offLine',
        };
        TradeOrder::getDB()->transaction(function() use ($orderSn, $payType, $notify){
            $row = TradeOrder::getQuery()
                ->where('ordersn', $orderSn)
                ->lockForUpdate()
                ->first();
            if (!$row) {
                throw new \PDOException('查询失败');
            }
            $order = new TradeOrder($row);
            if ((int)$order->orderStatus === 1) {
                if (isset($notify['paid_amount'])) {
                    $expected = (int)round((float)$order->orderPrice * 100);
                    if ((int)$notify['paid_amount'] !== $expected) {
                        throw new \PDOException('金额校验失败');
                    }
                }

                $items = json_decode((string)$order->orderItems, true);
                $points = 0;
                $passport = '';
                $balanceAfter = 0;
                if (is_array($items) && ($items['itemtype'] ?? '') === 'recharge') {
                    $passport = (string)$order->orderPassport;
                    if ($passport === '') {
                        throw new \PDOException('用户校验失败');
                    }

                    $rate = max(1, (int)($items['items']['rate'] ?? 10));
                    $points = (int)round((float)$order->orderPrice * $rate);
                    if ($points > 0) {
                        $money = UserMoney::getQuery()
                            ->where('umpassport', $passport)
                            ->lockForUpdate()
                            ->first();
                        if ($money) {
                            UserMoney::getQuery()
                                ->where('umpassport', $passport)
                                ->update([
                                    'umamount' => function () use ($points) {
                                        return 'umamount + ' . $points;
                                    },
                                ]);
                            $balanceAfter = (int)$money->umamount + $points;
                        } else {
                            UserMoney::getQuery()->insert([
                                'umpassport' => $passport,
                                'umamount' => $points,
                            ]);
                            $balanceAfter = $points;
                        }
                    }
                }
                // 其他订单类型：本轮暂不处理，留出履约分支占位。

                $order->orderStatus = 2;
                $order->orderPayType = $payType;
                $order->orderPayTime = TIME;
                $order->orderFinishTime = TIME;
                if (!$order->save()) throw new \RuntimeException('订单更改状态失败');
                if($points > 0)
                {
                    $expense = UserExpense::fillWithInit([
                        'uepassport' => $passport,
                        'ueamount' => -1 * $points,
                        'uebalance' => $balanceAfter,
                        'uetime' => TIME,
                        'ueuserid' => 0,
                        'uedescribe' => '积分充值'
                    ]);
                    if (!$expense->save()) throw new \RuntimeException('消费日志写入失败');
                }
            }
        });
        return true;
    }
}
