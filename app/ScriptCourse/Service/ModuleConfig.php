<?php

namespace PHPEMS\App\ScriptCourse\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 脚本课程库插件。
 *
 * 课程脚本（course/v1）的存储、校验、编译、发布、播放与学习进度。
 * 后台界面在 Vue 端（frontend/views/desktop/master/scriptcourse/），
 * 本类的 getStyle() / getAdminMenu() 不再注入模板资源，仅保留菜单声明，
 * 供将来后台菜单动态化读取。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'scriptcourse';
    protected static string $name = '脚本课程库';
    protected static string $type = 'plugin';
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 85;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '1.0.0';
    protected static string $adminEntry = 'scriptcourse/master/library';
    protected static array $schemaTables = [
        'scriptcourse_library',
        'scriptcourse_version',
        'scriptcourse_progress',
        'scriptcourse_tts',
    ];

    /**
     * Vue 后台不消费服务端注入的 css/js，固定返回空。
     */
    public static function getStyle(string $UA): array
    {
        return ['css' => [], 'js' => []];
    }

    /**
     * 后台二级菜单声明（href 为前端 hash 路由）。
     *
     * 当前后台菜单是静态挂的（Top.vue / Left.vue），本声明不驱动渲染；
     * 保留它是为了让插件列表页的「管理」按钮和后端声明保持一致。
     * DSL 帮助不单列菜单，收在脚本课程库页的「DSL 说明」抽屉里。
     */
    public static function getAdminMenu(): array
    {
        return [
            ['index' => 'library', 'label' => '脚本课程库', 'icon' => 'file', 'href' => '#/desktop/master/scriptcourse/library'],
            ['index' => 'tts', 'label' => '语音 TTS 设置', 'icon' => 'volume', 'href' => '#/desktop/master/scriptcourse/tts'],
        ];
    }
}