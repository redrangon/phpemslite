<?php

namespace PHPEMS\App\Exam\Service;

/**
 * 独立答题会话的载荷构建：把试卷配置、抽出的题目和会话元信息拼成一套会话数据。
 *
 * 正式考试由 App\Session::Draw() 直接组装；辅导阶段考试（Coach）没有 basic 场次，
 * 走这里生成同样键名的 examsession* 载荷，前端可以复用同一个答题页。
 */
final class ExamSessionBuilder
{
    /**
     * 试卷总分、时长、及格线是 exam_paper 的独立字段，不属于 examsetting。
     * 抽卷前统一合并，避免会话设置里这三个值全部落到默认 0。
     *
     * @param array<string,mixed> $setting
     * @return array<string,mixed>
     */
    public static function mergePaperMeta(array $setting, int $totalScore, int $totalTime, float $passMark): array
    {
        $setting['totalScore'] = $totalScore;
        $setting['totalTime'] = $totalTime;
        $setting['passMark'] = $passMark;
        return $setting;
    }

    /**
     * @param array<string,mixed> $setting
     * @param array<string,mixed>|array<int,mixed> $score
     * @param array<int,string> $faceList
     * @param array<string,mixed> $questions
     * @return array<string,mixed>
     */
    public static function build(
        string $title,
        array $setting,
        array $score,
        int $scaleModel,
        int $sessionType,
        int $paperType,
        int $paperId,
        int $basicId,
        string $passport,
        array $faceList,
        string $sessionId,
        string $token,
        array $questions,
        ?int $now = null
    ): array {
        return [
            'examsessionfacelist' => $faceList,
            'examsessionpaperid' => $paperId,
            'examsessionpassport' => $passport,
            'examsessionplanid' => 0,
            'examsessionbasicid' => $basicId,
            'examsessiontype' => $sessionType === 2 ? 2 : 1,
            'examsession' => $title,
            'examsessionstarttime' => $now ?? TIME,
            'examsessionid' => $sessionId,
            'examsessiontoken' => $token,
            'examsessionsetting' => json_encode([
                'totalScore' => $setting['totalScore'] ?? 0,
                'totalTime' => $setting['totalTime'] ?? 0,
                'passMark' => $setting['passMark'] ?? 0,
                // 与正式考试口径保持一致：试卷未配置时按关闭处理
                'shuffleOptions' => (int)($setting['shuffleOptions'] ?? 0) === 1 ? 1 : 0,
                'questionTypeSort' => $setting['questionTypeSort'] ?? ($setting['lite'] ?? []),
                'scaleModel' => $scaleModel,
                'type' => $paperType,
                'questionTypes' => $setting['questionTypes'] ?? [],
                'questionScore' => $score,
            ], JSON_UNESCAPED_UNICODE),
            'examsessionquestion' => json_encode($questions, JSON_UNESCAPED_UNICODE),
            'examsessionip' => \PHPEMS\Lib\Utils\Env::getClientIp(),
            'examsessionclient' => \PHPEMS\Lib\Utils\Env::getClientEnv(),
        ];
    }

    /**
     * 会话 token：与正式考试同一算法，前端只透传 sessionId，服务端重算校验。
     *
     * 算法已从 md5 换成带盐 HMAC-SHA256，具体实现与存量兼容见 ExamToken。
     */
    public static function token(string $sessionId, string $salt): string
    {
        return ExamToken::make($sessionId, $salt);
    }

    /**
     * 把 drawPaper 的「题型 => {questions, rowsQuestions}」分组摊平成
     * 「题型 => [题目...]」，同时剥离参考答案、按需打乱选择题选项。
     *
     * 正式考试与辅导阶段考试共用同一份下发结构，前端答题页才能复用。
     *
     * @param array<int|string,array<string,mixed>> $groups
     * @param array<int|string,array<string,mixed>> $questionTypes
     * @return array<int|string,array<int,array<string,mixed>>>
     */
    public static function flatten(array $groups, int $changesequence, bool $shuffleOptions, string $sessionId, array $questionTypes): array
    {
        $formated = [];
        foreach ($groups as $key => $sessionQuestions) {
            if (!empty($sessionQuestions['questions']) && is_array($sessionQuestions['questions'])) {
                $tmp = $sessionQuestions['questions'];
                if ($changesequence) {
                    shuffle($tmp);
                }
                $formated[$key] = [];
                foreach ($tmp as $question) {
                    $formated[$key][] = self::formatDisplayQuestion($question, $questionTypes, $shuffleOptions, $sessionId);
                }
            }
            if (!empty($sessionQuestions['rowsQuestions']) && is_array($sessionQuestions['rowsQuestions'])) {
                $tmp = $sessionQuestions['rowsQuestions'];
                if ($changesequence) {
                    shuffle($tmp);
                }
                foreach ($tmp as $rows) {
                    $parent = (array)($rows['question'] ?? []);
                    // 父题只作为题干下发，参考答案同样不能带出去
                    unset($parent['questionanswer']);
                    foreach ((array)($rows['children'] ?? []) as $index => $question) {
                        $question['parent'] = $parent;
                        $question['childindex'] = $index;
                        $formated[$key][] = self::formatDisplayQuestion($question, $questionTypes, $shuffleOptions, $sessionId);
                    }
                }
            }
        }
        return $formated;
    }

    /**
     * 组装单条下发题：剥离参考答案，按需打乱选择题的选项展示顺序。
     *
     * 选项文本本身带“A. ”“B. ”前缀（题库录入习惯），所以这里不重写文本，
     * 只重排顺序并给出 optionletters（展示位置 -> 原始字母）。选项字母与内容
     * 始终一致，前端提交的仍是原始字母，判题与成绩解析都不受影响。
     *
     * @param array<string,mixed> $question
     * @param array<int|string,array<string,mixed>> $questionTypes
     * @return array<string,mixed>
     */
    public static function formatDisplayQuestion(array $question, array $questionTypes, bool $shuffleOptions, string $sessionId): array
    {
        // 考试进行中不下发正确答案：成绩解析走交卷后的历史接口
        unset($question['questionanswer']);
        if (!$shuffleOptions) {
            return $question;
        }

        $options = $question['questionhtml'] ?? null;
        if (!is_array($options) || count($options) < 2) {
            return $question;
        }
        $typeId = (int)($question['questiontype'] ?? 0);
        $choice = (int)($questionTypes[$typeId]['questchoice'] ?? 0);
        // 只处理单选/多选/不定项；判断题、填空题、主观题保持原样
        if (!in_array($choice, [1, 2, 3], true)) {
            return $question;
        }

        $options = array_values($options);
        $letters = [];
        foreach (array_keys($options) as $index) {
            $letters[$index] = self::optionLetter($index);
        }
        $shuffled = self::shuffleOptionOrder($options, $letters, $sessionId . ':' . $typeId . ':' . (int)($question['questionid'] ?? 0));
        return array_replace($question, $shuffled);
    }

    /**
     * 按种子做确定性乱序：同一会话刷新后顺序不变，不同会话顺序不同。
     *
     * @param array<int,string> $options 原始顺序的选项文本
     * @param array<int,string> $letters 与 $options 同序的字母
     * @return array{questionhtml:array<int,string>,optionletters:array<int,string>}
     */
    private static function shuffleOptionOrder(array $options, array $letters, string $seed): array
    {
        $natural = array_keys($options);
        $keys = [];
        foreach ($natural as $index) {
            // 文本参与哈希：选项文本重复时也能得到稳定且互不相同的排序键
            $keys[$index] = hash('sha256', $seed . ':' . $letters[$index] . ':' . (string)$options[$index]);
        }
        $order = $natural;
        usort($order, static function (int $a, int $b) use ($keys): int {
            return strcmp($keys[$a], $keys[$b]);
        });
        // 哈希排序碰巧得到原顺序时把首项挪到末尾，保证至少发生变化
        if ($order === $natural) {
            $first = array_shift($order);
            $order[] = $first;
        }
        $html = [];
        $newLetters = [];
        foreach ($order as $index) {
            $html[] = $options[$index];
            $newLetters[] = $letters[$index];
        }
        return ['questionhtml' => $html, 'optionletters' => $newLetters];
    }

    private static function optionLetter(int $index): string
    {
        return $index < 26 ? chr(65 + $index) : 'X' . ($index + 1);
    }
}