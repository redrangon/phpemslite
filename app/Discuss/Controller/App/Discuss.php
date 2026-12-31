<?php

namespace PHPEMS\App\Discuss\Controller\App;

use PHPEMS\App\Discuss\Service\DiscussService;
use PHPEMS\Lib\Core\Request\RequestInterface;
use PHPEMS\Lib\Rules\Controller;
use PHPEMS\Lib\Rules\ControllerInterface;

/**
 * 学员端讨论接口：练习页某道题的留言列表、发布、删除自己的留言。
 *
 * 所有动作都会先校验「考场 + 知识点 + 题目」上下文和本人已作答。
 */
class Discuss extends Controller implements ControllerInterface
{
    static protected array $publicFlows = ['Auth', 'Json'];

    public function __construct(protected RequestInterface $request)
    {
        parent::__construct($this->request);
    }

    static public function getRoutes(): array
    {
        return [
            'index' => 'Index',
            'list' => 'List',
            'create' => 'Create',
            'delete' => 'Delete',
        ];
    }

    static public function withFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $flows */
        $flows = [];
        return $flows[$action] ?? static::$publicFlows;
    }

    static public function withOutFlows($action = 'index'): array
    {
        /** @var array<string, array<int, string>> $outFlows */
        $outFlows = [];
        return $outFlows[$action] ?? [];
    }

    public function Index(): array
    {
        return [
            'maxLength' => DiscussService::MAX_CONTENT_LENGTH,
            'auditNotice' => '留言提交后需审核通过才会对其他人展示',
        ];
    }

    /**
     * 某道题的讨论列表。
     */
    public function List(): array
    {
        $user = $this->request->getUser();
        return DiscussService::list(
            intval($user?->userid),
            intval($this->request->basicId ?? 0),
            intval($this->request->pointId ?? 0),
            intval($this->request->questionId ?? 0),
            intval($this->request->page ?? 1),
            intval($this->request->limit ?? 20)
        );
    }

    /**
     * 发布留言或回复，统一进待审核。
     */
    public function Create(): array
    {
        $user = $this->request->getUser();
        return DiscussService::create(
            intval($user?->userid),
            intval($this->request->basicId ?? 0),
            intval($this->request->pointId ?? 0),
            intval($this->request->questionId ?? 0),
            (string)($this->request->content ?? ''),
            intval($this->request->parentId ?? 0)
        );
    }

    /**
     * 作者删除自己的留言（软删）。
     */
    public function Delete(): array
    {
        $user = $this->request->getUser();
        return DiscussService::deleteOwn(
            intval($user?->userid),
            intval($this->request->basicId ?? 0),
            intval($this->request->questionId ?? 0),
            intval($this->request->postId ?? 0)
        );
    }
}