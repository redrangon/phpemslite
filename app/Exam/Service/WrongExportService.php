<?php

namespace PHPEMS\App\Exam\Service;

use PHPEMS\Lib\Utils\DocxProvider;

/**
 * 错题本 Word 导出。
 *
 * 题干、选项、我的答案排在前，参考答案与解析统一放卷末，方便打印后先做再对答案。
 */
class WrongExportService
{
    /**
     * @param array<int, array<string, mixed>> $rows WrongBookService::rows() 的产出
     * @param array<string, mixed> $meta basic/statusText/typeText/exportTime
     */
    public static function build(array $rows, array $meta = []): string
    {
        $basicName = trim((string)($meta['basic'] ?? ''));
        $statusText = (string)($meta['statusText'] ?? '待重做');
        $typeText = (string)($meta['typeText'] ?? '全部题型');
        $exportTime = (string)($meta['exportTime'] ?? date('Y-m-d H:i'));
        $count = count($rows);

        $blocks = [
            ['text' => '错题本', 'bold' => true, 'size' => 32, 'align' => 'center', 'spacingAfter' => 160],
        ];
        if ($basicName !== '') {
            $blocks[] = ['text' => $basicName, 'size' => 24, 'align' => 'center', 'spacingAfter' => 80];
        }
        $blocks[] = [
            'text' => '范围：' . $statusText . ' · ' . $typeText . '    导出时间：' . $exportTime . '    共 ' . $count . ' 题',
            'size' => 18,
            'align' => 'center',
            'spacingAfter' => 220,
        ];
        $blocks[] = ['text' => '说明：先独立作答，参考答案和解析统一放在卷末。', 'size' => 18, 'spacingAfter' => 220];

        foreach ($rows as $index => $row) {
            $title = ($index + 1) . '. [' . (string)($row['typeName'] ?? '') . ']';
            $pointName = trim((string)($row['pointName'] ?? ''));
            if ($pointName !== '') {
                $title .= ' ' . $pointName;
            }
            $wrongCount = intval($row['wrongCount'] ?? 0);
            if ($wrongCount > 0) {
                $title .= '（累计答错 ' . $wrongCount . ' 次）';
            }
            $blocks[] = ['text' => $title, 'bold' => true, 'size' => 22, 'spacingAfter' => 80];

            $parent = self::plainText((string)($row['parentContent'] ?? ''));
            if ($parent !== '') {
                $blocks[] = ['text' => '材料：' . $parent, 'size' => 20, 'spacingAfter' => 60];
            }
            $blocks[] = ['text' => '题干：' . self::plainText((string)($row['content'] ?? '')), 'size' => 20, 'spacingAfter' => 60];

            if (!empty($row['isChoice'])) {
                foreach ((array)($row['options'] ?? []) as $option) {
                    $blocks[] = [
                        'text' => '    ' . (string)($option['letter'] ?? '') . '. ' . self::plainText((string)($option['text'] ?? '')),
                        'size' => 20,
                        'spacingAfter' => 40,
                    ];
                }
            }

            $lastAnswer = trim((string)($row['lastAnswer'] ?? ''));
            $blocks[] = [
                'text' => '我的答案：' . ($lastAnswer !== '' ? $lastAnswer : '未作答'),
                'size' => 20,
                'spacingAfter' => 180,
            ];
        }

        $blocks[] = ['text' => '参考答案与解析', 'bold' => true, 'size' => 30, 'align' => 'center', 'pageBreak' => true, 'spacingAfter' => 180];
        foreach ($rows as $index => $row) {
            $answer = self::plainText((string)($row['answer'] ?? ''));
            $explain = self::plainText((string)($row['explain'] ?? ''));
            if (!empty($row['isMastery'])) {
                $text = ($index + 1) . '. 答案：本题按掌握情况判定，掌握记为答对，未掌握记为答错';
            } else {
                $text = ($index + 1) . '. 答案：' . ($answer !== '' ? $answer : '（暂无）');
                if ($explain !== '') {
                    $text .= "\n解析：" . $explain;
                }
            }
            $blocks[] = ['text' => $text, 'size' => 20, 'spacingAfter' => 120];
        }

        return DocxProvider::build($blocks, ['footer' => self::watermark()]);
    }

    /**
     * 导出水印：商业版内核存在时取客户名 + 副本编号；开源版没有该类，返回空串。
     */
    private static function watermark(): string
    {
        $class = 'PHPEMS\\Lib\\Private\\BuildMeta';
        if (!class_exists($class)) {
            return '';
        }
        try {
            return (string)(new $class())->watermark();
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * HTML 转纯文本：判断题/题干的 <br>、</p> 换成换行。
     */
    private static function plainText(string $value): string
    {
        if ($value === '') {
            return '';
        }
        $value = preg_replace('/<br\s*\/?>/i', "\n", $value);
        $value = preg_replace('/<\/p>/i', "\n", (string)$value);
        $value = html_entity_decode(strip_tags((string)$value), ENT_QUOTES, 'UTF-8');
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[ \t]+/', ' ', $value);
        $value = preg_replace('/\n{3,}/', "\n\n", (string)$value);
        return trim((string)$value);
    }
}