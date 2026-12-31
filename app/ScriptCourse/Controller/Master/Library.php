<?php

namespace PHPEMS\App\ScriptCourse\Controller\Master;

use PHPEMS\App\ScriptCourse\Service\ScriptCourseException;
use PHPEMS\App\ScriptCourse\Service\ScriptCoursePromptService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseService;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseTtsConfig;
use PHPEMS\App\ScriptCourse\Service\ScriptCourseTtsService;
use PHPEMS\Lib\Rules\ApiException;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;
use PHPEMS\Lib\Utils\RichTextSanitizer;
use Throwable;

/**
 * 脚本课程库后台接口。
 *
 * 原版直接渲染 LayUI 模板，这里全部改成纯 JSON：
 * 业务异常统一转成 ApiException（v1 错误协议），前端拿到 {code,error,errcode,data}。
 */
class Library extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth@admin', 'Json'];

    public static function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'data' => 'Data',
            'detail' => 'Detail',
            'save' => 'Save',
            'publish' => 'Publish',
            'delete' => 'Delete',
            'prompt' => 'Prompt',
            'preview' => 'Preview',
            'player' => 'Player',
            'help' => 'Help',
            'tts' => 'Tts',
            'ttssave' => 'TtsSave',
            'ttstest' => 'TtsTest',
            'ttscacheclear' => 'TtsCacheClear',
            'ttsplay' => 'TtsPlay',
            'ttshelp' => 'TtsHelp',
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

    /**
     * 页面初始化：下拉字典与库统计。
     */
    public function Index(): array
    {
        return [
            'statusOptions' => [
                ['value' => ScriptCourseService::STATUS_DRAFT, 'label' => '草稿'],
                ['value' => ScriptCourseService::STATUS_PUBLISHED, 'label' => '已发布'],
            ],
            'formatOptions' => [
                ['value' => 'yaml', 'label' => 'YAML'],
                ['value' => 'json', 'label' => 'JSON'],
            ],
            'schema' => 'course/v1',
            'ttsStatus' => ScriptCourseTtsService::status(),
        ];
    }

    public function Data(): array
    {
        return ScriptCourseService::adminList(
            [
                'status' => $this->request->status ?? '',
                'keyword' => (string)($this->request->keyword ?? ''),
            ],
            (int)($this->request->page ?? 1),
            (int)($this->request->limit ?? 20)
        );
    }

    public function Detail(): array
    {
        return $this->guard(fn(): array => ScriptCourseService::detail(
            (int)($this->request->scriptid ?? 0)
        ));
    }

    /**
     * AI 提示词生成：只拼提示词，不调模型。
     */
    public function Prompt(): array
    {
        return $this->guard(fn(): array => ScriptCoursePromptService::build([
            'topic' => (string)($this->request->topic ?? ''),
            'audience' => (string)($this->request->audience ?? ''),
            'level' => (string)($this->request->level ?? 'beginner'),
            'duration' => $this->request->duration ?? 15,
            'sceneMin' => $this->request->sceneMin ?? null,
            'sceneMax' => $this->request->sceneMax ?? null,
            'stepMin' => $this->request->stepMin ?? null,
            'stepMax' => $this->request->stepMax ?? null,
            'quizMin' => $this->request->quizMin ?? null,
            'quizMax' => $this->request->quizMax ?? null,
            'sceneCount' => $this->request->sceneCount ?? null,
            'stepCount' => $this->request->stepCount ?? null,
            'quizCount' => $this->request->quizCount ?? null,
            'format' => (string)($this->request->format ?? 'yaml'),
            'extra' => (string)($this->request->extra ?? ''),
        ]));
    }

    public function Save(): array
    {
        return $this->guard(fn(): array => ScriptCourseService::save(
            [
                'scriptid' => (int)($this->request->scriptid ?? 0),
                'title' => (string)($this->request->title ?? ''),
                'subjectid' => (int)($this->request->subjectid ?? 0),
                'summary' => (string)($this->request->summary ?? ''),
                'sourceformat' => (string)($this->request->sourceformat ?? 'auto'),
                'source' => (string)($this->request->source ?? ''),
            ],
            $this->operatorId()
        ));
    }

    public function Publish(): array
    {
        return $this->guard(fn(): array => ScriptCourseService::publish(
            (int)($this->request->scriptid ?? 0),
            $this->operatorId()
        ));
    }

    public function Delete(): array
    {
        return $this->guard(fn(): array => ScriptCourseService::delete(
            (int)($this->request->scriptid ?? 0),
            $this->operatorId()
        ));
    }

    public function Preview(): array
    {
        return $this->guard(fn(): array => ScriptCourseService::preview(
            (int)($this->request->scriptid ?? 0)
        ));
    }

    public function Player(): array
    {
        return $this->guard(function (): array {
            $data = ScriptCourseService::playerData(
                (int)($this->request->scriptid ?? 0),
                (int)($this->request->version ?? 0),
                true
            );

            // 预览也要知道云端 TTS 状态，才能和学员端表现一致（含本机朗读兜底）
            $ttsConfig = ScriptCourseTtsConfig::all();
            $data['tts'] = [
                'enabled' => (bool)($ttsConfig['enabled'] ?? false),
                'browser_fallback' => (bool)($ttsConfig['browser_fallback'] ?? true),
            ];

            return $data;
        });
    }

    /**
     * DSL 帮助：把 docs/course-v1.md 渲染成可直接插入的 HTML。
     */
    public function Help(): array
    {
        $file = dirname(__DIR__, 2) . '/docs/course-v1.md';
        $markdown = is_file($file) ? (string)file_get_contents($file) : '';

        return [
            'found' => $markdown !== '',
            'markdown' => $markdown,
            'content' => RichTextSanitizer::githubMarkdown($markdown),
        ];
    }

    public function Tts(): array
    {
        return [
            'settings' => ScriptCourseTtsConfig::publicSettings(),
            'status' => ScriptCourseTtsService::status(),
        ];
    }

    public function TtsSave(): array
    {
        $settings = ScriptCourseTtsConfig::save([
            'enabled' => $this->request->enabled ?? false,
            'provider' => (string)($this->request->provider ?? ''),
            'api_key' => (string)($this->request->apiKey ?? ''),
            'clear_api_key' => (int)($this->request->clearApiKey ?? 0),
            'endpoint' => (string)($this->request->endpoint ?? ''),
            'model' => (string)($this->request->model ?? ''),
            'voice' => (string)($this->request->voice ?? ''),
            'language' => (string)($this->request->language ?? ''),
            'chunk_chars' => (int)($this->request->chunkChars ?? 420),
            'max_chars' => (int)($this->request->maxChars ?? 3000),
            'monthly_char_limit' => (int)($this->request->monthlyCharLimit ?? 500000),
            'rate_limit' => (int)($this->request->rateLimit ?? 60),
            'timeout' => (int)($this->request->timeout ?? 15),
            'browser_fallback' => $this->request->browserFallback ?? true,
        ]);

        return [
            'message' => '语音配置已保存',
            'settings' => $settings,
            'status' => ScriptCourseTtsService::status(),
        ];
    }

    /**
     * 试听：TTS 关闭或没配 key 时给出明确提示，而不是抛 500。
     */
    public function TtsTest(): array
    {
        $text = trim((string)($this->request->text ?? '你好，欢迎使用脚本课程语音朗读。'));
        if (mb_strlen($text) > 300) {
            throw new ApiException('试听文字不能超过 300 字', 422, 'course.tts_text_too_long');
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

        return ScriptCourseTtsService::synthesizeText(
            $text,
            $this->passport(),
            'master',
            0,
            'admin-test'
        );
    }

    public function TtsCacheClear(): array
    {
        $removed = ScriptCourseTtsService::clearCache();

        return [
            'message' => '已清理 ' . (int)($removed['files'] ?? 0) . ' 个缓存音频',
            'status' => ScriptCourseTtsService::status(),
        ];
    }

    public function TtsPlay(): array
    {
        $scriptId = (int)($this->request->scriptid ?? 0);
        $stepId = trim((string)($this->request->stepid ?? ''));
        if ($scriptId <= 0 || $stepId === '') {
            throw new ApiException('缺少脚本或步骤标识', 422, 'course.tts_step_required');
        }

        $version = (int)($this->request->version ?? 0);

        return $this->guard(function () use ($scriptId, $stepId, $version): array {
            $data = ScriptCourseService::playerData($scriptId, $version, true);

            return ScriptCourseTtsService::synthesizeForScript(
                is_array($data['ast'] ?? null) ? $data['ast'] : [],
                $scriptId,
                $stepId,
                $this->passport(),
                'master'
            );
        });
    }

    public function TtsHelp(): array
    {
        $file = dirname(__DIR__, 2) . '/docs/tts-provider.md';
        $markdown = is_file($file) ? (string)file_get_contents($file) : '';

        return [
            'found' => $markdown !== '',
            'content' => RichTextSanitizer::githubMarkdown($markdown),
        ];
    }

    /**
     * 把业务异常收敛成 v1 协议。
     *
     * ScriptCourseException 自带 HTTP 语义码（400/403/404），这里按码域映射 errcode；
     * 其他 Throwable 一律 500，文案脱敏，细节交给日志。
     *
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
            $errcode = $e->errcode() ?: match ($status) {
                403 => 'course.script_forbidden',
                404 => 'course.script_not_found',
                409 => 'course.script_conflict',
                422 => 'course.script_invalid',
                default => 'course.script_invalid',
            };
            throw new ApiException(
                $e->getMessage(),
                $status,
                $errcode,
                ['errors' => $e->errors()]
            );
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ApiException('脚本课程操作失败', 500, 'course.script_failed');
        }
    }

    private function operatorId(): int
    {
        $user = $this->request->getUser();
        return (int)($user?->userid ?? 0);
    }

    private function passport(): string
    {
        $user = $this->request->getUser();
        return (string)($user?->userpassport ?? '');
    }
}