<?php

namespace PHPEMS\App\Demo\Service;

use PHPEMS\Lib\DI\DI;
use PHPEMS\Lib\Plugin\Hook\Hook;
use PHPEMS\Lib\Plugin\Hook\HookManager;
use Throwable;

/**
 * 示例插件的 Hook 注册类。
 *
 * 插件启用时，HookProvider 会调用本类的静态 register()；
 * 停用时整个类不会被加载，所以这里不需要任何"是否启用"判断。
 */
final class Hooks
{
    public static function register(HookManager $manager): void
    {
        // action：登录成功后写一行演示日志
        $manager->addAction('auth.login.success', [self::class, 'onLoginSuccess'], 20, 2, 'demo');

        // filter：在示例首页输出里追加一段文本，演示"可改数据"的能力
        $manager->addFilter('demo.greeting', [self::class, 'greetingFilter'], 10, 1, 'demo');

        // action：启动完成后记录一次
        $manager->addAction('core.boot.after', [self::class, 'onBooted'], 50, 1, 'demo');
    }

    public static function onLoginSuccess($user, $token = null): void
    {
        self::log('login.success', [
            'userid' => $user->userid ?? null,
            'username' => $user->username ?? null,
        ]);
    }

    public static function greetingFilter(string $text): string
    {
        return $text . '（来自 demo 插件的 filter）';
    }

    public static function onBooted(): void
    {
        // 仅在需要排查时开启，避免每次请求都写日志
        // self::log('boot.after', []);
    }

    private static function log(string $event, array $context = []): void
    {
        try {
            $line = sprintf(
                "%s | %s | %s\n",
                date('Y-m-d H:i:s'),
                $event,
                json_encode($context, JSON_UNESCAPED_UNICODE)
            );
            @file_put_contents(PEPATH . '/storage/logs/plugin.log', $line, FILE_APPEND);
        } catch (Throwable) {
            // 演示插件不影响主流程
        }
    }
}