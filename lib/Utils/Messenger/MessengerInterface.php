<?php

namespace PHPEMS\Lib\Utils\Messenger;



interface MessengerInterface
{
    /**
     * 发送消息。失败直接抛 ApiException（Error Protocol v1），不要靠返回值传错误对象。
     */
    static function sendMessage(string $to, array $message): bool;
}