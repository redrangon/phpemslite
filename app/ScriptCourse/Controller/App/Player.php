<?php

namespace PHPEMS\App\ScriptCourse\Controller\App;

use PHPEMS\App\ScriptCourse\Service\ScriptCourseAccessService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseException;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseJudgeService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseProgressService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseStudyService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseTtsConfig;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseTtsService;
use PHPEMS\Lib\Rules\ApiException;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use Throwable;

/**
 * 课程模块中的 YAML 脚本课件播放接口。
 *
 * 原版用 error(['error'=>..,'code'=>..]) 数组式返回，这里全部改成 v1 协议：
 * 业务异常转 ApiException，正常返回交给 Json flow 包成 {code:200,data:{...}}。
 */
class Player extends Controller implements ControllerInterface
{
    // Auth 即登录校验（本项目的 Auth flow 只有 handle 与 admin 两个入口，
    // 没有 @user；课程模块同样用 ['Auth','Json']）。
    static protected array $publicFlows = ['Auth', 'Json'];

    public static function getRoutes(): array
    {
        return [
            'data' => 'Data',
            'progress' => 'Progress',
            'judge' => 'Judge',
            'tts' => 'Tts',
        ];
    }

    public static function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    public static function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return [];
    }

    /**
     * 播放数据：AST 已裁剪答案，附带当前学习进度。
     */
    public function Data(): array
    {
        $access = $this->access();

        return $this->guard(function () use ($access): array {
            $data = ScriptCourseService::playerDataForStudy((int)$access['scriptId']);
            $version = (int)($data['version'] ?? 0);
            $stepCount = (int)($data['ast']['stats']['stepCount'] ?? 0);
            $data['progress'] = ScriptCourseProgressService::view(
                $access,
                $version,
                $stepCount,
                $this->passport()
            );
            $ttsConfig = ScriptCourseTtsConfig::all();
            $data['tts'] = [
                'enabled' => (bool)($ttsConfig['enabled'] ?? false),
                // 云 TTS 未开启时，是否允许前端用浏览器本机语音兜底
                'browser_fallback' => (bool)($ttsConfig['browser_fallback'] ?? true),
            ];

            return $data;
        });
    }

    public function Progress(): array
    {
        $access = $this->access();
        $stepId = trim((string)($this->request->stepid ?? ''));
        if ($stepId === '') {
            throw new ApiException('缺少步骤标识', 422, 'course.step_required');
        }

        return $this->guard(function () use ($access, $stepId): array {
            $data = ScriptCourseService::playerData((int)$access['scriptId']);
            $currentVersion = (int)($data['version'] ?? 0);
            $clientVersion = (int)($this->request->version ?? 0);
            if ($clientVersion > 0 && $clientVersion !== $currentVersion) {
                return [
                    'versionChanged' => true,
                    'version' => $currentVersion,
                    'msg' => '课件已更新，请重新进入学习',
                ];
            }

            $step = ScriptCourseStudyService::findStep($data['ast'], $stepId);
            if ($step === null) {
                throw new ApiException('步骤不存在或已更新', 409, 'course.step_stale');
            }

            $progress = ScriptCourseProgressService::saveStep(
                $access,
                $this->passport(),
                $currentVersion,
                [
                    'stepId' => (string)$step['step']['id'],
                    'stepIndex' => (int)$step['flatIndex'],
                    'total' => (int)$step['total'],
                ],
                (bool)($this->request->completed ?? false)
            );

            return ['progress' => $progress, 'msg' => '学习进度已保存'];
        });
    }

    public function Judge(): array
    {
        $access = $this->access();
        $blockId = trim((string)($this->request->blockid ?? ''));
        if ($blockId === '') {
            throw new ApiException('缺少题目标识', 422, 'course.block_required');
        }

        return $this->guard(function () use ($access, $blockId): array {
            $data = ScriptCourseService::playerData((int)$access['scriptId']);
            $currentVersion = (int)($data['version'] ?? 0);
            $clientVersion = (int)($this->request->version ?? 0);
            if ($clientVersion > 0 && $clientVersion !== $currentVersion) {
                throw new ApiException('课件已更新，请重新进入学习', 409, 'course.script_stale');
            }

            return ScriptCourseJudgeService::judge(
                $data['ast'],
                $blockId,
                $this->request->answer ?? null
            );
        });
    }

    public function Tts(): array
    {
        $access = $this->access();
        $stepId = trim((string)($this->request->stepid ?? ''));
        if ($stepId === '') {
            throw new ApiException('缺少步骤标识', 422, 'course.step_required');
        }

        $status = ScriptCourseTtsService::status();
        if (!ScriptCourseTtsService::ready($status)) {
            throw new ApiException(
                ScriptCourseTtsService::readyMessage($status),
                422,
                'course.tts_not_ready',
                ['status' => $status]
            );
        }

        return $this->guard(function () use ($access, $stepId): array {
            $data = ScriptCourseService::playerDataForStudy((int)$access['scriptId']);
            $currentVersion = (int)($data['version'] ?? 0);
            $clientVersion = (int)($this->request->version ?? 0);
            if ($clientVersion > 0 && $clientVersion !== $currentVersion) {
                throw new ApiException('课件已更新，请重新进入学习', 409, 'course.script_stale');
            }

            return ScriptCourseTtsService::synthesizeForScript(
                is_array($data['ast'] ?? null) ? $data['ast'] : [],
                (int)$access['scriptId'],
                $stepId,
                $this->passport(),
                (string)($access['context'] ?? ScriptCourseAccessService::CONTEXT_COURSE)
            );
        });
    }

    /**
     * 解析访问上下文（课程课时 + 有效成员）。
     *
     * @return array<string,mixed>
     */
    private function access(): array
    {
        $user = $this->request->getUser();
        if (!$user?->userpassport) {
            throw new ApiException('请先登录', 401, 'auth.required');
        }

        $courseId = (int)($this->request->courseid ?? 0);
        if ($courseId <= 0) {
            throw new ApiException('缺少课程 ID', 422, 'course.course_id_required');
        }

        $context = strtolower(trim((string)($this->request->context ?? ScriptCourseAccessService::CONTEXT_COURSE)));
        $stageId = (int)($this->request->stageid ?? 0);

        try {
            return ScriptCourseAccessService::resolve(
                (string)$user->userpassport,
                $courseId,
                $context,
                $stageId
            );
        } catch (ScriptCourseException $e) {
            $status = $e->getCode();
            if ($status < 400 || $status > 599) {
                $status = 403;
            }
            throw new ApiException($e->getMessage(), $status, 'course.script_forbidden');
        }
    }

    /**
     * @param callable():array<string,mixed> $action
     * @return array<string,mixed>
     */
    private function guard(callable $action): array
    {
        try {
            return $action();
        } catch (ScriptCourseException $e) {
            $status = $e->getCode();
            if ($status < 400 || $status > 599) {
                $status = 400;
            }
            throw new ApiException(
                $e->getMessage(),
                $status,
                $e->errcode() ?: 'course.script_invalid',
                ['errors' => $e->errors()]
            );
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ApiException('脚本课件加载失败', 500, 'course.script_failed');
        }
    }

    private function passport(): string
    {
        return (string)($this->request->getUser()?->userpassport ?? '');
    }
}