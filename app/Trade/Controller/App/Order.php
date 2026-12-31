<?php

namespace PHPEMS\App\Trade\Controller\App;

use PHPEMS\App\Trade\Service\Model\TradeOrder;
use PHPEMS\App\Trade\Service\OrderPayService;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use PHPEMS\Lib\Utils\Env;
use PHPEMS\Lib\Utils\PayProvider;
use PHPEMS\Lib\Utils\QrcodeProvider;

class Order extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Json'];

    /**
     * 用 static:: 做后期静态绑定：基类 Controller::withFlows() 用的是 self::$publicFlows，
     * 会把本类声明的 $publicFlows 忽略掉，导致 App 端订单接口不校验登录。
     */
    static public function withFlows($action = 'index'): array
    {
        return static::$publicFlows;
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'cancel' => 'Cancel',
            'pay' => 'Pay',
        ];
    }

    public function Pay(): array
    {
        $orderSn = (string)($this->request->orderSn ?? '');
        $type = strtolower((string)($this->request->type ?? ''));
        $error = OrderPayService::validateRequest($orderSn, $type);
        if ($error !== null) {
            error(['error' => $error]);
        }

        $order = TradeOrder::findByOrderSn($orderSn);
        $user = $this->request->getUser();
        $error = OrderPayService::validateOrder(
            $order->getRaw(),
            (string)$user->userpassport,
            $type,
            PayProvider::isEnabled($type)
        );
        if ($error !== null) {
            error(['error' => $error]);
        }

        $pay = new PayProvider($type);
        $env = OrderPayService::resolveEnv(Env::getPaymentEnv());
        if ($env === null) {
            error(['error' => '当前环境暂不支持该支付方式']);
        }
        $result = $env === 'pc' ? $pay->web($order) : $pay->mobile($order);
        if ($result === null || $result === '') {
            error(['error' => '支付参数获取失败']);
        }
        return OrderPayService::buildResponse(
            $env,
            $type,
            $result,
            fn(string $value): string => QrcodeProvider::outSimpleQrcodeString($value)
        );
    }

    /**
     * 取消订单。只允许取消待处理/待支付订单。
     */
    public function Cancel(): array
    {
        $orderSn = (string)($this->request->orderSn ?? '');
        if ($orderSn === '') {
            error(['error' => '未选择要取消的记录']);
        }

        $order = TradeOrder::findByOrderSn($orderSn);
        if (!$order->orderSn || $order->orderPassport !== $this->request->getUser()->userpassport) {
            error(['error' => '订单记录不存在']);
        }
        if ((int)$order->orderStatus === 2) {
            error(['error' => '已支付订单不能取消']);
        }
        if ((int)$order->orderStatus === 99) {
            error(['error' => '订单已取消']);
        }

        $order->orderStatus = 99;
        $order->save();
        return ['msg' => '取消成功'];
    }

    /**
     * 获取订单列表
     */
    public function Data(): array
    {
        $query = TradeOrder::getQuery()->orderBy('ordercreatetime', 'DESC');
        $page = $this->request->page ?? 1;
        $limit = $this->request->limit ?? 20;
        $search = $this->request->search;
        $user = $this->request->getUser();
        $query->where('orderpassport', $user->userpassport);

        if ($search) {
            if ($search['keyword'] ?? false) {
                $query->where(function ($q) use ($search) {
                    $q->where('ordersn', 'like', '%' . $search['keyword'] . '%')
                        ->orWhere('ordertitle', 'like', '%' . $search['keyword'] . '%');
                });
            }
            if (isset($search['orderstatus']) && $search['orderstatus'] !== '') {
                $query->where('orderstatus', $search['orderstatus']);
            }
            if ($search['orderpaytype'] ?? false) {
                $query->where('orderpaytype', $search['orderpaytype']);
            }
            if ($search['range'] ?? false) {
                if ($search['range'][0] ?? false) {
                    $query->where('ordercreatetime', '>=', strtotime($search['range'][0]));
                }
                if ($search['range'][1] ?? false) {
                    $query->where('ordercreatetime', '<=', strtotime($search['range'][1]));
                }
            }
        }

        $data = $query->paginate($page, $limit);
        array_walk($data['data'], function (&$item) {
            $item['ordercreatetime'] = $item['ordercreatetime'] ? date('Y-m-d H:i:s', $item['ordercreatetime']) : '';
            $item['orderpaytime'] = $item['orderpaytime'] ? date('Y-m-d H:i:s', $item['orderpaytime']) : '';
            $item['orderfinishtime'] = $item['orderfinishtime'] ? date('Y-m-d H:i:s', $item['orderfinishtime']) : '';
        });
        return $data;
    }

    /**
     * 获取单个订单详情
     */
    public function Index(): array
    {
        $orderSn = (string)($this->request->orderSn ?? '');
        if ($orderSn === '') return [];

        $order = TradeOrder::findByOrderSn($orderSn);
        if (!$order->orderSn || $order->orderPassport !== $this->request->getUser()->userpassport) {
            error(['error' => '记录不存在']);
        }

        return [
            'order' => $order->getRaw(),
            'info' => [
                'wechatPay' => PayProvider::isEnabled('wechatpay'),
                'aliPay' => PayProvider::isEnabled('alipay'),
            ],
        ];
    }
}
