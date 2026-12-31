<?php

namespace PHPEMS\App\Discuss\Service;

use PHPEMS\App\Discuss\Service\Model\Audit;
use PHPEMS\App\Discuss\Service\Model\Post;
use PHPEMS\App\Exam\Service\AnswerService;
use PHPEMS\App\Exam\Service\Model\Basic;
use PHPEMS\App\Exam\Service\Model\Question;
use PHPEMS\App\Exam\Service\Model\Relation;
use PHPEMS\App\User\Service\Model\User;
use PHPEMS\Lib\Utils\Env;

/**
 * 课后练习讨论服务。
 *
 * 讨论按「考场 + 知识点 + 题目」隔离，只有本题已作答的学员才能查看与发言；
 * 全部留言先进待审核，公开列表只吐已通过的留言（先审后发）。
 */
class DiscussService
{
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;
    public const STATUS_DELETED = 3;

    public const MAX_CONTENT_LENGTH = 500;
    private const PAGE_SIZE = 20;
    private const RATE_WINDOW = 600;
    private const RATE_LIMIT = 5;

    /** 留言列表通用字段 */
    private const POST_FIELDS = [
        'discussid', 'discussbasicid', 'discussquestionid', 'discusspointid',
        'discussuserid', 'discussparentid', 'discusscontent', 'discussstatus',
        'discussaudituserid', 'discussaudittime', 'discussauditnote',
        'discusscreatetime',
    ];

    /**
     * 校验讨论上下文：知识点属于考场、题目属于知识点、且本人已作答。
     *
     * 不信任前端传的 basicId / pointId / questionId，三者关系全部回查。
     *
     * @return array{basic:Basic, question:Question, pointId:int, questionId:int}
     */
    public static function context(int $userId, int $basicId, int $pointId, int $questionId): array
    {
        $basic = $basicId > 0 ? Basic::find($basicId) : null;
        if (!$basic || intval($basic->basicid ?? 0) <= 0) {
            error('考场不存在', 404, 'exam.discuss_basic_not_found');
        }

        $pointIds = self::basicPointIds($basic);
        if ($pointId <= 0 || !in_array($pointId, $pointIds, true)) {
            error('知识点不属于当前考场', 400, 'exam.discuss_point_invalid');
        }

        $question = $questionId > 0 ? Question::find($questionId) : null;
        if (!$question || intval($question->questionid ?? 0) <= 0) {
            error('题目不存在', 404, 'exam.discuss_question_not_found');
        }

        // 材料题子题在关系表里挂的是父题，校验时回溯到父题
        $rootQuestionId = intval($question->questionparent ?? 0) > 0
            ? intval($question->questionparent)
            : $questionId;
        $relation = Relation::getQuery()
            ->where('qkpointid', $pointId)
            ->where('qkquestionid', $rootQuestionId)
            ->first();
        if (!$relation) {
            error('题目不属于当前知识点', 400, 'exam.discuss_question_not_found');
        }

        $states = AnswerService::states($userId, $basicId, $pointId);
        if (intval($states[$questionId]['attempts'] ?? 0) <= 0) {
            error('请先提交本题答案后再参与讨论', 403, 'exam.discuss_not_answered');
        }

        return [
            'basic' => $basic,
            'question' => $question,
            'pointId' => $pointId,
            'questionId' => $questionId,
        ];
    }

    /**
     * 讨论列表：一级留言只出已通过，回复只出已通过；
     * 另带回本人待审核 / 未通过的留言，便于作者看审核进度。
     *
     * @return array<string, mixed>
     */
    public static function list(int $userId, int $basicId, int $pointId, int $questionId, int $page = 1, int $limit = self::PAGE_SIZE): array
    {
        self::context($userId, $basicId, $pointId, $questionId);

        $page = max(1, $page);
        $limit = max(1, min(50, $limit));
        $offset = ($page - 1) * $limit;

        $baseQuery = static fn() => Post::getQuery()
            ->where('discussbasicid', $basicId)
            ->where('discussquestionid', $questionId);

        $total = $baseQuery()
            ->where('discussparentid', 0)
            ->where('discussstatus', self::STATUS_APPROVED)
            ->count('discussid');

        $rows = $baseQuery()
            ->select(self::POST_FIELDS)
            ->where('discussparentid', 0)
            ->where('discussstatus', self::STATUS_APPROVED)
            ->orderBy('discusscreatetime', 'DESC')
            ->orderBy('discussid', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();

        $items = self::formatPosts($rows);
        $postIds = array_column($rows, 'discussid');
        if ($postIds) {
            $replyRows = $baseQuery()
                ->select(self::POST_FIELDS)
                ->whereIn('discussparentid', $postIds)
                ->where('discussstatus', self::STATUS_APPROVED)
                ->orderBy('discusscreatetime', 'ASC')
                ->orderBy('discussid', 'ASC')
                ->get();
            $replyMap = [];
            foreach (self::formatPosts($replyRows) as $reply) {
                $replyMap[intval($reply['parentId'])][] = $reply;
            }
            foreach ($items as &$item) {
                $item['replies'] = $replyMap[intval($item['id'])] ?? [];
            }
            unset($item);
        }

        return [
            'total' => intval($total),
            'items' => $items,
            'mine' => self::mine($userId, $basicId, $questionId),
            'page' => $page,
            'limit' => $limit,
            'hasMore' => $offset + count($rows) < intval($total),
            'maxLength' => self::MAX_CONTENT_LENGTH,
            'auditNotice' => '留言提交后需审核通过才会对其他人展示',
        ];
    }

    /**
     * 发布一级留言或回复，一律进待审核。
     *
     * @return array{id:int,message:string,status:int,statusText:string}
     */
    public static function create(int $userId, int $basicId, int $pointId, int $questionId, string $content, int $parentId = 0): array
    {
        self::context($userId, $basicId, $pointId, $questionId);

        $content = trim(strip_tags($content));
        $length = mb_strlen($content, 'UTF-8');
        if ($length <= 0) {
            error('留言内容不能为空', 400, 'exam.discuss_content_invalid');
        }
        if ($length > self::MAX_CONTENT_LENGTH) {
            error('留言不能超过 ' . self::MAX_CONTENT_LENGTH . ' 字', 400, 'exam.discuss_content_invalid');
        }

        $now = time();
        $recent = Post::getQuery()
            ->where('discussuserid', $userId)
            ->where('discussbasicid', $basicId)
            ->where('discusscreatetime', '>=', $now - self::RATE_WINDOW)
            ->count('discussid');
        if ($recent >= self::RATE_LIMIT) {
            error('操作太频繁，请稍后再试', 429, 'exam.discuss_rate_limited');
        }

        $parentId = max(0, $parentId);
        if ($parentId > 0) {
            $parent = Post::getQuery()
                ->where('discussid', $parentId)
                ->where('discussbasicid', $basicId)
                ->where('discussquestionid', $questionId)
                ->where('discussparentid', 0)
                ->where('discussstatus', self::STATUS_APPROVED)
                ->first();
            if (!$parent) {
                error('只能回复已通过审核的一级留言', 400, 'exam.discuss_parent_invalid');
            }
        }

        $id = Post::getQuery()->insert([
            'discussbasicid' => $basicId,
            'discussquestionid' => $questionId,
            'discusspointid' => $pointId,
            'discussuserid' => $userId,
            'discussparentid' => $parentId,
            'discusscontent' => $content,
            'discussstatus' => self::STATUS_PENDING,
            'discussaudituserid' => 0,
            'discussaudittime' => 0,
            'discussauditnote' => '',
            'discussip' => Env::getClientIp(),
            'discussua' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'discusscreatetime' => $now,
            'discussupdatetime' => $now,
            'discussdeletetime' => 0,
        ]);

        return [
            'id' => intval($id),
            'message' => '留言已提交，审核通过后展示',
            'status' => self::STATUS_PENDING,
            'statusText' => self::statusText(self::STATUS_PENDING),
        ];
    }

    /**
     * 作者删除自己的留言，只做软删，保留审核追溯。
     *
     * @return array{message:string}
     */
    public static function deleteOwn(int $userId, int $basicId, int $questionId, int $postId): array
    {
        if ($userId <= 0 || $postId <= 0) {
            error('留言不存在', 404, 'exam.discuss_not_found');
        }
        $post = Post::getQuery()
            ->where('discussid', $postId)
            ->where('discussuserid', $userId)
            ->where('discussbasicid', $basicId)
            ->where('discussquestionid', $questionId)
            ->first();
        if (!$post || intval($post['discussstatus'] ?? 0) === self::STATUS_DELETED) {
            error('留言不存在或已删除', 404, 'exam.discuss_not_found');
        }

        $now = time();
        Post::getQuery()->where('discussid', $postId)->update([
            'discussstatus' => self::STATUS_DELETED,
            'discussupdatetime' => $now,
            'discussdeletetime' => $now,
        ]);

        return ['message' => '留言已删除'];
    }

    /**
     * 后台审核队列，可按状态与关键词筛选。
     *
     * @param array{status?:mixed, keyword?:mixed} $filter
     * @return array<string, mixed>
     */
    public static function adminList(array $filter = [], int $page = 1, int $limit = 30): array
    {
        $page = max(1, $page);
        $limit = max(1, min(200, $limit));
        $offset = ($page - 1) * $limit;

        $build = function () use ($filter) {
            $query = Post::getQuery();
            $status = $filter['status'] ?? null;
            if ($status !== null && $status !== '' && intval($status) >= 0) {
                $query->where('discussstatus', intval($status));
            }
            $keyword = trim((string)($filter['keyword'] ?? ''));
            if ($keyword !== '') {
                $query->where('discusscontent', 'like', '%' . $keyword . '%');
            }
            return $query;
        };

        $total = $build()->count('discussid');
        $rows = $build()
            ->select(self::POST_FIELDS)
            ->orderBy('discusscreatetime', 'DESC')
            ->orderBy('discussid', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();

        $userMap = self::userMap(array_column($rows, 'discussuserid'));
        $questionMap = self::questionMap(array_column($rows, 'discussquestionid'));
        $basicMap = self::basicMap(array_column($rows, 'discussbasicid'));

        $items = [];
        foreach ($rows as $row) {
            $status = intval($row['discussstatus'] ?? 0);
            $items[] = [
                'id' => intval($row['discussid']),
                'basicId' => intval($row['discussbasicid']),
                'basic' => $basicMap[intval($row['discussbasicid'])] ?? '',
                'pointId' => intval($row['discusspointid']),
                'questionId' => intval($row['discussquestionid']),
                'parentId' => intval($row['discussparentid']),
                'content' => (string)($row['discusscontent'] ?? ''),
                'username' => $userMap[intval($row['discussuserid'])] ?? '同学',
                'question' => self::excerpt($questionMap[intval($row['discussquestionid'])] ?? ''),
                'status' => $status,
                'statusText' => self::statusText($status),
                'auditNote' => (string)($row['discussauditnote'] ?? ''),
                'auditTime' => intval($row['discussaudittime'] ?? 0) > 0
                    ? date('Y-m-d H:i', intval($row['discussaudittime']))
                    : '',
                'time' => intval($row['discusscreatetime'] ?? 0) > 0
                    ? date('Y-m-d H:i', intval($row['discusscreatetime']))
                    : '',
            ];
        }

        return [
            'total' => intval($total),
            'pending' => self::pendingCount(),
            'items' => $items,
            'page' => $page,
            'limit' => $limit,
            'hasMore' => $offset + count($rows) < intval($total),
            'statusMap' => [
                self::STATUS_PENDING => self::statusText(self::STATUS_PENDING),
                self::STATUS_APPROVED => self::statusText(self::STATUS_APPROVED),
                self::STATUS_REJECTED => self::statusText(self::STATUS_REJECTED),
                self::STATUS_DELETED => self::statusText(self::STATUS_DELETED),
            ],
        ];
    }

    public static function pendingCount(): int
    {
        return intval(Post::getQuery()->where('discussstatus', self::STATUS_PENDING)->count('discussid'));
    }

    /**
     * 审核一条留言：1 通过、2 拒绝、3 撤销审核（回到待审核）。
     *
     * @return array<string, mixed>
     */
    public static function audit(int $adminId, int $postId, int $action, string $note = ''): array
    {
        if ($adminId <= 0 || $postId <= 0 || !in_array($action, [1, 2, 3], true)) {
            error('审核参数不正确', 400, 'exam.discuss_audit_invalid');
        }
        $post = Post::getQuery()->where('discussid', $postId)->first();
        if (!$post) {
            error('留言不存在', 404, 'exam.discuss_not_found');
        }

        return self::applyAudit($adminId, $post, $action, $note, true);
    }

    /**
     * 批量审核：只处理选中且在状态允许范围内的记录，其余计入跳过。
     *
     * @param array<int, mixed> $postIds
     * @return array<string, mixed>
     */
    public static function batchAudit(int $adminId, array $postIds, int $action): array
    {
        if ($adminId <= 0 || !in_array($action, [1, 3], true)) {
            error('批量审核参数不正确', 400, 'exam.discuss_audit_invalid');
        }

        $ids = [];
        foreach ($postIds as $postId) {
            $postId = intval($postId);
            if ($postId > 0) {
                $ids[$postId] = $postId;
            }
        }
        $ids = array_values($ids);
        if (!$ids) {
            error('请先选择留言', 400, 'exam.discuss_batch_invalid');
        }
        if (count($ids) > 200) {
            error('单次最多处理 200 条留言', 400, 'exam.discuss_batch_invalid');
        }

        $rowMap = [];
        foreach (Post::getQuery()->whereIn('discussid', $ids)->get() as $row) {
            $rowMap[intval($row['discussid'])] = $row;
        }

        $success = 0;
        $skipped = 0;
        foreach ($ids as $postId) {
            if (!isset($rowMap[$postId])) {
                $skipped++;
                continue;
            }
            $status = intval($rowMap[$postId]['discussstatus'] ?? 0);
            $eligible = $action === 1
                ? $status === self::STATUS_PENDING
                : in_array($status, [self::STATUS_APPROVED, self::STATUS_REJECTED], true);
            if (!$eligible) {
                $skipped++;
                continue;
            }
            $result = self::applyAudit($adminId, $rowMap[$postId], $action, '', false);
            if (!empty($result['ok'])) {
                $success++;
            } else {
                $skipped++;
            }
        }

        $message = ($action === 1 ? '批量通过完成' : '批量撤销完成') . '，成功 ' . $success . ' 条';
        if ($skipped > 0) {
            $message .= '，跳过 ' . $skipped . ' 条';
        }

        return [
            'message' => $message,
            'successCount' => $success,
            'skippedCount' => $skipped,
            'pending' => self::pendingCount(),
        ];
    }

    public static function statusText(int $status): string
    {
        return match ($status) {
            self::STATUS_APPROVED => '已通过',
            self::STATUS_REJECTED => '未通过',
            self::STATUS_DELETED => '已删除',
            default => '审核中',
        };
    }

    /**
     * 单条 / 批量共用的审核落库逻辑。
     *
     * @param array<string, mixed> $post
     * @return array<string, mixed>
     */
    private static function applyAudit(int $adminId, array $post, int $action, string $note = '', bool $strict = true): array
    {
        $postId = intval($post['discussid'] ?? 0);
        $current = intval($post['discussstatus'] ?? 0);
        $note = mb_substr(trim($note), 0, 200);

        if ($action === 3) {
            if (!in_array($current, [self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
                if ($strict) {
                    error('只能撤销已通过或未通过的留言', 400, 'exam.discuss_audit_invalid');
                }
                return ['ok' => false, 'message' => '状态不允许撤销'];
            }
            $status = self::STATUS_PENDING;
            $logAction = 4;
            $logNote = '撤销审核（原状态：' . self::statusText($current) . '）';
            $message = '已撤销审核，留言回到待审核';
        } else {
            if ($current !== self::STATUS_PENDING) {
                if ($strict) {
                    error('只能审核待审核留言', 400, 'exam.discuss_audit_invalid');
                }
                return ['ok' => false, 'message' => '状态不允许审核'];
            }
            $status = $action === 1 ? self::STATUS_APPROVED : self::STATUS_REJECTED;
            $logAction = $action;
            $logNote = $note;
            $message = $action === 1 ? '已通过审核' : '已拒绝并记录原因';
        }

        $now = time();
        $update = $action === 3
            ? [
                'discussstatus' => $status,
                'discussaudituserid' => 0,
                'discussaudittime' => 0,
                'discussauditnote' => '',
                'discussupdatetime' => $now,
            ]
            : [
                'discussstatus' => $status,
                'discussaudituserid' => $adminId,
                'discussaudittime' => $now,
                'discussauditnote' => $note,
                'discussupdatetime' => $now,
            ];
        Post::getQuery()->where('discussid', $postId)->update($update);

        Audit::getQuery()->insert([
            'auditpostid' => $postId,
            'auditadminid' => $adminId,
            'auditaction' => $logAction,
            'auditnote' => $logNote,
            'audittime' => $now,
        ]);

        return [
            'ok' => true,
            'message' => $message,
            'status' => $status,
            'statusText' => self::statusText($status),
        ];
    }

    /**
     * 本人待审核 / 未通过的留言。
     *
     * @return array<int, array<string, mixed>>
     */
    private static function mine(int $userId, int $basicId, int $questionId): array
    {
        $rows = Post::getQuery()
            ->select([
                'discussid', 'discussparentid', 'discusscontent', 'discussstatus',
                'discussauditnote', 'discusscreatetime',
            ])
            ->where('discussuserid', $userId)
            ->where('discussbasicid', $basicId)
            ->where('discussquestionid', $questionId)
            ->whereIn('discussstatus', [self::STATUS_PENDING, self::STATUS_REJECTED])
            ->orderBy('discusscreatetime', 'DESC')
            ->orderBy('discussid', 'DESC')
            ->get();

        $items = [];
        foreach ($rows as $row) {
            $status = intval($row['discussstatus'] ?? 0);
            $items[] = [
                'id' => intval($row['discussid']),
                'parentId' => intval($row['discussparentid']),
                'content' => (string)($row['discusscontent'] ?? ''),
                'status' => $status,
                'statusText' => self::statusText($status),
                'auditNote' => (string)($row['discussauditnote'] ?? ''),
                'time' => intval($row['discusscreatetime'] ?? 0) > 0
                    ? date('Y-m-d H:i', intval($row['discusscreatetime']))
                    : '',
            ];
        }

        return $items;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private static function formatPosts(array $rows): array
    {
        $userMap = self::userMap(array_column($rows, 'discussuserid'));
        $items = [];
        foreach ($rows as $row) {
            $userId = intval($row['discussuserid']);
            $items[] = [
                'id' => intval($row['discussid']),
                'parentId' => intval($row['discussparentid']),
                'content' => (string)($row['discusscontent'] ?? ''),
                'username' => $userMap[$userId] ?? '同学',
                'time' => intval($row['discusscreatetime'] ?? 0) > 0
                    ? date('Y-m-d H:i', intval($row['discusscreatetime']))
                    : '',
                'status' => intval($row['discussstatus'] ?? 0),
            ];
        }

        return $items;
    }

    /**
     * 作者昵称映射（userid => username）。
     *
     * @param array<int, mixed> $ids
     * @return array<int, string>
     */
    private static function userMap(array $ids): array
    {
        $ids = self::intIds($ids);
        if (!$ids) {
            return [];
        }
        $rows = User::getQuery()->select(['userid', 'username'])->whereIn('userid', $ids)->get();

        return array_column($rows, 'username', 'userid');
    }

    /**
     * @param array<int, mixed> $ids
     * @return array<int, string>
     */
    private static function questionMap(array $ids): array
    {
        $ids = self::intIds($ids);
        if (!$ids) {
            return [];
        }
        $rows = Question::getQuery()->select(['questionid', 'question'])->whereIn('questionid', $ids)->get();

        return array_column($rows, 'question', 'questionid');
    }

    /**
     * @param array<int, mixed> $ids
     * @return array<int, string>
     */
    private static function basicMap(array $ids): array
    {
        $ids = self::intIds($ids);
        if (!$ids) {
            return [];
        }
        $rows = Basic::getQuery()->select(['basicid', 'basic'])->whereIn('basicid', $ids)->get();

        return array_column($rows, 'basic', 'basicid');
    }

    /**
     * @param array<int, mixed> $ids
     * @return array<int, int>
     */
    private static function intIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * 考场关联的知识点 ID（basicpoint 是「章节 => 知识点列表」的两层结构）。
     *
     * @return array<int, int>
     */
    private static function basicPointIds(Basic $basic): array
    {
        $raw = $basic->basicpoint ?? [];
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        $ids = [];
        foreach ((array)$raw as $group) {
            foreach ((array)$group as $pointId) {
                $ids[] = intval($pointId);
            }
        }

        return array_values(array_unique($ids));
    }

    private static function excerpt(string $text): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags($text)));

        return mb_substr($text, 0, 80, 'UTF-8');
    }
}