<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Block content for CMS pages and blog posts.
 *
 * Blocks are plain data rendered by the storefront's <ContentBlocks> component
 * (never as raw HTML), so the only things that can carry risk are links and
 * embeds; both are restricted here on every save.
 *
 *   heading   { level: 2|3, text }
 *   paragraph { text }                 text may use **bold** and [label](url)
 *   list      { style: bullet|number, items: [text] }
 *   image     { url, alt, caption, width: normal|wide|full }
 *   button    { label, url, style: primary|outline, align: left|center }
 *   quote     { text, cite }
 *   faq       { items: [{ q, a }] }
 *   video     { youtube }              a YouTube video id
 *   divider   {}
 */
class ContentBlocks
{
    public const TYPES = ['heading', 'paragraph', 'list', 'image', 'button', 'quote', 'faq', 'video', 'divider'];

    private const MAX_BLOCKS = 200;

    /** Clean a list of blocks coming from the admin: unknown types, HTML and unsafe links are dropped. */
    public static function sanitize(?array $blocks): array
    {
        $out = [];
        foreach (array_slice($blocks ?? [], 0, self::MAX_BLOCKS) as $block) {
            if (! is_array($block) || ! in_array($block['type'] ?? null, self::TYPES, true)) {
                continue;
            }
            $clean = self::cleanBlock($block);
            if ($clean !== null) {
                $out[] = $clean;
            }
        }

        return $out;
    }

    private static function cleanBlock(array $b): ?array
    {
        $id = preg_match('/^[A-Za-z0-9_-]{1,40}$/', (string) ($b['id'] ?? '')) ? $b['id'] : Str::random(10);
        $base = ['id' => $id, 'type' => $b['type']];

        switch ($b['type']) {
            case 'heading':
                $text = self::text($b['text'] ?? '', 300);
                return $text === '' ? null : $base + ['level' => (int) ($b['level'] ?? 2) === 3 ? 3 : 2, 'text' => $text];

            case 'paragraph':
                $text = self::text($b['text'] ?? '', 10000, true);
                return $text === '' ? null : $base + ['text' => $text];

            case 'list':
                $items = array_values(array_filter(array_map(fn ($i) => self::text($i, 1000), array_slice((array) ($b['items'] ?? []), 0, 100)), 'strlen'));
                return $items ? $base + ['style' => ($b['style'] ?? '') === 'number' ? 'number' : 'bullet', 'items' => $items] : null;

            case 'image':
                $url = self::url($b['url'] ?? '');
                return $url === null ? null : $base + [
                    'url' => $url,
                    'alt' => self::text($b['alt'] ?? '', 300),
                    'caption' => self::text($b['caption'] ?? '', 500),
                    'width' => in_array($b['width'] ?? '', ['wide', 'full'], true) ? $b['width'] : 'normal',
                ];

            case 'button':
                $label = self::text($b['label'] ?? '', 80);
                $url = self::url($b['url'] ?? '');
                return ($label === '' || $url === null) ? null : $base + [
                    'label' => $label,
                    'url' => $url,
                    'style' => ($b['style'] ?? '') === 'outline' ? 'outline' : 'primary',
                    'align' => ($b['align'] ?? '') === 'center' ? 'center' : 'left',
                ];

            case 'quote':
                $text = self::text($b['text'] ?? '', 2000, true);
                return $text === '' ? null : $base + ['text' => $text, 'cite' => self::text($b['cite'] ?? '', 200)];

            case 'faq':
                $items = [];
                foreach (array_slice((array) ($b['items'] ?? []), 0, 100) as $item) {
                    $q = self::text($item['q'] ?? '', 500);
                    $a = self::text($item['a'] ?? '', 5000, true);
                    if ($q !== '' && $a !== '') {
                        $items[] = ['q' => $q, 'a' => $a];
                    }
                }
                return $items ? $base + ['items' => $items] : null;

            case 'video':
                $id = self::youtubeId((string) ($b['youtube'] ?? $b['url'] ?? ''));
                return $id ? $base + ['youtube' => $id] : null;

            case 'divider':
                return $base;
        }

        return null;
    }

    /** Plain text with tags removed; single-line unless $multiline. */
    private static function text(mixed $value, int $max, bool $multiline = false): string
    {
        $s = strip_tags((string) (is_scalar($value) ? $value : ''));
        $s = str_replace("\r\n", "\n", $s);
        $s = $multiline ? preg_replace("/\n{3,}/", "\n\n", $s) : preg_replace('/\s+/u', ' ', $s);

        return Str::limit(trim($s), $max, '');
    }

    /** Only web, site-relative, anchor, mailto and tel links; anything else (javascript:, data:) is refused. */
    public static function url(mixed $value): ?string
    {
        $u = trim((string) (is_scalar($value) ? $value : ''));
        if ($u === '' || strlen($u) > 2000 || preg_match('/[\s<>"\']/', $u)) {
            return null;
        }
        if (preg_match('~^(https?://|/(?!/)|#|mailto:|tel:)~i', $u)) {
            return $u;
        }

        return null;
    }

    public static function youtubeId(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return $value;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $value, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Readable text of the blocks, stored in `content` for search and anything that still reads it. */
    public static function toText(array $blocks): string
    {
        $parts = [];
        foreach ($blocks as $b) {
            $parts[] = match ($b['type']) {
                'heading' => str_repeat('#', $b['level'] ?? 2) . ' ' . $b['text'],
                'paragraph' => $b['text'],
                'list' => implode("\n", array_map(fn ($i) => '- ' . $i, $b['items'])),
                'quote' => '> ' . $b['text'] . (($b['cite'] ?? '') !== '' ? ' — ' . $b['cite'] : ''),
                'faq' => implode("\n\n", array_map(fn ($i) => $i['q'] . "\n" . $i['a'], $b['items'])),
                'button' => $b['label'] . ': ' . $b['url'],
                'image' => $b['caption'] ?: '',
                default => '',
            };
        }

        return trim(implode("\n\n", array_filter($parts, fn ($p) => $p !== '')));
    }

    /**
     * Turn old free-text content (light markdown: ## headings, - lists, > quotes,
     * blank-line paragraphs) into blocks, so existing pages open in the editor
     * and display properly without anyone re-typing them.
     */
    public static function fromText(?string $text): array
    {
        $text = trim(str_replace(["\r\n", '\n'], "\n", (string) $text));
        if ($text === '') {
            return [];
        }

        $blocks = [];
        foreach (preg_split("/\n\s*\n/", $text) as $chunk) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", trim($chunk))), 'strlen'));
            $para = [];
            $flushPara = function () use (&$para, &$blocks) {
                if ($para) {
                    $blocks[] = ['type' => 'paragraph', 'text' => implode("\n", $para)];
                    $para = [];
                }
            };

            for ($i = 0; $i < count($lines); $i++) {
                $line = $lines[$i];
                if (preg_match('/^(#{2,6})\s+(.+)$/', $line, $m)) {
                    $flushPara();
                    $blocks[] = ['type' => 'heading', 'level' => strlen($m[1]) === 2 ? 2 : 3, 'text' => trim($m[2], " *")];
                } elseif (preg_match('/^([-*•]|\d+[.)])\s+(.+)$/u', $line)) {
                    $flushPara();
                    $numbered = (bool) preg_match('/^\d/', $line);
                    $items = [];
                    while ($i < count($lines) && preg_match('/^([-*•]|\d+[.)])\s+(.+)$/u', $lines[$i], $m)) {
                        $items[] = $m[2];
                        $i++;
                    }
                    $i--;
                    $blocks[] = ['type' => 'list', 'style' => $numbered ? 'number' : 'bullet', 'items' => $items];
                } elseif (str_starts_with($line, '>')) {
                    $flushPara();
                    $blocks[] = ['type' => 'quote', 'text' => ltrim($line, '> '), 'cite' => ''];
                } elseif (preg_match('/^(-{3,}|\*{3,})$/', $line)) {
                    $flushPara();
                    $blocks[] = ['type' => 'divider'];
                } else {
                    $para[] = $line;
                }
            }
            $flushPara();
        }

        return self::sanitize($blocks);
    }
}
