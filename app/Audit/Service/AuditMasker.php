<?php

namespace PHPEMS\App\Audit\Service;

/**
 * 审计 detail 脱敏。
 *
 * 只记录“发生了什么”，不记录密码、Token、完整身份证、手机号、地址。
 */
final class AuditMasker
{
    private const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'pwd',
        'userpassword',
        'token',
        'auth_token',
        'csrf',
        'xsrf',
        'secret',
        'apikey',
        'api_key',
        'privatekey',
        'private_key',
        'authorization',
        'cookie',
        'mpassport',
        'mphone',
        'maddress',
        'memail',
        'phone',
        'mobile',
        'idcard',
        'email',
    ];

    /**
     * @param mixed $detail
     */
    public static function detail(mixed $detail, int $maxLength = 4096): string
    {
        if (is_string($detail)) {
            $decoded = json_decode($detail, true);
            $detail = is_array($decoded) ? $decoded : ['text' => $detail];
        }

        $masked = self::maskValue($detail, '');
        $json = json_encode($masked, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $json = '{}';
        }

        if (mb_strlen($json) > $maxLength) {
            $json = mb_substr($json, 0, $maxLength) . '...';
        }

        return $json;
    }

    private static function maskValue(mixed $value, string $key): mixed
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $item) {
                $childKey = is_string($k) ? $k : (string)$k;
                $out[$k] = self::maskValue($item, $childKey);
            }
            return $out;
        }

        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return $value;
        }

        $text = (string)$value;
        $lowerKey = strtolower($key);

        if (self::isSensitiveKey($lowerKey)) {
            return self::maskByKey($lowerKey, $text);
        }

        return $text;
    }

    private static function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }
        return false;
    }

    private static function maskByKey(string $key, string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (str_contains($key, 'passport') || str_contains($key, 'idcard')) {
            return self::maskId($value);
        }

        if (str_contains($key, 'phone') || str_contains($key, 'mobile')) {
            return self::maskPhone($value);
        }

        if (str_contains($key, 'email') || str_contains($key, 'memail')) {
            return self::maskEmail($value);
        }

        if (str_contains($key, 'address') || str_contains($key, 'maddress')) {
            return mb_substr($value, 0, 6) . '***';
        }

        return '[redacted]';
    }

    private static function maskId(string $value): string
    {
        $length = mb_strlen($value);
        if ($length <= 8) {
            return '[redacted]';
        }
        return mb_substr($value, 0, 4) . str_repeat('*', max(1, $length - 8)) . mb_substr($value, -4);
    }

    private static function maskPhone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        if (strlen($digits) < 7) {
            return '[redacted]';
        }
        return substr($digits, 0, 3) . '****' . substr($digits, -4);
    }

    private static function maskEmail(string $value): string
    {
        if (!str_contains($value, '@')) {
            return '[redacted]';
        }
        [$name, $domain] = explode('@', $value, 2);
        $name = mb_substr($name, 0, 2);
        return $name . '***@' . $domain;
    }
}
