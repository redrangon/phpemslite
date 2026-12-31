<?php

namespace PHPEMS\App\Plugin\Service;

/**
 * Hook / Filter 基线清单。
 *
 * 这里是后台"钩滤清单"的文档来源；HookInspector 会扫描代码实际调用，
 * 用来发现"代码有、清单没有""清单有、代码没有""Action/Filter 类型写错"。
 *
 * 新增 Hook 时先在这里登记，再在代码调用点补 Trigger 注释。
 */
final class HookCatalog
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            self::entry(
                'core.boot.after',
                'action',
                'HookProvider 完成模块 Hook 注册并冻结后触发。',
                ['manager' => ['HookManager', 'Hook 执行器实例']],
                'void',
                'lib/Plugin/Hook/HookProvider.php',
                "Hook::addAction('core.boot.after', function (\$manager) {\n    // 启动完成后的初始化\n}, 10, 1, 'demo');"
            ),
            self::entry(
                'router.action.before',
                'action',
                '路由进入控制器方法前触发。',
                ['class' => ['string', '控制器类名'], 'action' => ['string', '动作名'], 'route' => ['array', '路由段']],
                'void',
                'lib/Core/Router.php',
                "Hook::addAction('router.action.before', function (\$class, \$action, \$route) {\n    // 路由前置\n}, 10, 3, 'demo');"
            ),
            self::entry(
                'router.action.after',
                'action',
                '控制器方法执行完成后触发。',
                ['result' => ['mixed', '控制器返回值'], 'class' => ['string', '控制器类名'], 'action' => ['string', '动作名'], 'route' => ['array', '路由段']],
                'void',
                'lib/Core/Router.php',
                "Hook::addAction('router.action.after', function (\$result, \$class, \$action, \$route) {\n    // 路由后置\n}, 10, 4, 'demo');"
            ),
            self::entry(
                'router.exception',
                'action',
                '路由执行抛出异常时触发，异常仍会继续交给 Disclose 输出。',
                ['exception' => ['Throwable', '异常对象'], 'class' => ['string', '控制器类名'], 'route' => ['array', '路由段']],
                'void',
                'lib/Core/Router.php',
                "Hook::addAction('router.exception', function (\$e, \$class, \$route) {\n    // 异常记录\n}, 10, 3, 'demo');"
            ),
            self::entry(
                'auth.after_user',
                'action',
                '认证流程拿到用户后触发。',
                ['user' => ['User', '当前用户对象']],
                'void',
                'lib/Core/Flow/Auth.php',
                "Hook::addAction('auth.after_user', function (\$user) {\n    // 用户态处理\n}, 10, 1, 'demo');"
            ),
            self::entry(
                'auth.login.success',
                'action',
                '登录成功后触发，供安全审计记录成功登录。',
                ['user' => ['User', '登录成功的用户对象'], 'token' => ['string', '本次签发的 AuthToken']],
                'void',
                'app/User/Controller/App/Login.php',
                "Hook::addAction('auth.login.success', function (\$user, \$token) {\n    // 记录登录成功\n}, 10, 2, 'audit');"
            ),
            self::entry(
                'auth.login.failed',
                'action',
                '登录失败后触发，包含用户名和失败原因。',
                ['username' => ['string', '尝试登录的用户名'], 'reason' => ['string', 'password / captcha / params']],
                'void',
                'app/User/Controller/App/Login.php',
                "Hook::addAction('auth.login.failed', function (\$username, \$reason) {\n    // 记录登录失败\n}, 10, 2, 'audit');"
            ),
            self::entry(
                'auth.logout',
                'action',
                '退出登录时触发；scope=user 为主动退出，token_invalid 为登录态失效。',
                ['scope' => ['string', 'user / token_invalid']],
                'void',
                'app/User/Controller/App/Login.php',
                "Hook::addAction('auth.logout', function (\$scope) {\n    // 记录退出\n}, 10, 1, 'audit');"
            ),
            self::entry(
                'auth.denied',
                'action',
                '权限不足或登录态缺失时触发。',
                ['user' => ['?User', '当前用户，匿名时为 null'], 'scope' => ['string', 'admin / login']],
                'void',
                'lib/Core/Flow/Auth.php',
                "Hook::addAction('auth.denied', function (\$user, \$scope) {\n    // 记录越权访问\n}, 10, 2, 'audit');"
            ),
            self::entry(
                'audit.event',
                'action',
                '业务层发送标准安全审计事件，由审计模块统一脱敏并落库。',
                ['event' => ['array', 'module / action / target_type / target_id / result / risk / detail']],
                'void',
                'app/Plugin/Service/PluginManager.php',
                "Hook::doAction('audit.event', [\n    'module' => 'plugin',\n    'action' => 'plugin.disable',\n    'target_type' => 'plugin',\n    'target_id' => \$key,\n    'result' => 'success',\n    'risk' => 'high',\n]);"
            ),
            self::entry(
                'model.save.before',
                'filter',
                '模型保存前过滤待写入字段。',
                ['data' => ['array', '待写入字段'], 'model' => ['Model', '模型实例'], 'isUpdate' => ['bool', '是否更新']],
                'array',
                'lib/Rules/Model.php',
                "Hook::addFilter('model.save.before', function (\$data, \$model, \$isUpdate) {\n    return \$data;\n}, 10, 3, 'demo');"
            ),
            self::entry(
                'model.save.after',
                'action',
                '模型保存后触发。',
                ['model' => ['Model', '模型实例'], 'result' => ['bool', '保存结果'], 'isUpdate' => ['bool', '是否更新']],
                'void',
                'lib/Rules/Model.php',
                "Hook::addAction('model.save.after', function (\$model, \$result, \$isUpdate) {\n    // 保存后处理\n}, 10, 3, 'demo');"
            ),
            self::entry(
                'model.delete.before',
                'action',
                '模型删除前触发。',
                ['model' => ['Model', '模型实例']],
                'void',
                'lib/Rules/Model.php',
                "Hook::addAction('model.delete.before', function (\$model) {\n    // 删除前检查\n}, 10, 1, 'demo');"
            ),
            self::entry(
                'model.delete.after',
                'action',
                '模型删除后触发。',
                ['model' => ['Model', '模型实例'], 'result' => ['bool', '删除结果']],
                'void',
                'lib/Rules/Model.php',
                "Hook::addAction('model.delete.after', function (\$model, \$result) {\n    // 删除后清理\n}, 10, 2, 'demo');"
            ),
            self::entry(
                'model.found',
                'action',
                '模型 find() 查询到记录后触发。',
                ['model' => ['Model', '模型实例'], 'id' => ['mixed', '主键'], 'dbName' => ['?string', '数据库连接名']],
                'void',
                'lib/Rules/Model.php',
                "Hook::addAction('model.found', function (\$model, \$id, \$dbName) {\n    // 查询后处理\n}, 10, 3, 'demo');"
            ),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function map(): array
    {
        $map = [];
        foreach (self::all() as $entry) {
            $map[$entry['tag']] = $entry;
        }
        return $map;
    }

    private static function entry(
        string $tag,
        string $type,
        string $summary,
        array $params,
        string $returns,
        string $source,
        string $example
    ): array {
        $paramRows = [];
        foreach ($params as $name => [$paramType, $desc]) {
            $paramRows[] = ['name' => $name, 'type' => $paramType, 'desc' => $desc];
        }

        return [
            'tag' => $tag,
            'type' => $type,
            'summary' => $summary,
            'params' => $paramRows,
            'returns' => $returns,
            'source' => $source,
            'example' => $example,
        ];
    }
}