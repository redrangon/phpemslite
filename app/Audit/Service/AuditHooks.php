<?php

namespace PHPEMS\App\Audit\Service;

use PHPEMS\App\Audit\Service\Model\AuditChain;
use PHPEMS\App\Audit\Service\Model\AuditLog;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Plugin\Hook\HookManager;
use Throwable;

/**
 * 审计采集钩子。
 *
 * 业务层只需少量标准事件，其他由路由、认证、模型钩子统一兜底。
 */
final class AuditHooks
{
    public static function register(HookManager $manager): void
    {
        $manager->addAction('router.action.before', [self::class, 'onBefore'], 10, 3, 'audit');
        $manager->addAction('router.action.after', [self::class, 'onAfter'], 10, 4, 'audit');
        $manager->addAction('router.exception', [self::class, 'onException'], 10, 3, 'audit');
        $manager->addAction('auth.after_user', [self::class, 'onUser'], 10, 1, 'audit');
        $manager->addAction('auth.login.success', [self::class, 'onLoginSuccess'], 10, 1, 'audit');
        $manager->addAction('auth.login.failed', [self::class, 'onLoginFailed'], 10, 1, 'audit');
        $manager->addAction('auth.logout', [self::class, 'onLogout'], 10, 1, 'audit');
        $manager->addAction('auth.denied', [self::class, 'onDenied'], 10, 2, 'audit');
        $manager->addAction('model.save.after', [self::class, 'onModelSave'], 10, 3, 'audit');
        $manager->addAction('model.delete.after', [self::class, 'onModelDelete'], 10, 2, 'audit');
        $manager->addAction('audit.event', [self::class, 'onAuditEvent'], 10, 1, 'audit');
    }

    public static function onBefore(string $class, string $action, array $route): void
    {
        AuditService::begin($class, $action, $route);
    }

    public static function onAfter(mixed $result, string $class, string $action, array $route): void
    {
        AuditService::finish($result);
    }

    public static function onException(Throwable $e, string $class, array $route): void
    {
        AuditService::fail($e, $class, $route);
    }

    public static function onUser(User $user): void
    {
        if (!AuditService::enabled()) {
            return;
        }

        AuditContext::setUser($user);
    }

    public static function onLoginSuccess(User $user): void
    {
        if (!AuditService::enabled()) {
            return;
        }

        AuditContext::setUser($user);
        $raw = $user->getRaw();
        AuditService::record([
            'module' => 'user',
            'action' => 'auth.login.success',
            'target_type' => 'user',
            'target_id' => (int)($raw['userid'] ?? 0),
            'result' => 'success',
            'risk' => 'medium',
            'detail' => ['username' => (string)($raw['username'] ?? '')],
        ]);
    }

    public static function onLoginFailed(mixed $payload): void
    {
        if (!AuditService::enabled()) {
            return;
        }

        $payload = is_array($payload) ? $payload : ['username' => (string)$payload, 'reason' => '登录失败'];
        AuditService::record([
            'module' => 'user',
            'action' => 'auth.login.failed',
            'target_type' => 'user',
            'target_id' => (string)($payload['username'] ?? ''),
            'result' => 'failure',
            'risk' => 'high',
            'detail' => [
                'username' => (string)($payload['username'] ?? ''),
                'reason' => mb_substr((string)($payload['reason'] ?? '登录失败'), 0, 200),
            ],
        ]);
    }

    public static function onLogout(mixed $userid): void
    {
        if (!AuditService::enabled()) {
            return;
        }

        $id = is_array($userid) ? (int)($userid['userid'] ?? 0) : (int)$userid;
        AuditService::record([
            'module' => 'user',
            'action' => 'auth.logout',
            'target_type' => 'user',
            'target_id' => $id,
            'result' => 'success',
            'risk' => 'low',
        ]);
    }

    public static function onDenied(mixed $user, string $scope): void
    {
        if (!AuditService::enabled()) {
            return;
        }

        $userid = 0;
        $username = '';
        if ($user instanceof User) {
            $raw = $user->getRaw();
            $userid = (int)($raw['userid'] ?? 0);
            $username = (string)($raw['username'] ?? '');
        }

        AuditService::record([
            'module' => 'user',
            'action' => 'auth.denied',
            'target_type' => 'permission',
            'target_id' => $scope,
            'userid' => $userid,
            'username' => $username,
            'result' => 'denied',
            'risk' => 'high',
            'detail' => ['scope' => $scope],
        ]);
    }

    public static function onModelSave(mixed $model, bool $result, bool $isUpdate): void
    {
        if (!AuditService::enabled() || AuditService::isWriting()) {
            return;
        }

        if ($model instanceof AuditLog || $model instanceof AuditChain) {
            return;
        }

        $table = self::modelTable($model);
        if ($table === '' || !self::modelEnabled($table)) {
            return;
        }

        $key = self::modelKey($model);
        $raw = self::modelRaw($model);
        $module = self::moduleOfTable($table);
        $action = $module . '.' . ($isUpdate ? 'update' : 'create');

        AuditService::record([
            'module' => $module,
            'action' => $action,
            'target_type' => $table,
            'target_id' => $key,
            'result' => $result ? 'success' : 'failure',
            'risk' => self::riskOfTable($table),
            'detail' => [
                'table' => $table,
                'fields' => array_keys($raw),
                'operation' => $isUpdate ? 'update' : 'create',
            ],
        ]);
    }

    public static function onModelDelete(mixed $model, bool $result): void
    {
        if (!AuditService::enabled() || AuditService::isWriting()) {
            return;
        }

        if ($model instanceof AuditLog || $model instanceof AuditChain) {
            return;
        }

        $table = self::modelTable($model);
        if ($table === '' || !self::modelEnabled($table)) {
            return;
        }

        AuditService::record([
            'module' => self::moduleOfTable($table),
            'action' => self::moduleOfTable($table) . '.delete',
            'target_type' => $table,
            'target_id' => self::modelKey($model),
            'result' => $result ? 'success' : 'failure',
            'risk' => self::riskOfTable($table),
            'detail' => ['table' => $table, 'operation' => 'delete'],
        ]);
    }

    public static function onAuditEvent(mixed $event): void
    {
        if (!AuditService::enabled() || !is_array($event)) {
            return;
        }

        AuditService::record($event);
    }

    private static function modelTable(mixed $model): string
    {
        if (!is_object($model) || !method_exists($model, 'getTableName')) {
            return '';
        }

        try {
            $class = get_class($model);
            if (!is_callable([$class, 'getTableName'])) {
                return '';
            }
            return (string)call_user_func([$class, 'getTableName']);
        } catch (Throwable) {
            return '';
        }
    }

    private static function modelKey(mixed $model): string
    {
        if (!is_object($model) || !method_exists($model, 'getKeyName')) {
            return '';
        }

        try {
            $key = (string)$model->getKeyName();
            $raw = self::modelRaw($model);
            return (string)($raw[$key] ?? '');
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function modelRaw(mixed $model): array
    {
        if (!is_object($model) || !method_exists($model, 'getRaw')) {
            return [];
        }

        try {
            $raw = $model->getRaw();
            return is_array($raw) ? $raw : [];
        } catch (Throwable) {
            return [];
        }
    }

    private static function modelEnabled(string $table): bool
    {
        $raw = AuditService::config()->getRaw();
        if (!(bool)($raw['logModelChanges'] ?? true)) {
            return false;
        }

        if (AuditService::mode() === 'minimal' && self::riskOfTable($table) !== 'high') {
            return false;
        }

        $tables = (array)($raw['modelTables'] ?? []);
        return in_array($table, $tables, true);
    }

    private static function moduleOfTable(string $table): string
    {
        return match (true) {
            str_starts_with($table, 'exam_') => 'exam',
            str_starts_with($table, 'user_') => 'user',
            str_starts_with($table, 'cert_') => 'cert',
            str_starts_with($table, 'trade_') => 'trade',
            str_starts_with($table, 'scriptcourse_') => 'scriptcourse',
            str_starts_with($table, 'coach_') => 'coach',
            $table === 'member' => 'member',
            $table === 'system_app' => 'plugin',
            default => $table,
        };
    }

    private static function riskOfTable(string $table): string
    {
        return match (true) {
            in_array($table, ['member', 'user', 'user_group', 'cert', 'cert_member', 'trade_order'], true) => 'high',
            str_starts_with($table, 'exam_') => 'medium',
            default => 'low',
        };
    }
}
