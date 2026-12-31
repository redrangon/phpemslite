<?php

namespace PHPEMS\Lib\Utils\Pay;

use Exception;
use WeChatPay\Formatter;

/**
 * 微信支付回调报文校验与解密。
 *
 * 签名验签和 AES-GCM 解密通过回调注入，便于单独验证请求头、事件和业务字段。
 */
final class WechatNotifyService
{
    /**
     * @param array{signature?:string,timestamp?:string,nonce?:string,serial?:string} $headers
     * @param callable(string,string):bool $verify
     * @param callable(string,string,string):string $decrypt
     * @return array{out_trade_no:string,trade_no:string,trade_state:string,paid_amount:int,success_time:string}
     */
    public static function parse(
        array $headers,
        string $body,
        string $platformSerial,
        callable $verify,
        callable $decrypt,
        ?int $now = null
    ): array {
        $signature = (string)($headers['signature'] ?? '');
        $timestamp = (string)($headers['timestamp'] ?? '');
        $nonce = (string)($headers['nonce'] ?? '');
        $serial = (string)($headers['serial'] ?? '');

        if ($signature === '' || $timestamp === '' || $nonce === '' || $serial === '') {
            throw new Exception('微信回调缺少签名请求头');
        }
        if (abs(($now ?? time()) - (int)$timestamp) > 300) {
            throw new Exception('微信回调时间戳超出允许范围');
        }
        if (!hash_equals($platformSerial, $serial)) {
            throw new Exception('微信回调平台证书序列号不匹配');
        }

        $message = Formatter::joinedByLineFeed($timestamp, $nonce, $body);
        if (!$verify($message, $signature)) {
            throw new Exception('微信回调验签失败');
        }

        $bodyArray = json_decode($body, true);
        if (!is_array($bodyArray)) {
            throw new Exception('微信回调报文格式错误');
        }
        if (($bodyArray['event_type'] ?? '') !== 'TRANSACTION.SUCCESS') {
            throw new Exception('微信回调事件不是支付成功');
        }

        $resource = $bodyArray['resource'] ?? [];
        if (!is_array($resource) || empty($resource['ciphertext']) || empty($resource['nonce'])) {
            throw new Exception('微信回调缺少加密资源');
        }

        $plaintext = $decrypt(
            (string)$resource['ciphertext'],
            (string)$resource['nonce'],
            (string)($resource['associated_data'] ?? '')
        );
        $result = json_decode($plaintext, true);
        if (!is_array($result) || empty($result['out_trade_no']) || empty($result['transaction_id'])) {
            throw new Exception('微信回调数据不完整');
        }
        if (($result['trade_state'] ?? '') !== 'SUCCESS') {
            throw new Exception('微信交易状态不是 SUCCESS');
        }

        return [
            'out_trade_no' => (string)$result['out_trade_no'],
            'trade_no' => (string)$result['transaction_id'],
            'trade_state' => (string)$result['trade_state'],
            'paid_amount' => (int)($result['amount']['total'] ?? 0),
            'success_time' => (string)($result['success_time'] ?? ''),
        ];
    }
}
