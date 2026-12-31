<?php

namespace PHPEMS\App\ScriptCourse\Service;

use JsonException;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * 脚本源解析：把 JSON/YAML 统一成 PHP 数组。
 */
final class ScriptCourseParser
{
    public const MAX_SOURCE_BYTES = 2097152;

    /**
     * @return array{format:string,data:array<string,mixed>}
     */
    public static function parse(string $source, string $format = 'auto'): array
    {
        $source = self::stripBom($source);
        if (trim($source) === '') {
            throw new ScriptCourseException('脚本内容不能为空', [
                ['path' => 'source', 'message' => '脚本内容不能为空'],
            ]);
        }
        if (strlen($source) > self::MAX_SOURCE_BYTES) {
            throw new ScriptCourseException('脚本文件过大，最大支持 2MB', [
                ['path' => 'source', 'message' => '脚本文件过大，最大支持 2MB'],
            ]);
        }

        $format = strtolower(trim($format));
        if ($format === '' || $format === 'auto') {
            $format = self::detectFormat($source);
        }
        $format = match ($format) {
            'yml' => 'yaml',
            'yaml' => 'yaml',
            default => 'json',
        };

        $data = $format === 'yaml'
            ? self::parseYaml($source)
            : self::parseJson($source);

        if (!is_array($data) || $data === []) {
            throw new ScriptCourseException('脚本根节点必须是对象或非空数组', [
                ['path' => 'source', 'message' => '脚本根节点必须是对象或非空数组'],
            ]);
        }

        return ['format' => $format, 'data' => $data];
    }

    private static function stripBom(string $source): string
    {
        return str_starts_with($source, "\xEF\xBB\xBF") ? substr($source, 3) : $source;
    }

    private static function detectFormat(string $source): string
    {
        $first = ltrim($source)[0] ?? '';
        return ($first === '{' || $first === '[') ? 'json' : 'yaml';
    }

    /**
     * @return array<string,mixed>
     */
    private static function parseJson(string $source): array
    {
        try {
            $data = json_decode($source, true, 128, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new ScriptCourseException('JSON 语法错误：' . $e->getMessage(), [
                ['path' => 'source', 'message' => 'JSON 语法错误：' . $e->getMessage()],
            ]);
        }

        return is_array($data) ? $data : [];
    }

    /**
     * @return array<string,mixed>
     */
    private static function parseYaml(string $source): array
    {
        try {
            $data = Yaml::parse($source, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
        } catch (ParseException $e) {
            throw new ScriptCourseException('YAML 语法错误：' . $e->getMessage(), [
                ['path' => 'source', 'message' => 'YAML 语法错误：' . $e->getMessage()],
            ]);
        }

        return is_array($data) ? $data : [];
    }
}
