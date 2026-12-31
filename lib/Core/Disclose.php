<?php

namespace PHPEMS\Lib\Core;

use PHPEMS\Lib\Auth\Auth;
use PHPEMS\Lib\Config\Site\License;
use PHPEMS\Lib\Config\Site\Site;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Http\Cookie;
use PHPEMS\Lib\Rules\ApiException;
use PHPEMS\Lib\Utils\Crypto\WasmCrypto;
use Throwable;

/**
 * 统一输出出口（Error Protocol v1）。
 *
 * 规则：
 * - 正常数组：code=200 原样输出；非 200 归一为 HTTP 语义码（300→400 / 301→401 / PDO→500）
 *   并同步设置 HTTP 状态码；
 * - 异常：归一状态码 + 文案脱敏，接口出 JSON、页面交 ErrorPage；
 * - 5xx 带 requestId，详情只进 storage/logs/error.log；
 * - token 轮换信息必须随响应下发，否则前端会丢 token。
 */
class Disclose
{
    /**
     * 响应体加密的尺寸上限（字节）。
     * 超过就不加密：Base64 会膨胀约 33%，答题页/课程 AST 这类大响应得不偿失。
     */
    private const ENCRYPT_MAX_BYTES = 524288;

    private static ?WasmCrypto $wasm = null;

    public static function export(mixed $result): void
    {
        if ($result instanceof Throwable) {
            self::discloseException($result);
            return;
        }

        if (self::isJson()) {
            self::discloseJson($result);
            return;
        }

        self::discloseTpl($result);
    }

    private static function isJson(): bool
    {
        try {
            return DI(Site::class)->responseType === 'json';
        } catch (Throwable) {
            return true;
        }
    }

    /**
     * 异常出口：接口出 JSON，页面出错误页或跳登录。
     */
    private static function discloseException(Throwable $e): void
    {
        $status = ErrorPage::normalizeCode($e->getCode(), $e);
        $message = ErrorPage::messageOf($e);
        $requestId = $status >= 500 ? ErrorPage::requestId() : '';

        ErrorPage::log($e, $status, $requestId);

        $token = self::rotateToken();

        if ($status === 401 && !self::isJson()) {
            header('Location: ' . self::loginUrl(), true, 302);
            exit;
        }

        if (self::isJson()) {
            $payload = [
                'code' => $status,
                'error' => $message,
                'data' => null,
            ];

            if ($e instanceof ApiException) {
                if ($e->getErrcode() !== '') {
                    $payload['errcode'] = $e->getErrcode();
                }
                if ($e->getData() !== null) {
                    $payload['data'] = $e->getData();
                }
            }
            if ($requestId !== '') {
                $payload['requestId'] = $requestId;
            }
            if ($token) {
                $payload['token'] = $token;
            }

            self::sendJson($payload, $status);
            return;
        }

        ErrorPage::render($status, [
            'message' => $message,
            'requestId' => $requestId,
            'exception' => $e,
            'public' => $status < 500,
            'forceHtml' => true,
        ]);
    }

    private static function discloseJson(mixed $result): void
    {
        $token = self::rotateToken();

        if (!is_array($result)) {
            $result = ['code' => 200, 'data' => $result];
        }

        $code = (int) ($result['code'] ?? 200);

        if ($code !== 200) {
            $status = ErrorPage::normalizeCode($code);
            $result['code'] = $status;

            if (!isset($result['error']) || $result['error'] === '') {
                $result['error'] = (string) ($result['msg'] ?? '请求失败');
            }
            if (!array_key_exists('data', $result)) {
                $result['data'] = null;
            }
            if ($status >= 500 && !isset($result['requestId'])) {
                $result['requestId'] = ErrorPage::requestId();
            }
            if ($token) {
                $result['token'] = $token;
            }

            self::sendJson($result, $status);
            return;
        }

        if ($token) {
            $result['token'] = $token;
        }

        self::sendJson($result, 200);
    }

    /**
     * 模板输出；没有 tpl 结果时按错误码处理或回退 JSON。
     */
    private static function discloseTpl(mixed $result): void
    {
        if (is_array($result) && !empty($result['tpl'])) {
            DI('tpl.default')->render($result['tpl'], $result['data'] ?? []);
            return;
        }

        if (is_string($result)) {
            echo $result;
            return;
        }

        if (is_array($result)) {
            $code = (int) ($result['code'] ?? 0);
            if ($code !== 0 && $code !== 200) {
                $status = ErrorPage::normalizeCode($code);
                if ($status === 401) {
                    header('Location: ' . self::loginUrl(), true, 302);
                    exit;
                }
                ErrorPage::render($status, [
                    'message' => (string) ($result['error'] ?? $result['msg'] ?? ''),
                    'public' => $status < 500,
                    'forceHtml' => true,
                ]);
                return;
            }
        }

        self::sendJson($result, 200);
    }

    private static function sendJson(mixed $payload, int $status): void
    {
        // 响应体加密（单向回程加密）：只包 data，code/error/errcode/requestId/token 一律留明文
        $payload = self::encryptPayload($payload);

        if (!headers_sent()) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            if ($status >= 400) {
                http_response_code($status);
            }
        }

        Cookie::sendQueuedCookies();

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * 把 data 换成 wasm 密文，让前端用 {data,keyId} 信封还原。
     *
     * 规则（任何一条不满足都原样返回明文，绝不因加密失败影响业务）：
     * 1. 仅当本次请求本身是 wasm 密文进来的（谁密文进来就密文回去）；
     * 2. 商业版且 License::wasmEnabled + responseEncrypt 均为真；
     * 3. data 必须是**非空数组**——null（错误响应）、标量、空列表都不加密；
     * 4. 序列化后不超过 ENCRYPT_MAX_BYTES；
     * 5. 加密过程任何 Throwable 都退回明文。
     */
    private static function encryptPayload(mixed $payload): mixed
    {
        try {
            if (!is_array($payload) || !array_key_exists('data', $payload)) {
                return $payload;
            }

            $data = $payload['data'];
            if (!is_array($data) || $data === []) {
                return $payload;
            }

            if (!self::shouldEncryptResponse()) {
                return $payload;
            }

            $plain = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($plain === false || strlen($plain) > self::ENCRYPT_MAX_BYTES) {
                return $payload;
            }

            $keyId = random_int(0, 99);
            $payload['data'] = self::wasm()->encrypt($plain, $keyId);
            $payload['keyId'] = $keyId;

            return $payload;
        } catch (Throwable) {
            return $payload;
        }
    }

    /**
     * 是否该加密本次响应：请求是 wasm 进来的 + 商业版开关都开着。
     */
    private static function shouldEncryptResponse(): bool
    {
        try {
            $request = DI(RequestInterface::class);
            if (($request->getStore('crypto') ?? '') !== 'wasm') {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        try {
            if (!class_exists(License::class)) {
                return false;
            }
            $config = (new License())->getRaw();

            return !empty($config['wasmEnabled']) && !empty($config['responseEncrypt']);
        } catch (Throwable) {
            return false;
        }
    }

    private static function wasm(): WasmCrypto
    {
        return self::$wasm ??= new WasmCrypto();
    }

    /**
     * token 轮换：返回新 token（可能为 null），并把新 session cookie 入队。
     */
    private static function rotateToken(): ?string
    {
        try {
            $token = Auth::enforceRotation();
            if ($token) {
                Cookie::queue(session_name(), session_id(), 60);
                return $token;
            }
        } catch (Throwable) {
            // 轮换失败不影响本次响应
        }

        return null;
    }

    /**
     * 页面请求的登录地址（Hash 路由）。
     * 按 UA 粗判设备：移动端跳 /#/mobile/auth/login，桌面端跳 /#/desktop/home/auth/login。
     * 前端真正的设备判定是触屏（device.js），服务端拿不到，只能按 UA 尽力而为。
     */
    private static function loginUrl(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(str_replace('/index.php', '', $script), '/');
        $hash = self::isMobileRequest() ? '/#/mobile/auth/login' : '/#/desktop/home/auth/login';

        return ($dir === '' ? '' : $dir) . $hash;
    }

    /**
     * 按 UA 粗判是否移动端。
     */
    private static function isMobileRequest(): bool
    {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

        return $ua !== '' && preg_match('/Mobile|Android|iPhone|iPod|HarmonyOS|MicroMessenger/i', $ua) === 1;
    }
}