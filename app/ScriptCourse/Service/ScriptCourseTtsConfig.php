<?php

namespace PHPEMS\App\ScriptCourse\Service;

/**
 * 云 TTS 配置。
 *
 * 密钥单独保存在 secret/scriptcourse/tts.php，不写入数据库，也不下发到前台。
 */
final class ScriptCourseTtsConfig
{
    public const PROVIDER_ALIYUN = 'aliyun';

    private static ?array $cached = null;

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'provider' => self::PROVIDER_ALIYUN,
            'api_key' => '',
            'endpoint' => 'https://dashscope.aliyuncs.com/api/v1/services/aigc/multimodal-generation/generation',
            'model' => 'qwen3-tts-flash',
            'voice' => 'Cherry',
            'language' => 'Chinese',
            'chunk_chars' => 420,
            'max_chars' => 3000,
            'monthly_char_limit' => 500000,
            'rate_limit' => 60,
            'timeout' => 15,
            // 云 TTS 未开启时，允许学员用浏览器本机语音朗读
            'browser_fallback' => true,
        ];
    }

    public static function file(): string
    {
        return PEPATH . '/secret/scriptcourse/tts.php';
    }

    /**
     * 返回完整配置（含 API Key），仅供服务端调用。
     */
    public static function all(): array
    {
        if (self::$cached !== null) {
            return self::$cached;
        }

        $config = self::defaults();
        $file = self::file();
        if (is_file($file)) {
            $loaded = include $file;
            if (is_array($loaded)) {
                $config = array_replace($config, $loaded);
            }
        }

        $envKey = getenv('SC_TTS_API_KEY');
        if ($config['api_key'] === '' && is_string($envKey) && trim($envKey) !== '') {
            $config['api_key'] = trim($envKey);
        }

        return self::$cached = self::normalize($config);
    }

    /**
     * 后台展示用配置：不含明文 API Key。
     */
    public static function publicSettings(): array
    {
        $config = self::all();
        unset($config['api_key']);
        $config['api_key_masked'] = self::maskKey((string)self::all()['api_key']);
        $config['has_api_key'] = trim((string)self::all()['api_key']) !== '';
        $config['providers'] = self::providers();
        return $config;
    }

    public static function providers(): array
    {
        return [
            ['label' => '阿里云百炼 Qwen TTS', 'value' => self::PROVIDER_ALIYUN],
        ];
    }

    /**
     * 保存配置。api_key 留空表示保持不变；clear_api_key=1 才会清空。
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function save(array $input): array
    {
        $current = self::all();
        $next = $current;

        if (array_key_exists('enabled', $input)) {
            $next['enabled'] = self::toBool($input['enabled']);
        }
        if (array_key_exists('browser_fallback', $input)) {
            $next['browser_fallback'] = self::toBool($input['browser_fallback']);
        }
        foreach (['provider', 'endpoint', 'model', 'voice', 'language'] as $key) {
            if (array_key_exists($key, $input)) {
                $next[$key] = trim((string)$input[$key]);
            }
        }
        foreach (['chunk_chars', 'max_chars', 'monthly_char_limit', 'rate_limit', 'timeout'] as $key) {
            if (array_key_exists($key, $input)) {
                $next[$key] = (int)$input[$key];
            }
        }

        if (!empty($input['clear_api_key'])) {
            $next['api_key'] = '';
        } elseif (array_key_exists('api_key', $input) && trim((string)$input['api_key']) !== '') {
            $next['api_key'] = trim((string)$input['api_key']);
        }

        $next = self::normalize($next);
        self::validate($next);
        self::write($next);
        self::$cached = null;
        return self::publicSettings();
    }

    private static function normalize(array $config): array
    {
        $defaults = self::defaults();
        $config = array_replace($defaults, $config);
        $config['enabled'] = self::toBool($config['enabled']);
        $config['browser_fallback'] = self::toBool($config['browser_fallback']);
        $config['provider'] = strtolower(trim((string)$config['provider']));
        if (!in_array($config['provider'], [self::PROVIDER_ALIYUN], true)) {
            $config['provider'] = self::PROVIDER_ALIYUN;
        }
        $config['api_key'] = trim((string)$config['api_key']);
        $config['endpoint'] = trim((string)$config['endpoint']);
        $config['model'] = trim((string)$config['model']);
        $config['voice'] = trim((string)$config['voice']);
        $config['language'] = trim((string)$config['language']);
        $config['chunk_chars'] = self::clamp((int)$config['chunk_chars'], 120, 600, 420);
        $config['max_chars'] = self::clamp((int)$config['max_chars'], 600, 10000, 3000);
        $config['monthly_char_limit'] = max(0, (int)$config['monthly_char_limit']);
        $config['rate_limit'] = self::clamp((int)$config['rate_limit'], 5, 600, 60);
        $config['timeout'] = self::clamp((int)$config['timeout'], 5, 60, 15);
        return $config;
    }

    private static function validate(array $config): void
    {
        if ($config['model'] === '') {
            throw new ScriptCourseException('请填写 TTS 模型名称', [], 422);
        }
        if ($config['voice'] === '') {
            throw new ScriptCourseException('请填写 TTS 音色', [], 422);
        }
        $url = filter_var($config['endpoint'], FILTER_VALIDATE_URL);
        if ($url === false || !str_starts_with(strtolower((string)$url), 'https://')) {
            throw new ScriptCourseException('TTS 接口地址必须是 https 地址', [], 422);
        }
    }

    private static function write(array $config): void
    {
        $file = self::file();
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('无法创建 TTS 配置目录');
        }
        $content = "<?php\n\n// 脚本课程库云 TTS 配置。请勿把本文件提交到公开仓库。\nreturn "
            . var_export($config, true)
            . ";\n";
        if (file_put_contents($file, $content, LOCK_EX) === false) {
            throw new \RuntimeException('TTS 配置写入失败，请检查 secret/scriptcourse 目录权限');
        }
        @chmod($file, 0640);
    }

    private static function maskKey(string $key): string
    {
        $key = trim($key);
        if ($key === '') {
            return '';
        }
        $length = strlen($key);
        if ($length <= 8) {
            return str_repeat('*', max(1, $length));
        }
        return substr($key, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($key, -4);
    }

    private static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'on', 'yes'], true);
    }

    private static function clamp(int $value, int $min, int $max, int $default): int
    {
        if ($value < $min || $value > $max) {
            return $default;
        }
        return $value;
    }
}
