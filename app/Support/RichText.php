<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Allow-list sanitising for rich-text HTML produced by the Tiptap editor (page/article bodies, builder text settings).
 * Every rich-text value must pass through {@see self::sanitize()} before it is saved and before it is rendered.
 */
class RichText
{
    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Sanitises HTML against the editor's allow-list; returns null for empty content.
     */
    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        if (! self::looksLikeHtml($html)) {
            $html = self::fromPlainText($html);
        }

        $clean = trim(self::sanitizer()->sanitize($html));

        return self::isEmpty($clean) ? null : $clean;
    }

    /**
     * Wraps plain text in paragraphs (blank lines split paragraphs, single newlines become line breaks).
     */
    public static function fromPlainText(string $text): string
    {
        $paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [];

        return collect($paragraphs)
            ->map(fn (string $paragraph): string => trim($paragraph))
            ->filter(fn (string $paragraph): bool => $paragraph !== '')
            ->map(fn (string $paragraph): string => '<p>'.nl2br(e($paragraph), false).'</p>')
            ->implode('');
    }

    /**
     * Plain-text version of rich-text HTML (search snippets, meta descriptions).
     */
    public static function toPlainText(?string $html, ?int $limit = null): string
    {
        if ($html === null) {
            return '';
        }

        $withBreaks = preg_replace('/<\/(p|h[1-6]|li|blockquote)>|<br\s*\/?>/i', '$0 ', $html) ?? $html;
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_HTML5)) ?? '');

        return $limit === null ? $text : str($text)->limit($limit)->value();
    }

    public static function looksLikeHtml(string $value): bool
    {
        return preg_match('/<\/?[a-z][a-z0-9]*[^<>]*>/i', $value) === 1;
    }

    private static function isEmpty(string $html): bool
    {
        return trim(strip_tags($html, '<img><hr>')) === '' && ! str_contains($html, '<hr');
    }

    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('code')
            ->allowElement('pre')
            ->allowElement('blockquote')
            ->allowElement('hr')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('ul')
            ->allowElement('ol', ['start'])
            ->allowElement('li')
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowRelativeLinks()
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(200_000);

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
