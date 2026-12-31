<?php

namespace PHPEMS\App\ScriptCourse\Service;

use JsonException;
use PHPEMS\App\ScriptCourse\Service\Model\Library;
use PHPEMS\App\ScriptCourse\Service\Model\Version;

/**
 * 脚本课程库业务服务。
 */
final class ScriptCourseService
{
    public const STATUS_DRAFT = 0;
    public const STATUS_PUBLISHED = 1;
    public const STATUS_DELETED = 9;

    /**
     * @param array<string,mixed> $filter
     * @return array<string,mixed>
     */
    public static function adminList(array $filter = [], int $page = 1, int $limit = 20): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $query = Library::getQuery()->where('sclstatus', '!=', self::STATUS_DELETED);
        $status = $filter['status'] ?? '';
        if ($status !== '' && $status !== null && is_numeric($status)) {
            $query->where('sclstatus', (int)$status);
        }
        $keyword = trim((string)($filter['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where('scltitle', 'like', '%' . $keyword . '%');
        }

        $total = (clone $query)->count('sclid');
        $rows = $query
            ->select([
                'sclid', 'scltitle', 'sclsubjectid', 'sclsummary', 'sclsourceformat',
                'sclschemaversion', 'sclversion', 'sclstatus', 'sclscenecount',
                'sclstepcount', 'sclblockcount', 'sclcreatorid', 'sclupdaterid',
                'sclcreatetime', 'sclupdatetime', 'sclpublishtime',
            ])
            ->orderBy('sclupdatetime', 'DESC')
            ->orderBy('sclid', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $items[] = self::formatRow($row);
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function detail(int $scriptId): array
    {
        $model = Library::find($scriptId);
        if (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED) {
            throw new ScriptCourseException('脚本不存在');
        }

        return [
            'script' => self::formatRow($model->getRaw()),
            'source' => (string)$model->sclsource,
            'ast' => self::decodeAst((string)$model->sclast),
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public static function save(array $payload, int $operatorId): array
    {
        $source = (string)($payload['source'] ?? '');
        $format = (string)($payload['sourceformat'] ?? 'auto');
        $parsed = ScriptCourseParser::parse($source, $format);
        $data = $parsed['data'];
        $errors = ScriptCourseValidator::errors($data);
        if ($errors !== []) {
            throw new ScriptCourseException('脚本校验失败，共有 ' . count($errors) . ' 处错误', $errors);
        }
        $warnings = ScriptCourseValidator::warnings($data);

        $ast = ScriptCourseCompiler::compile($data);
        $astJson = self::encodeJson($ast);
        $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') {
            $title = (string)($meta['title'] ?? '');
        }
        if ($title === '') {
            throw new ScriptCourseException('脚本标题不能为空');
        }
        if (mb_strlen($title) > 160) {
            throw new ScriptCourseException('脚本标题不能超过 160 个字符');
        }

        $scriptId = (int)($payload['scriptid'] ?? 0);
        $model = $scriptId > 0 ? Library::find($scriptId) : Library::fillWithInit([]);
        if ($scriptId > 0 && (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED)) {
            throw new ScriptCourseException('脚本不存在或已删除');
        }

        $now = time();
        $isNew = !$model->sclid;
        $subjectId = (int)($payload['subjectid'] ?? 0);
        if ($subjectId === 0) {
            $subjectId = (int)($meta['subjectid'] ?? 0);
        }
        $summary = trim((string)($payload['summary'] ?? ''));
        if ($summary === '') {
            $summary = trim((string)($meta['summary'] ?? ''));
        }

        $model->scltitle = $title;
        $model->sclsubjectid = $subjectId;
        $model->sclsummary = $summary;
        $model->sclsourceformat = $parsed['format'];
        $model->sclsource = $source;
        $model->sclast = $astJson;
        $model->sclschemaversion = (string)($ast['schema'] ?? ScriptCourseValidator::SCHEMA);
        $model->sclscenecount = (int)($ast['stats']['sceneCount'] ?? 0);
        $model->sclstepcount = (int)($ast['stats']['stepCount'] ?? 0);
        $model->sclblockcount = (int)($ast['stats']['blockCount'] ?? 0);
        $model->sclstatus = self::STATUS_DRAFT;
        $model->sclupdaterid = $operatorId;
        $model->sclupdatetime = $now;
        if ($isNew) {
            $model->sclcreatorid = $operatorId;
            $model->sclcreatetime = $now;
        }
        $model->save();

        return [
            'ok' => true,
            'message' => '脚本已保存，发布后才会生成版本快照',
            'warnings' => $warnings,
            'script' => self::formatRow($model->getRaw()),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public static function publish(int $scriptId, int $operatorId): array
    {
        $model = Library::find($scriptId);
        if (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED) {
            throw new ScriptCourseException('脚本不存在');
        }

        $parsed = ScriptCourseParser::parse((string)$model->sclsource, (string)$model->sclsourceformat);
        $errors = ScriptCourseValidator::errors($parsed['data']);
        if ($errors !== []) {
            throw new ScriptCourseException('脚本校验失败，共有 ' . count($errors) . ' 处错误', $errors);
        }
        $warnings = ScriptCourseValidator::warnings($parsed['data']);
        $ast = ScriptCourseCompiler::compile($parsed['data']);
        $astJson = self::encodeJson($ast);
        $now = time();
        $version = self::nextVersion($scriptId);

        Library::getDB()->transaction(function () use ($model, $parsed, $ast, $astJson, $operatorId, $now, $version): void {
            $snapshot = Version::fillWithInit([
                'scvscriptid' => (int)$model->sclid,
                'scvversion' => $version,
                'scvsourceformat' => $parsed['format'],
                'scvsource' => (string)$model->sclsource,
                'scvast' => $astJson,
                'scvmanifest' => self::encodeJson([
                    'schema' => $ast['schema'],
                    'stats' => $ast['stats'],
                    'assetCount' => count($ast['assets'] ?? []),
                ]),
                'scvchecksum' => hash('sha256', (string)$model->sclsource),
                'scvoperatorid' => $operatorId,
                'scvcreatetime' => $now,
            ]);
            $snapshot->save();

            $model->sclast = $astJson;
            $model->sclversion = $version;
            $model->sclstatus = self::STATUS_PUBLISHED;
            $model->sclscenecount = (int)($ast['stats']['sceneCount'] ?? 0);
            $model->sclstepcount = (int)($ast['stats']['stepCount'] ?? 0);
            $model->sclblockcount = (int)($ast['stats']['blockCount'] ?? 0);
            $model->sclpublishtime = $now;
            $model->sclupdatetime = $now;
            $model->sclupdaterid = $operatorId;
            $model->save();
        });

        return [
            'ok' => true,
            'message' => '已发布版本 v' . $version,
            'warnings' => $warnings,
            'script' => self::formatRow($model->getRaw()),
        ];
    }

    public static function delete(int $scriptId, int $operatorId): array
    {
        $model = Library::find($scriptId);
        if (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED) {
            throw new ScriptCourseException('脚本不存在');
        }

        $model->sclstatus = self::STATUS_DELETED;
        $model->scldeletetime = time();
        $model->sclupdatetime = time();
        $model->sclupdaterid = $operatorId;
        $model->save();

        return ['ok' => true, 'message' => '脚本已删除，历史版本仍保留'];
    }

    /**
     * @return array<string,mixed>
     */
    public static function preview(int $scriptId): array
    {
        $model = Library::find($scriptId);
        if (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED) {
            throw new ScriptCourseException('脚本不存在');
        }

        $ast = self::decodeAst((string)$model->sclast);
        if ($ast === []) {
            throw new ScriptCourseException('脚本尚未编译，请先保存');
        }

        return [
            'script' => self::formatRow($model->getRaw()),
            'ast' => $ast,
        ];
    }

    /**
     * 播放器消费的数据：优先读取指定版本快照，未指定时读取当前发布版本。
     *
     * @return array<string,mixed>
     */
    public static function playerData(int $scriptId, int $version = 0, bool $allowDraft = false): array
    {
        $model = Library::find($scriptId);
        if (!$model->sclid || (int)$model->sclstatus === self::STATUS_DELETED) {
            throw new ScriptCourseException('脚本不存在');
        }

        $ast = [];
        $resolvedVersion = 0;
        if ($version > 0) {
            $snapshot = Version::getQuery()
                ->where('scvscriptid', $scriptId)
                ->where('scvversion', $version)
                ->first();
            if (!$snapshot) {
                throw new ScriptCourseException('课件版本不存在');
            }
            $ast = self::decodeAst((string)$snapshot['scvast']);
            $resolvedVersion = $version;
        } elseif ((int)$model->sclstatus === self::STATUS_PUBLISHED && (int)$model->sclversion > 0) {
            $resolvedVersion = (int)$model->sclversion;
            $snapshot = Version::getQuery()
                ->where('scvscriptid', $scriptId)
                ->where('scvversion', $resolvedVersion)
                ->first();
            $ast = $snapshot
                ? self::decodeAst((string)$snapshot['scvast'])
                : self::decodeAst((string)$model->sclast);
        } elseif ($allowDraft) {
            $ast = self::decodeAst((string)$model->sclast);
        } else {
            throw new ScriptCourseException('课件尚未发布');
        }

        if ($ast === []) {
            throw new ScriptCourseException('课件尚未编译，请先保存并发布');
        }

        return [
            'script' => self::formatRow($model->getRaw()),
            'version' => $resolvedVersion,
            'ast' => $ast,
        ];
    }

    /**
     * 学员端播放数据：不移除 AST 结构，只裁剪答案和提交后才应展示的解析。
     *
     * @return array<string,mixed>
     */
    public static function playerDataForStudy(int $scriptId): array
    {
        $data = self::playerData($scriptId);
        $data['ast'] = ScriptCourseStudyService::forStudy($data['ast']);
        $script = is_array($data['script'] ?? null) ? $data['script'] : [];
        $data['script'] = [
            'id' => (int)($script['id'] ?? 0),
            'title' => (string)($script['title'] ?? ''),
            'summary' => (string)($script['summary'] ?? ''),
            'version' => (int)($script['version'] ?? 0),
        ];
        return $data;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private static function formatRow(array $row): array
    {
        $status = (int)($row['sclstatus'] ?? 0);
        return [
            'id' => (int)($row['sclid'] ?? 0),
            'title' => (string)($row['scltitle'] ?? ''),
            'subjectId' => (int)($row['sclsubjectid'] ?? 0),
            'summary' => (string)($row['sclsummary'] ?? ''),
            'sourceFormat' => (string)($row['sclsourceformat'] ?? 'json'),
            'schema' => (string)($row['sclschemaversion'] ?? ScriptCourseValidator::SCHEMA),
            'version' => (int)($row['sclversion'] ?? 0),
            'status' => $status,
            'statusText' => match ($status) {
                self::STATUS_PUBLISHED => '已发布',
                self::STATUS_DELETED => '已删除',
                default => '草稿',
            },
            'sceneCount' => (int)($row['sclscenecount'] ?? 0),
            'stepCount' => (int)($row['sclstepcount'] ?? 0),
            'blockCount' => (int)($row['sclblockcount'] ?? 0),
            'creatorId' => (int)($row['sclcreatorid'] ?? 0),
            'updaterId' => (int)($row['sclupdaterid'] ?? 0),
            'createdAt' => self::formatTime((int)($row['sclcreatetime'] ?? 0)),
            'updatedAt' => self::formatTime((int)($row['sclupdatetime'] ?? 0)),
            'publishedAt' => self::formatTime((int)($row['sclpublishtime'] ?? 0)),
        ];
    }

    private static function nextVersion(int $scriptId): int
    {
        $last = Version::getQuery()
            ->where('scvscriptid', $scriptId)
            ->orderBy('scvversion', 'DESC')
            ->first();
        return (int)($last['scvversion'] ?? 0) + 1;
    }

    /**
     * @return array<string,mixed>
     */
    private static function decodeAst(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function encodeJson(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private static function formatTime(int $timestamp): string
    {
        return $timestamp > 0 ? date('Y-m-d H:i', $timestamp) : '';
    }
}
