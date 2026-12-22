<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Minimal, safe Markdown-to-HTML renderer. Raw HTML in user content is escaped first;
 * only a conservative subset (headings, bold/italic, lists, quotes, code, links) is rendered.
 */
class Markdown
{
    public static function toHtml(string $markdown): string
    {
        $text = htmlspecialchars($markdown, ENT_QUOTES, 'UTF-8');

        // Fenced code blocks: isolate before inline formatting.
        $codeBlocks = [];
        $text = preg_replace_callback('/```([a-zA-Z0-9]*)\n?(.*?)```/s', function (array $m) use (&$codeBlocks) {
            $key = '%%CODEBLOCK' . count($codeBlocks) . '%%';
            $codeBlocks[$key] = '<pre><code>' . trim($m[2]) . '</code></pre>';
            return $key;
        }, $text) ?? $text;

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $html = [];
        $inList = null; // 'ul' | 'ol'
        $inQuote = false;

        $closeLists = function () use (&$html, &$inList, &$inQuote): void {
            if ($inList) {
                $html[] = '</' . $inList . '>';
                $inList = null;
            }
            if ($inQuote) {
                $html[] = '</blockquote>';
                $inQuote = false;
            }
        };

        foreach ($lines as $line) {
            $trim = rtrim($line);
            if ($trim === '') {
                $closeLists();
                continue;
            }
            if (preg_match('/^###\s+(.*)/', $trim, $m)) {
                $closeLists();
                $html[] = '<h3>' . self::inline($m[1]) . '</h3>';
                continue;
            }
            if (preg_match('/^##\s+(.*)/', $trim, $m)) {
                $closeLists();
                $html[] = '<h2>' . self::inline($m[1]) . '</h2>';
                continue;
            }
            if (preg_match('/^#\s+(.*)/', $trim, $m)) {
                $closeLists();
                $html[] = '<h1>' . self::inline($m[1]) . '</h1>';
                continue;
            }
            if (preg_match('/^>\s?(.*)/', $trim, $m)) {
                if (!$inQuote) {
                    $closeLists();
                    $html[] = '<blockquote>';
                    $inQuote = true;
                }
                $html[] = '<p>' . self::inline($m[1]) . '</p>';
                continue;
            }
            if (preg_match('/^[-*]\s+(.*)/', $trim, $m)) {
                if ($inList !== 'ul') {
                    $closeLists();
                    $html[] = '<ul>';
                    $inList = 'ul';
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }
            if (preg_match('/^\d+[.)]\s+(.*)/', $trim, $m)) {
                if ($inList !== 'ol') {
                    $closeLists();
                    $html[] = '<ol>';
                    $inList = 'ol';
                }
                $html[] = '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }
            if (preg_match('/^---+$/', $trim)) {
                $closeLists();
                $html[] = '<hr>';
                continue;
            }
            $closeLists();
            $html[] = '<p>' . self::inline($trim) . '</p>';
        }
        $closeLists();

        $out = implode("\n", $html);
        foreach ($codeBlocks as $key => $block) {
            $out = str_replace($key, $block, $out);
        }
        return $out;
    }

    private static function inline(string $line): string
    {
        // Links: only http(s) and mailto.
        $line = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^\s)]+|mailto:[^\s)]+)\)/', function (array $m) {
            $href = htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8');
            return '<a href="' . $href . '" rel="noopener noreferrer">' . self::formatInline($m[1]) . '</a>';
        }, $line) ?? $line;
        return self::formatInline($line);
    }

    private static function formatInline(string $text): string
    {
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        $text = preg_replace('/\*([^*]+)\*/', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace('/`([^`]+)`/', '<code>$1</code>', $text) ?? $text;
        return $text;
    }

    public static function wordCount(string $markdown): int
    {
        $text = strip_tags((string)preg_replace('/```.*?```/s', ' ', $markdown));
        $text = preg_replace('/[#>*\-`\[\]()!]/u', ' ', $text) ?? '';
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $words = array_filter($words, fn($w) => $w !== '');
        return count($words);
    }
}
