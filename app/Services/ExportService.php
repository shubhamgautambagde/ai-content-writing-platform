<?php
declare(strict_types=1);

namespace App\Services;

class ExportService
{
    public static function filename(string $title, string $format): string
    {
        $slug = str_slug($title, 80);
        return $slug . '.' . $format;
    }

    public static function markdown(array $document, string $bodyMd): string
    {
        $header = '# ' . $document['title'] . "\n\n";
        $meta = "> Workspace document · status: {$document['status']} · exported " . now_utc() . " UTC\n\n";
        return $header . $meta . $bodyMd . "\n";
    }

    public static function html(array $document, string $bodyMd): string
    {
        $body = Markdown::toHtml($bodyMd);
        $title = e($document['title']);
        $css = 'body{max-width:760px;margin:2rem auto;padding:0 1rem;font-family:Georgia,serif;line-height:1.7;color:#1c2430} h1,h2,h3{font-family:Arial,sans-serif} blockquote{border-left:3px solid #c8d2e8;margin-left:0;padding-left:1rem;color:#4a5568} code,pre{background:#f4f6fa} pre{padding:1rem;overflow:auto}';
        return "<!doctype html><html lang=\"en\"><head><meta charset=\"utf-8\">"
            . "<title>{$title}</title><style>{$css}</style></head><body>"
            . "<h1>{$title}</h1><p><em>Status: " . e($document['status']) . " · exported " . e(now_utc()) . " UTC</em></p>"
            . $body . "</body></html>";
    }

    public static function plainText(array $document, string $bodyMd): string
    {
        $text = preg_replace('/^#{1,6}\s+/m', '', $bodyMd) ?? $bodyMd;
        $text = preg_replace('/\*\*([^*]+)\*\*/', '$1', $text) ?? $text;
        $text = preg_replace('/\*([^*]+)\*/', '$1', $text) ?? $text;
        $text = preg_replace('/`([^`]+)`/', '$1', $text) ?? $text;
        $text = preg_replace('/^>\s?/m', '', $text) ?? $text;
        return $document['title'] . "\n" . str_repeat('=', mb_strlen($document['title'])) . "\n\n" . $text . "\n";
    }

    public static function downloadHeaders(string $filename, string $format): array
    {
        $types = ['md' => 'text/markdown; charset=utf-8', 'html' => 'text/html; charset=utf-8', 'txt' => 'text/plain; charset=utf-8'];
        return [
            'Content-Type: ' . ($types[$format] ?? 'application/octet-stream'),
            'Content-Disposition: attachment; filename="' . $filename . '"',
            'X-Content-Type-Options: nosniff',
        ];
    }
}
