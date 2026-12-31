<?php

namespace PHPEMS\Lib\Auth\Drivers;

interface DriverInterface
{
    public function forget(string $sessionId, int $userId);
    public function bind(string $sessionId, int $userId, string $authToken);
    public function getAuthToken(string $sessionId): string;
    public function getGraceAuthToken(string $sessionId): string;
    public function enforceRotation();

    /**
     * 该用户是否已经有一个「别的会话」在用（用于登录时提示已踢下线其他设备）。
     */
    public function hasOtherSession(int $userId, string $sessionId): bool;
}