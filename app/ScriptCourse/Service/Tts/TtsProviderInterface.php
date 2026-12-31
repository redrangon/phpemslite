<?php

namespace PHPEMS\App\ScriptCourse\Service\Tts;

/**
 * 云 TTS 服务商适配接口。
 *
 * 新增服务商时实现本接口，并在 ScriptCourseTtsService 的 provider 分支注册。
 */
interface TtsProviderInterface
{
    /**
     * 服务商标识，与配置 provider 一致。
     */
    public function key(): string;

    /**
     * 后台展示名称。
     */
    public function label(): string;

    /**
     * 合成一段文本，返回服务商临时音频 URL。
     *
     * @param array<string,mixed> $config
     * @return array{url:string,chars:int,requestId:string}
     */
    public function synthesize(string $text, array $config): array;
}
