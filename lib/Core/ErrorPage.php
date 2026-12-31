<?php

namespace PHPEMS\Lib\Core;

use ErrorException;
use PDOException;
use PHPEMS\Lib\Config\Site\Site;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\ApiException;
use Throwable;

/**
 * 兜底错误出口（phpemsvue 精简版）。
 *
 * 职责边界：
 * - 前端（Vue）负责所有用户可见的错误界面：路由 404、401 跳登录、403/5xx 错误页；
 * - 本类只兜「前端还没加载起来」的场景：后端路由未命中、致命错误、SPA 外壳无法渲染，
 *   以及接口请求的 JSON 错误响应。
 *
 * 设计约束：
 * 1. HTML 一律内联字符串，不依赖 Tpl / Style / ModuleConfig / basePath；
 * 2. 自身出错时降级为极简输出，绝不递归；
 * 3. 5xx 对外脱敏，详情只进 storage/logs/error.log，并带 requestId 供用户报障。
 */
class ErrorPage
{
    /** 状态码 => 页面文案 */
    private const META = [
        400 => ['title' => '操作没有完成', 'summary' => '这次请求没有生效，请返回上一页后重试。'],
        401 => ['title' => '登录状态已失效', 'summary' => '请重新登录后再继续操作。'],
        403 => ['title' => '没有访问权限', 'summary' => '这个页面只对具备权限的账号开放，如需开通请联系管理员。'],
        404 => ['title' => '页面走丢了', 'summary' => '你访问的页面不存在，或者已经被移动到别处。'],
        405 => ['title' => '请求方式不被支持', 'summary' => '该地址不接受当前的请求方式。'],
        409 => ['title' => '操作发生冲突', 'summary' => '当前状态不允许这个操作，请刷新后重试。'],
        422 => ['title' => '内容校验未通过', 'summary' => '提交的内容不符合要求，请检查后重试。'],
        429 => ['title' => '操作过于频繁', 'summary' => '请求太快了，请稍后再试。'],
        500 => ['title' => '服务暂时不可用', 'summary' => '服务器开小差了，请稍后再试。'],
    ];

    /** 旧业务码 => 新状态码（兼容改造前的调用方） */
    private const LEGACY = [
        300 => 400,
        301 => 401,
        302 => 401,
        310 => 401,
        311 => 401,
    ];

    /**
     * 把任意业务码 / 异常码归一成 400/401/403/404/405/409/422/429/500。
     */
    public static function normalizeCode(mixed $code, ?Throwable $e = null): int
    {
        if ($e instanceof PDOException) {
            return 500;
        }

        // ApiException 自带语义码，按自身 status 直通（防止将来新增码被误判成 500）
        if ($e instanceof ApiException) {
            $status = $e->getStatus();

            return isset(self::META[$status]) ? $status : 500;
        }

        $code = (int) $code;
        if (isset(self::META[$code])) {
            return $code;
        }
        if (isset(self::LEGACY[$code])) {
            return self::LEGACY[$code];
        }
        if ($code >= 500 && $code < 600) {
            return 500;
        }

        return 500;
    }

    /**
     * 异常对外展示的文案：5xx 一律脱敏，4xx 保留业务提示。
     */
    public static function messageOf(Throwable $e): string
    {
        if ($e instanceof PDOException) {
            return '数据库执行失败，请稍后再试';
        }

        $status = self::normalizeCode($e->getCode(), $e);
        $message = trim($e->getMessage());

        if ($status === 500) {
            return self::debug() && $message !== '' ? $message : '服务器处理失败，请稍后再试';
        }

        return $message !== '' ? $message : (self::META[$status]['summary'] ?? '请求失败');
    }

    /**
     * 请求追踪号，5xx 必带，与日志首行同值。
     */
    public static function requestId(): string
    {
        try {
            $random = bin2hex(random_bytes(4));
        } catch (Throwable) {
            $random = substr((string) mt_rand(), 0, 8);
        }

        return date('Ymd-His') . '-' . substr($random, 0, 6);
    }

    /**
     * 当前请求是否要 JSON（接口/AJAX），否则按页面处理。
     */
    public static function wantsJson(): bool
    {
        $xrw = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        if ($xrw === 'jsonhttprequest' || $xrw === 'xmlhttprequest') {
            return true;
        }

        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        return !in_array($method, ['GET', 'HEAD'], true);
    }

    /**
     * 渲染错误输出（JSON 或极简 HTML，由请求头判定）。
     *
     * @param int   $status  400/401/403/404/405/409/422/429/500
     * @param array $options message 提示文案；requestId 指定追踪号；public 5xx 允许展示 message；forceHtml 强制 HTML
     */
    public static function render(int $status, array $options = []): void
    {
        $status = self::normalizeCode($status, $options['exception'] ?? null);
        $message = trim((string) ($options['message'] ?? ''));
        if ($status >= 500 && empty($options['public'])) {
            $message = '';
        }
        $requestId = $status >= 500 ? (string) ($options['requestId'] ?? self::requestId()) : '';

        if (headers_sent()) {
            self::outputPlain($status);
            exit;
        }

        try {
            if (empty($options['forceHtml']) && self::wantsJson()) {
                self::outputJson($status, $message, $requestId);
                exit;
            }

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            if ($status === 404 || $status === 403) {
                header('X-Robots-Tag: noindex');
            }
            echo self::html($status, $message, $requestId);
        } catch (Throwable $e) {
            self::log($e, $status);
            self::outputPlain($status);
        }

        exit;
    }

    /**
     * 注册未捕获异常与致命错误兜底（CLI 下跳过）。
     */
    public static function registerHandlers(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        set_exception_handler(static function (Throwable $e): void {
            $status = self::normalizeCode($e->getCode(), $e);
            $requestId = $status >= 500 ? self::requestId() : '';
            self::log($e, $status, $requestId);
            try {
                self::render($status, ['message' => self::messageOf($e), 'requestId' => $requestId]);
            } catch (Throwable $inner) {
                self::log($inner, 500, $requestId);
                self::outputPlain(500);
            }
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if (!$error) {
                return;
            }
            $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_RECOVERABLE_ERROR];
            if (!in_array($error['type'], $fatal, true)) {
                return;
            }

            $e = new ErrorException(
                (string) $error['message'],
                0,
                (int) $error['type'],
                (string) $error['file'],
                (int) $error['line']
            );
            self::log($e, 500);
            try {
                self::render(500);
            } catch (Throwable $inner) {
                self::outputPlain(500);
            }
        });
    }

    /**
     * 写错误日志：一行事件 + （5xx）堆栈。
     */
    public static function log(Throwable $e, int $status = 500, string $requestId = ''): void
    {
        // 4xx 属于预期内的业务拒绝，默认不落盘，避免登录失效等场景刷爆日志
        if ($status < 500 && !self::debug()) {
            return;
        }

        try {
            $path = (string) Site::getConfig('errorLogPath');
            if ($path === '') {
                $path = PEPATH . '/storage/logs/error.log';
            }
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }

            $route = '';
            try {
                $route = implode('/', (array) DI(RequestInterface::class)->getRoute());
            } catch (Throwable) {
                $route = (string) ($_SERVER['PATH_INFO'] ?? '');
            }

            $line = implode(' | ', [
                date('Y-m-d H:i:s'),
                $requestId !== '' ? $requestId : '-',
                $status,
                strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'CLI')),
                $route !== '' ? $route : '-',
                $e->getMessage(),
            ]) . "\n";

            if ($status >= 500) {
                $line .= $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n";
            }

            @file_put_contents($path, $line . "\n", FILE_APPEND);
        } catch (Throwable) {
            // 日志失败不影响兜底输出
        }
    }

    // ============================================
    // 内部实现
    // ============================================

    private static function outputJson(int $status, string $message, string $requestId): void
    {
        $meta = self::META[$status] ?? self::META[500];

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $payload = [
            'code' => $status,
            'error' => $message !== '' ? $message : $meta['summary'],
            'data' => null,
        ];
        if ($status >= 500 && $requestId !== '') {
            $payload['requestId'] = $requestId;
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * 最后一道兜底：纯内联 HTML，不依赖模板、样式和配置。
     */
    private static function outputPlain(int $status): void
    {
        $status = self::normalizeCode($status);
        $meta = self::META[$status] ?? self::META[500];

        if (!headers_sent()) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store');
        }

        echo self::html($status, '', '');
    }

    /**
     * 兜底 HTML：只在「前端没加载起来 / 后端路由未命中」时出现。
     *
     * 刻意保持极简与零依赖：内联样式、无外链、无 JS、无图片。
     * 视觉上与前端 Error.vue 的卡片保持一致（白卡 + 圆角 + 大号状态码），
     * 但只承载 META 里的 title/summary，不渲染前端那份"你可以试试"建议 ——
     * 那部分文案放在前端组件内，扩到后端会让 META 的逐字比对测试同步受累。
     * 5xx 用警示色区分，让用户一眼看出"不是自己操作错了"。
     */
    private static function html(int $status, string $message, string $requestId): string
    {
        $meta = self::META[$status] ?? self::META[500];
        $title = self::escape($status . ' ' . $meta['title']);
        $heading = self::escape($meta['title']);
        $summary = self::escape($meta['summary']);
        $accent = $status >= 500 ? '#b45309' : '#02756e';
        $detail = $message !== '' && $message !== $meta['summary']
            ? '<p style="font-size:14px;color:#4b5563;margin:10px 0 0;line-height:1.7">' . self::escape($message) . '</p>'
            : '';
        $trace = $requestId !== ''
            ? '<p style="font-size:12px;color:#9ca3af;margin:16px 0 0">错误编号 ' . self::escape($requestId)
                . '，反馈问题时请提供该编号</p>'
            : '';
        $home = self::escape(self::homeUrl());

        return '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex">'
            . '<title>' . $title . '</title></head>'
            . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
            . 'padding:24px;box-sizing:border-box;background:#f0f2f5;color:#1f2937;'
            . 'font-family:system-ui,-apple-system,\'Microsoft YaHei\',sans-serif">'
            . '<div style="width:100%;max-width:520px;padding:40px 36px;background:#fff;border-radius:12px;'
            . 'box-shadow:0 2px 12px rgba(0,0,0,.06);text-align:center;box-sizing:border-box">'
            . '<p style="font-size:44px;font-weight:700;line-height:1;margin:0;color:' . $accent . '">' . $status . '</p>'
            . '<p style="font-size:20px;font-weight:600;margin:16px 0 0">' . $heading . '</p>'
            . '<p style="font-size:14px;color:#6b7280;margin:10px 0 0;line-height:1.7">' . $summary . '</p>'
            . $detail
            . $trace
            . '<p style="margin:26px 0 0"><a href="' . $home . '" style="display:inline-flex;align-items:center;'
            . 'justify-content:center;height:40px;padding:0 22px;border-radius:6px;background:' . $accent
            . ';color:#fff;font-size:14px;text-decoration:none">返回首页</a></p>'
            . '</div></body></html>';
    }

    /**
     * SPA 首页地址：相对入口脚本目录 + Hash 根。
     */
    private static function homeUrl(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(str_replace('/index.php', '', $script), '/');

        return ($dir === '' ? '' : $dir) . '/#/';
    }

    private static function debug(): bool
    {
        $flag = null;
        try {
            $flag = Site::getConfig('debug');
        } catch (Throwable) {
            $flag = null;
        }
        if ($flag === null) {
            $flag = getenv('PE_DEBUG');
        }

        return $flag === true || $flag === 1 || $flag === '1' || $flag === 'true' || $flag === 'on';
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}