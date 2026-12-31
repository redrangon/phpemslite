<?php

namespace PHPEMS\Lib\Auth\Drivers;

use PHPEMS\Lib\Session\SessionProvider;

abstract class Driver
{
    protected const SESSION_ROTATE_INTERVAL = 30; // 30分钟
    /**
     * Redis 驱动里 authToken / salt 的 TTL（秒）。
     * 必须与 lib/Config/Site/Session.php 的 lifetime 对齐，否则会话还在、token 先过期，
     * 表现就是「每分钟被踢一次」。历史值 60（注释却写 2 小时）是纯 bug。
     */
    protected const SESSION_LIFETIME = 3600; // 1小时，与 Session 配置的 lifetime 一致
    protected const GRACE_PERIOD = 300; // 宽限期：旧 token 旋转后仍有效的秒数（需覆盖多标签页交替请求与轮换响应丢失的窗口，60 秒过短）

    /**
     * 绑定 sessionId → 用户 + authToken（由各驱动实现）。
     */
    abstract public function bind(string $sessionId, int $userId, string $authToken);

    /**
     * 读取 sessionId 对应的 authToken（由各驱动实现）。
     */
    abstract public function getAuthToken(string $sessionId): string;

    public function enforceRotation(): ?string
    {
        SessionProvider::start();

        $lastRotated = SessionProvider::get('_session_rotated_at', 0);
        $now = time();
        if ($now - $lastRotated > self::SESSION_ROTATE_INTERVAL) {
            /*
             * 刻意不换 sessionid，请勿恢复下面这行。
             *
             * Redis session 驱动没有并发锁（RedisSessionDriver::open() 直接 return true，
             * read 取 Redis、write 直接 setex），同一 sessionid 的并发请求是「各读各的、
             * 后写者胜」。一旦这里换 id，两个并发请求会各自 regenerate 出不同的新 id，
             * 后到的响应会把浏览器 cookie 改回那个已被销毁的旧 id，下一次请求 session
             * 直接不存在 —— auth_user_id 丢失，返回 401 auth.required，用户被迫重新登录。
             *
             * 凭证轮换的职责已由 authToken 承担（每 30 分钟换一次，放在 X-Auth-Token 头里）；
             * 防会话固定的那次 regenerateId 在登录时（Auth::login）已经做过，此处无需重复。
             *
             * 详见 doc/功能完整性测试报告.md 第 9.4 节。
             */
            //SessionProvider::regenerateId();
            SessionProvider::set('_session_rotated_at', $now);

            // 同步更新数据库中绑定（关键！）
            $userId = SessionProvider::get('auth_user_id');
            if ($userId) {
                $newSessionId = session_id();
                $newAuthToken = bin2hex(random_bytes(32));

                // 旋转前保存旧 token 到宽限 key（GRACE_PERIOD 秒内旧 token 仍有效）
                $oldAuthToken = $this->getAuthToken($newSessionId);
                if ($oldAuthToken && $oldAuthToken !== $newAuthToken) {
                    $this->saveGraceToken($newSessionId, $oldAuthToken);
                }

                // 重新绑定新 Session ID + 新 authToken
                $this->bind($newSessionId, $userId, $newAuthToken);

                return $newAuthToken; // 返回新 Token
            }
        }
        return null;
    }

    /**
     * 获取宽限期内旧 AuthToken（公开入口）
     */
    public function getGraceAuthToken(string $sessionId): string
    {
        return $this->fetchGraceToken($sessionId);
    }

    /**
     * 保存旧 token 到宽限存储（由各驱动实现）
     */
    abstract protected function saveGraceToken(string $sessionId, string $oldToken): void;

    /**
     * 从宽限存储读取旧 token（由各驱动实现）
     */
    abstract protected function fetchGraceToken(string $sessionId): string;
}