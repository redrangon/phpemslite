<?php

namespace PHPEMS\App\ScriptCourse\Service\Tts;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use RuntimeException;

/**
 * 阿里云百炼 Qwen-TTS 非实时 HTTP 实现。
 */
class AliyunTtsProvider implements TtsProviderInterface
{
    public function key(): string
    {
        return 'aliyun';
    }

    public function label(): string
    {
        return '阿里云百炼 Qwen TTS';
    }

    public function synthesize(string $text, array $config): array
    {
        $apiKey = trim((string)($config['api_key'] ?? ''));
        if ($apiKey === '') {
            throw new RuntimeException('尚未配置阿里云百炼 API Key');
        }

        $client = new Client([
            'timeout' => (int)($config['timeout'] ?? 15),
            'connect_timeout' => 5,
            'http_errors' => false,
        ]);

        $payload = [
            'model' => (string)($config['model'] ?? 'qwen3-tts-flash'),
            'input' => [
                'text' => $text,
                'voice' => (string)($config['voice'] ?? 'Cherry'),
                'language_type' => (string)($config['language'] ?? 'Chinese'),
            ],
        ];

        try {
            $response = $client->post((string)$config['endpoint'], [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'json' => $payload,
            ]);
        } catch (GuzzleException $e) {
            throw new RuntimeException('TTS 请求失败：' . $e->getMessage());
        }

        $status = $response->getStatusCode();
        $body = (string)$response->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new RuntimeException('TTS 返回内容不是合法 JSON（HTTP ' . $status . '）');
        }

        $code = trim((string)($data['code'] ?? ''));
        $message = trim((string)($data['message'] ?? ''));
        if ($status >= 400 || $code !== '') {
            throw new RuntimeException('TTS 合成失败：' . ($message !== '' ? $message : 'HTTP ' . $status));
        }

        $audioUrl = trim((string)($data['output']['audio']['url'] ?? ''));
        if ($audioUrl === '') {
            throw new RuntimeException('TTS 返回缺少音频地址');
        }

        return [
            'url' => $audioUrl,
            'chars' => (int)($data['usage']['characters'] ?? mb_strlen($text)),
            'requestId' => (string)($data['request_id'] ?? ''),
        ];
    }
}
