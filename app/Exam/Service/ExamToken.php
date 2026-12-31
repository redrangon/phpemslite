<?php

namespace PHPEMS\App\Exam\Service;

/**
 * 答题会话 token 的唯一算法来源。
 *
 * 会话 token 不是密码，但它是「会话 + 当前登录盐」的凭证：前端只透传 sessionId，
 * 服务端重算比对，失配即拒绝落库。用 md5 做凭证已经不合适（长度不足、无密钥、
 * 与「摘要」语义混淆），统一改为带盐的 HMAC-SHA256。
 *
 * 存量兼容：改造前写入库的是 md5(sessionId-salt)（32 位 hex），改造后是 64 位 hex。
 * 已经开考、正在答题的会话不能被强制中断，所以校验一律走 matches()：
 * 先按 HMAC 比，失配再按旧算法比；只要旧值命中就算通过，下次写库自然升级成新值。
 * 迁移完成后（表里不再有 32 位 token）可以把 legacy() 与 matches() 里的回退删掉。
 */
final class ExamToken
{
    /** HMAC 摘要算法：sha256 → 64 位 hex，列宽 varchar(64) */
    public const ALGO = 'sha256';

    /**
     * 生成会话 token（新算法）。
     */
    public static function make(string $sessionId, string $salt): string
    {
        if ($sessionId === '' || $salt === '') {
            throw new \InvalidArgumentException('会话参数无效');
        }
        return hash_hmac(self::ALGO, $sessionId, $salt);
    }

    /**
     * 旧算法：md5(sessionId . '-' . salt)，仅用于存量会话兼容，不要在新代码里调用。
     */
    public static function legacy(string $sessionId, string $salt): string
    {
        return md5($sessionId . '-' . $salt);
    }

    /**
     * 校验会话 token：新算法优先，命中旧算法也认（存量会话不中断）。
     */
    public static function matches(?string $stored, string $sessionId, string $salt): bool
    {
        if ($stored === null || $stored === '' || $sessionId === '' || $salt === '') {
            return false;
        }
        $current = self::make($sessionId, $salt);
        if (hash_equals($current, $stored)) {
            return true;
        }
        return hash_equals(self::legacy($sessionId, $salt), $stored);
    }

    /**
     * 存量值是否还是旧算法产物（写回时用来判断要不要升级）。
     */
    public static function isLegacy(?string $stored, string $sessionId, string $salt): bool
    {
        if ($stored === null || $stored === '' || $sessionId === '' || $salt === '') {
            return false;
        }
        return hash_equals(self::legacy($sessionId, $salt), $stored)
            && !hash_equals(self::make($sessionId, $salt), $stored);
    }
}
