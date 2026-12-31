<?php

namespace PHPEMS\App\Coach\Service;

use PHPEMS\Lib\Plugin\Module\ModuleConfig as BaseModuleConfig;

/**
 * 辅导（Coach）模块声明。
 *
 * 按阶段组织课时与阶段考试：课时完成后才能考阶段考试，通过次数达到要求后解锁下一阶段。
 */
class ModuleConfig extends BaseModuleConfig
{
    protected static string $key = 'coach';
    protected static string $name = '辅导项目';
    protected static string $type = 'plugin';
    // 代码层不硬禁用，真实启停看 x2_system_app.appstatus
    protected static bool $enabled = true;
    protected static string $vendor = 'phpems';
    protected static int $priority = 91;
    protected static array $requires = [];
    protected static ?string $hookRegistrar = null;
    protected static string $version = '1.0.0';
    protected static string $adminEntry = 'coach/master/project';
    protected static array $schemaTables = [
        'coach_project',
        'coach_stage',
        'coach_stage_lesson',
        'coach_stage_exam',
        'coach_stage_progress',
        'coach_lesson_progress',
        'coach_lesson_point',
        'coach_enrollment',
        'coach_exam_attempt',
        'coach_exam_session',
        'coach_exam_history',
        'coach_exam_history_detail',
        'coach_question_exposure',
        'coach_project_teacher',
    ];

    public static function getAdminMenu(): array
    {
        return [
            ['index' => 'project', 'label' => '辅导项目', 'icon' => 'notebook', 'href' => '#/desktop/master/coach/project'],
        ];
    }
}