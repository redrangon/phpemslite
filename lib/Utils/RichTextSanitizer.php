<?php

namespace PHPEMS\Lib\Utils;

/**
 * 富文本统一净化入口。
 *
 * 约定：
 * - rich() 只用于确实需要渲染 HTML 的后台/导入内容；
 * - plain() 用于讨论、留言等普通文本；
 * - url() 用于 href/src/poster 等单链接字段；
 * - 无法净化时按纯文本输出，宁可丢格式也不放行原始 HTML。
 */
final class RichTextSanitizer
{
    private const HTML_ALLOWED = 'p[style],br,strong,b,em,i,u,s,strike,sub,sup,h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],ul[style],ol[style],li[style],blockquote[style],pre,code,div[style],span[style],font[color],a[href|target|rel|title],img[src|alt|width|height|style|title],table[border|cellpadding|cellspacing|style],thead,tbody,tr,td[colspan|rowspan|style],th[colspan|rowspan|style],hr';

    private const CSS_ALLOWED = 'color,background-color,text-align,font-size,font-weight,width,height';

    private const VIDEO_ATTRS = [
        'src', 'poster', 'width', 'height', 'controls', 'preload',
        'muted', 'loop', 'autoplay', 'playsinline',
    ];

    private const SOURCE_ATTRS = ['src', 'type', 'media'];
    private const TRACK_ATTRS = ['src', 'kind', 'srclang', 'label', 'default'];

    private const SVG_ELEMENTS = [
        'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline',
        'polygon', 'text', 'tspan', 'title', 'desc', 'defs',
        'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask',
        'pattern',
    ];

    private const SVG_ATTRS = [
        'viewbox', 'width', 'height', 'preserveaspectratio', 'xmlns',
        'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-dasharray', 'stroke-dashoffset', 'opacity', 'fill-opacity',
        'stroke-opacity', 'transform', 'd', 'cx', 'cy', 'r', 'rx', 'ry',
        'x', 'y', 'x1', 'y1', 'x2', 'y2', 'points', 'font-size',
        'font-family', 'font-weight', 'text-anchor', 'dominant-baseline',
        'dx', 'dy', 'rotate', 'offset', 'stop-color', 'stop-opacity',
        'clip-path', 'mask',
    ];

    private const MATH_ELEMENTS = [
        'math', 'mrow', 'mi', 'mn', 'mo', 'mtext', 'msup', 'msub',
        'msubsup', 'mfrac', 'msqrt', 'mroot', 'mtable', 'mtr', 'mtd',
        'mspace', 'munder', 'mover', 'munderover', 'mphantom', 'menclose',
    ];

    private const MATH_ATTRS = [
        'xmlns', 'display', 'mathvariant', 'displaystyle', 'scriptlevel',
        'mathcolor', 'mathbackground', 'mathsize', 'stretchy', 'fence',
        'separator', 'lspace', 'rspace', 'largeop', 'movablelimits',
        'symmetric', 'minsize', 'maxsize', 'accent', 'accentunder',
        'columnalign', 'rowalign', 'columnlines', 'rowlines', 'columnalign',
        'rowalign', 'columnspacing', 'rowspacing', 'framespacing',
        'linethickness', 'bevelled', 'lquote', 'rquote', 'notation',
        'columnalign', 'rowalign', 'columnwidth', 'rowwidth',
    ];

    private static ?\HTMLPurifier $purifier = null;

    private function __construct()
    {
    }

    /**
     * 净化允许渲染的富文本。
     */
    public static function rich(?string $html): string
    {
        $html = (string)($html ?? '');
        if (trim($html) === '') {
            return '';
        }

        $tokens = [];
        $protected = self::protectSpecialTags($html, $tokens);

        try {
            $clean = self::purifier()->purify($protected);
        } catch (\Throwable $e) {
            return nl2br(htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return trim(self::restoreSpecialTags($clean, $tokens));
    }

    /**
     * 服务端渲染 Markdown，并复用同一 HTML 白名单。
     */
    public static function markdown(?string $text): string
    {
        $text = (string)($text ?? '');
        if (trim($text) === '') {
            return '';
        }

        try {
            $html = (new \cebe\markdown\Markdown())->parse($text);
        } catch (\Throwable $e) {
            return nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return self::rich($html);
    }

    /**
     * GitHub 风格 Markdown，支持表格、任务列表等扩展语法。
     */
    public static function githubMarkdown(?string $text): string
    {
        $text = (string)($text ?? '');
        if (trim($text) === '') {
            return '';
        }

        try {
            $html = (new \cebe\markdown\GithubMarkdown())->parse($text);
        } catch (\Throwable $e) {
            return nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return self::rich($html);
    }

    /**
     * 普通文本：不允许残留任何标签，保留换行。
     */
    public static function plain(?string $text): string
    {
        $text = (string)($text ?? '');
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        return trim($text);
    }

    /**
     * 校验单个链接字段，只允许 http/https/mailto/tel 与站内相对地址。
     */
    public static function url(?string $url): string
    {
        $url = trim((string)($url ?? ''));
        if ($url === '') {
            return '';
        }
        // 先解码 HTML 实体，避免 &#106;avascript: 这类绕过。
        $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('/[\x00-\x20]/', $url)) {
            // RFC 3986 不允许裸空白和控制字符；全部移除，避免 java\nscript: 之类的绕过。
            $url = (string)preg_replace('/[\x00-\x20]+/', '', $url);
        }
        if (preg_match('/^(?:javascript|vbscript|data|file):/i', $url)) {
            return '';
        }
        if (str_starts_with($url, '//') || str_starts_with($url, '\\\\')) {
            return '';
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme !== null && $scheme !== false) {
            return in_array(strtolower((string)$scheme), ['http', 'https', 'mailto', 'tel'], true)
                ? $url
                : '';
        }

        return $url;
    }

    private static function purifier(): \HTMLPurifier
    {
        if (self::$purifier instanceof \HTMLPurifier) {
            return self::$purifier;
        }

        $config = \HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', self::HTML_ALLOWED);
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('CSS.AllowedProperties', self::CSS_ALLOWED);
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
            'tel' => true,
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.TargetNoopener', true);
        $config->set('HTML.TargetNoreferrer', true);
        $config->set('Cache.DefinitionImpl', null);

        self::$purifier = new \HTMLPurifier($config);

        return self::$purifier;
    }

    /**
     * 把 video/svg/math 暂存起来，避开 HTMLPurifier 对未知标签的直接丢弃。
     * 恢复前会用 DOM 白名单重新清洗，事件属性、脚本、外链引用一律移除。
     */
    private static function protectSpecialTags(string $html, array &$tokens): string
    {
        $hash = substr(hash('sha256', $html . microtime(true) . random_int(0, PHP_INT_MAX)), 0, 12);
        $index = 0;

        $patterns = [
            '~<(video)\b[^>]*>.*?</\1\s*>~is',
            '~<(video)\b[^>]*/\s*>~is',
            '~<(svg)\b[^>]*>.*?</\1\s*>~is',
            '~<(svg)\b[^>]*/\s*>~is',
            '~<(math)\b[^>]*>.*?</\1\s*>~is',
            '~<(math)\b[^>]*/\s*>~is',
        ];

        foreach ($patterns as $pattern) {
            $html = preg_replace_callback($pattern, function (array $match) use (&$tokens, &$index, $hash): string {
                $tag = strtolower($match[1]);
                $token = 'PHPEMS_RICH_SPECIAL_' . $hash . '_' . $index++;
                $tokens[$token] = self::sanitizeSpecialTag($match[0], $tag);
                return $token;
            }, $html);
        }

        return $html;
    }

    private static function restoreSpecialTags(string $html, array $tokens): string
    {
        if (!$tokens) {
            return $html;
        }

        return strtr($html, $tokens);
    }

    private static function sanitizeSpecialTag(string $html, string $tag): string
    {
        $dom = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            @$dom->loadHTML(
                '<?xml encoding="UTF-8"><div id="phpems-rich-root">' . $html . '</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $root = null;
        foreach ($dom->getElementsByTagName('div') as $div) {
            if ($div->getAttribute('id') === 'phpems-rich-root') {
                $root = $div;
                break;
            }
        }
        if (!$root) {
            return '';
        }

        $target = null;
        foreach ($root->getElementsByTagName($tag) as $element) {
            if ($element->parentNode === $root) {
                $target = $element;
                break;
            }
        }
        if (!$target) {
            return '';
        }

        self::cleanSpecialNode($target, $tag);

        return trim((string)$dom->saveHTML($target));
    }

    private static function cleanSpecialNode(\DOMElement $element, string $rootTag): void
    {
        $allowedElements = match ($rootTag) {
            'video' => ['video' => true, 'source' => true, 'track' => true],
            'svg' => array_fill_keys(self::SVG_ELEMENTS, true),
            'math' => array_fill_keys(self::MATH_ELEMENTS, true),
            default => [],
        };
        $allowedAttrs = match ($rootTag) {
            'video' => [
                'video' => self::VIDEO_ATTRS,
                'source' => self::SOURCE_ATTRS,
                'track' => self::TRACK_ATTRS,
            ],
            'svg' => ['*' => self::SVG_ATTRS],
            'math' => ['*' => self::MATH_ATTRS],
            default => [],
        };

        $cleanAttrs = function (\DOMElement $node, array $attrs): void {
            foreach (iterator_to_array($node->attributes) as $attr) {
                $attrName = strtolower($attr->name);
                if ($attrName === 'xmlns' && strtolower($node->tagName) === 'svg') {
                    continue;
                }
                if (!in_array($attrName, $attrs, true)) {
                    $node->removeAttributeNode($attr);
                    continue;
                }
                if (in_array($attrName, ['src', 'poster'], true)) {
                    $safe = self::url($attr->value);
                    if ($safe === '') {
                        $node->removeAttributeNode($attr);
                    } else {
                        $node->setAttribute($attr->name, $safe);
                    }
                }
            }
        };

        $walk = function (\DOMNode $node) use (&$walk, &$cleanAttrs, $allowedElements, $allowedAttrs): void {
            foreach (iterator_to_array($node->childNodes) as $child) {
                if ($child instanceof \DOMElement) {
                    $name = strtolower($child->tagName);
                    if (!isset($allowedElements[$name])) {
                        $node->removeChild($child);
                        continue;
                    }
                    $attrs = $allowedAttrs[$name] ?? ($allowedAttrs['*'] ?? []);
                    $cleanAttrs($child, $attrs);
                }

                $walk($child);
            }
        };

        $rootAttrs = $allowedAttrs[$rootTag] ?? ($allowedAttrs['*'] ?? []);
        $cleanAttrs($element, $rootAttrs);
        $walk($element);
    }
}
