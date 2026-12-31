<?php

namespace PHPEMS\App\ScriptCourse\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use PHPEMS\App\ScriptCourse\Service\Model\TtsLog;
use PHPEMS\App\ScriptCourse\Service\Tts\AliyunTtsProvider;
use PHPEMS\App\ScriptCourse\Service\Tts\TtsProviderInterface;
use RuntimeException;

/**
 * 云 TTS 编排：文本抽取、分段、缓存、额度、用量记录和浏览器回退所需的错误信息。
 */
final class ScriptCourseTtsService
{
    private const CACHE_DIR = '/storage/attach/public/tts';
    private const CACHE_URL = 'storage/attach/public/tts/';

    /**
     * 后台展示的运行状态与本月统计。
     *
     * @return array<string,mixed>
     */
    public static function status(): array
    {
        $config = ScriptCourseTtsConfig::all();
        $monthStart = (int)strtotime(date('Y-m-01 00:00:00'));
        $monthChars = 0;
        foreach (TtsLog::getQuery()->select(['stlchars'])->where('stlcreatedat', '>=', $monthStart)->get() as $row) {
            $monthChars += (int)($row['stlchars'] ?? 0);
        }
        $cache = self::cacheStats();

        return [
            'enabled' => (bool)$config['enabled'],
            'configured' => trim((string)$config['api_key']) !== '',
            'provider' => (string)$config['provider'],
            'model' => (string)$config['model'],
            'voice' => (string)$config['voice'],
            'monthChars' => $monthChars,
            'monthLimit' => (int)$config['monthly_char_limit'],
            'cacheFiles' => $cache['files'],
            'cacheBytes' => $cache['bytes'],
        ];
    }

    /**
     * 语音合成是否真的可用：必须「已开启」且「已配 key」，缺一不可。
     *
     * 原版把开关和密钥分开存，前端各处自己判断，容易出现"开了但没 key"时
     * 还去请求云服务、最后抛 500。统一收在这里，控制器只问 ready()。
     *
     * @param array<string,mixed> $status
     */
    public static function ready(array $status): bool
    {
        return ($status['enabled'] ?? false) === true && ($status['configured'] ?? false) === true;
    }

    /**
     * 不可用时给用户的说明文案（可用时返回空串）。
     *
     * @param array<string,mixed> $status
     */
    public static function readyMessage(array $status): string
    {
        if (($status['enabled'] ?? false) !== true) {
            return '语音合成未开启，请在「语音 TTS 设置」里打开开关';
        }
        if (($status['configured'] ?? false) !== true) {
            return '语音合成未配置 API Key，保存密钥后才能试听';
        }

        return '';
    }

    /**
     * 从已发布/草稿 AST 中取某一步的朗读文本。
     *
     * @param array<string,mixed> $ast
     */
    public static function stepText(array $ast, string $stepId): string
    {
        $stepId = trim($stepId);
        $item = ScriptCourseStudyService::findStep($ast, $stepId);
        if ($item === null) {
            throw new ScriptCourseException('步骤不存在或已更新', [], 409);
        }
        $step = is_array($item['step'] ?? null) ? $item['step'] : [];
        $narration = trim((string)($step['narration'] ?? ''));
        if ($narration !== '') {
            return self::plainText($narration);
        }

        $parts = [];
        $title = trim((string)($step['title'] ?? ''));
        if ($title !== '') {
            $parts[] = $title . '。';
        }
        foreach ((array)($step['blocks'] ?? []) as $block) {
            $text = self::blockText($block);
            if ($text !== '') {
                $parts[] = $text;
            }
        }
        return self::plainText(implode(' ', $parts));
    }

    /**
     * 为脚本步骤合成音频。返回多个音频分片，由播放器顺序播放。
     *
     * @param array<string,mixed> $ast
     * @return array<string,mixed>
     */
    public static function synthesizeForScript(
        array $ast,
        int $scriptId,
        string $stepId,
        string $passport,
        string $context
    ): array {
        $text = self::stepText($ast, $stepId);
        if ($text === '') {
            throw new ScriptCourseException('当前步骤没有可朗读的文字', [], 422);
        }
        return self::synthesizeText($text, $passport, $context, $scriptId, $stepId);
    }

    /**
     * 直接合成一段文本，主要用于后台试听。
     *
     * @return array<string,mixed>
     */
    public static function synthesizeText(
        string $text,
        string $passport,
        string $context,
        int $scriptId = 0,
        string $stepId = ''
    ): array {
        $config = ScriptCourseTtsConfig::all();
        if (!$config['enabled']) {
            throw new ScriptCourseException(
                '语音合成未开启，请在「语音 TTS 设置」里打开开关',
                [],
                422,
                'course.tts_not_ready'
            );
        }
        if (trim((string)$config['api_key']) === '') {
            throw new ScriptCourseException(
                '语音合成未配置 API Key，保存密钥后才能使用',
                [],
                422,
                'course.tts_not_ready'
            );
        }

        $text = self::plainText($text);
        $maxChars = (int)$config['max_chars'];
        if (mb_strlen($text) > $maxChars) {
            throw new ScriptCourseException('朗读文字超过单次合成上限（' . $maxChars . ' 字），请缩短旁白或改用本地朗读', [], 422);
        }

        self::assertRateLimit($passport, (int)$config['rate_limit']);
        $chunks = self::chunkText($text, (int)$config['chunk_chars']);
        $provider = self::provider($config);
        $monthUsed = self::monthChars();
        $plannedChars = 0;
        $actualChars = 0;
        $cachedCount = 0;
        $urls = [];

        foreach ($chunks as $chunk) {
            $hash = self::cacheKey($chunk, $config);
            $cached = self::findCacheFile($hash);
            if ($cached !== null) {
                $cachedCount++;
                $urls[] = self::CACHE_URL . basename($cached);
                continue;
            }

            $length = mb_strlen($chunk);
            $limit = (int)$config['monthly_char_limit'];
            if ($limit > 0 && $monthUsed + $plannedChars + $length > $limit) {
                throw new ScriptCourseException('本月云 TTS 字符额度已用完，已切换本地朗读', [], 429);
            }
            $plannedChars += $length;

            $result = $provider->synthesize($chunk, $config);
            $file = self::downloadAudio((string)$result['url'], $hash);
            $actualChars += (int)$result['chars'];
            $urls[] = self::CACHE_URL . basename($file);
        }

        self::log($passport, $context, $scriptId, $stepId, $config, $actualChars, $cachedCount === count($chunks));

        return [
            'ok' => true,
            'provider' => (string)$config['provider'],
            'model' => (string)$config['model'],
            'voice' => (string)$config['voice'],
            'chunks' => array_map(static fn(string $url): array => ['url' => $url], $urls),
            'chars' => $actualChars,
            'cached' => $cachedCount === count($chunks),
        ];
    }

    /**
     * 清理生成过的音频文件；不删除配置。
     *
     * @return array{files:int,bytes:int}
     */
    public static function clearCache(): array
    {
        $stats = self::cacheStats();
        foreach (glob(self::cacheDir() . '/*') ?: [] as $file) {
            if (is_file($file) && preg_match('/^[a-f0-9]{40}\.(wav|mp3|m4a|ogg)$/', basename($file))) {
                @unlink($file);
            }
        }
        return $stats;
    }

    /**
     * 当前 provider 实现。
     *
     * @param array<string,mixed> $config
     */
    private static function provider(array $config): TtsProviderInterface
    {
        return match ((string)$config['provider']) {
            'aliyun' => new AliyunTtsProvider(),
            default => throw new ScriptCourseException('不支持的 TTS 服务商：' . (string)$config['provider'], [], 422),
        };
    }

    /**
     * 按句子拆分，单段不超过服务商限制。
     *
     * @return array<int,string>
     */
    private static function chunkText(string $text, int $limit): array
    {
        $limit = max(120, min(600, $limit));
        $sentences = preg_split('/(?<=[。！？!?；;])\s*/u', $text) ?: [$text];
        $chunks = [];
        $buffer = '';
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            if (mb_strlen($buffer . $sentence) <= $limit) {
                $buffer .= $sentence;
                continue;
            }
            if ($buffer !== '') {
                $chunks[] = $buffer;
                $buffer = '';
            }
            while (mb_strlen($sentence) > $limit) {
                $chunks[] = mb_substr($sentence, 0, $limit);
                $sentence = mb_substr($sentence, $limit);
            }
            $buffer = $sentence;
        }
        if ($buffer !== '') {
            $chunks[] = $buffer;
        }
        return $chunks === [] ? [$text] : $chunks;
    }

    /**
     * @param array<string,mixed> $block
     */
    private static function blockText(array $block): string
    {
        $type = (string)($block['type'] ?? '');
        if ($type === 'markdown' || $type === 'callout') {
            return self::plainText((string)($block['content'] ?? $block['html'] ?? ''));
        }
        if ($type === 'image') {
            return self::plainText(trim((string)($block['alt'] ?? '') . '。' . (string)($block['caption'] ?? '')));
        }
        return '';
    }

    private static function plainText(string $value): string
    {
        $text = strip_tags($value);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[#>*_`~\[\]()]/u', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return trim($text);
    }

    /**
     * @param array<string,mixed> $config
     */
    private static function cacheKey(string $text, array $config): string
    {
        return sha1(implode("\n", [
            (string)$config['provider'],
            (string)$config['endpoint'],
            (string)$config['model'],
            (string)$config['voice'],
            (string)$config['language'],
            $text,
        ]));
    }

    private static function findCacheFile(string $hash): ?string
    {
        foreach (glob(self::cacheDir() . '/' . $hash . '.*') ?: [] as $file) {
            if (is_file($file)) {
                return $file;
            }
        }
        return null;
    }

    private static function downloadAudio(string $url, string $hash): string
    {
        $url = trim($url);
        if (!preg_match('#^https?://#i', $url)) {
            throw new RuntimeException('TTS 返回了非法音频地址');
        }
        $dir = self::cacheDir();
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('TTS 缓存目录不可写');
        }

        $tmp = tempnam(sys_get_temp_dir(), 'sctts_');
        if ($tmp === false) {
            throw new RuntimeException('无法创建 TTS 临时文件');
        }

        try {
            $client = new Client(['timeout' => 30, 'connect_timeout' => 8, 'http_errors' => false]);
            $response = $client->get($url, ['sink' => $tmp]);
            if ($response->getStatusCode() >= 400) {
                throw new RuntimeException('TTS 音频下载失败（HTTP ' . $response->getStatusCode() . '）');
            }
            $size = filesize($tmp);
            if ($size === false || $size <= 0) {
                throw new RuntimeException('TTS 返回的音频为空');
            }
            $mime = strtolower((string)$response->getHeaderLine('Content-Type'));
            $ext = str_contains($mime, 'mpeg') || str_contains($url, '.mp3') ? 'mp3' : 'wav';
            $target = $dir . '/' . $hash . '.' . $ext;
            if (!rename($tmp, $target)) {
                throw new RuntimeException('TTS 音频缓存写入失败');
            }
        } catch (GuzzleException $e) {
            @unlink($tmp);
            throw new RuntimeException('TTS 音频下载失败：' . $e->getMessage());
        } catch (RuntimeException $e) {
            @unlink($tmp);
            throw $e;
        }

        return $target;
    }

    private static function cacheDir(): string
    {
        return PEPATH . self::CACHE_DIR;
    }

    /**
     * @return array{files:int,bytes:int}
     */
    private static function cacheStats(): array
    {
        $files = 0;
        $bytes = 0;
        foreach (glob(self::cacheDir() . '/*') ?: [] as $file) {
            if (is_file($file) && preg_match('/^[a-f0-9]{40}\.(wav|mp3|m4a|ogg)$/', basename($file))) {
                $files++;
                $bytes += (int)filesize($file);
            }
        }
        return ['files' => $files, 'bytes' => $bytes];
    }

    private static function monthChars(): int
    {
        $start = (int)strtotime(date('Y-m-01 00:00:00'));
        $sum = 0;
        foreach (TtsLog::getQuery()->select(['stlchars'])->where('stlcreatedat', '>=', $start)->get() as $row) {
            $sum += (int)($row['stlchars'] ?? 0);
        }
        return $sum;
    }

    private static function assertRateLimit(string $passport, int $limit): void
    {
        if ($passport === '' || $limit <= 0) {
            return;
        }
        $since = time() - 60;
        $count = TtsLog::getQuery()
            ->where('stlpassport', $passport)
            ->where('stlcreatedat', '>=', $since)
            ->count();
        if ($count >= $limit) {
            throw new ScriptCourseException('语音合成请求过于频繁，请稍后再试', [], 429);
        }
    }

    /**
     * @param array<string,mixed> $config
     */
    private static function log(
        string $passport,
        string $context,
        int $scriptId,
        string $stepId,
        array $config,
        int $chars,
        bool $cached
    ): void {
        if ($passport === '') {
            return;
        }
        $row = new TtsLog([
            'stlpassport' => $passport,
            'stlcontext' => $context,
            'stlscriptid' => $scriptId,
            'stlstepid' => $stepId,
            'stlprovider' => (string)$config['provider'],
            'stlmodel' => (string)$config['model'],
            'stlvoice' => (string)$config['voice'],
            'stlchars' => $chars,
            'stlcached' => $cached ? 1 : 0,
            'stlcreatedat' => time(),
        ]);
        if ($row->toValidate() === true) {
            $row->save();
        }
    }
}
