<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use DOMDocument;
use DOMElement;
use DOMNode;

final class ContentSanitizer
{
    /** @var array<string, list<string>> */
    private const array ALLOWED_TAGS = [
        'p' => [],
        'br' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'h1' => [],
        'h2' => [],
        'h3' => [],
        'h4' => [],
        'h5' => [],
        'h6' => [],
        'blockquote' => [],
        'code' => [],
        'pre' => [],
        'span' => [],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading'],
        'figure' => [],
        'figcaption' => [],
    ];

    public static function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="utf-8" ?><div id="__nv_root">'.$html.'</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__nv_root');
        if ($root === null) {
            return '';
        }

        self::sanitizeChildren($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= (string) $dom->saveHTML($child);
        }

        return trim($output);
    }

    public static function sanitizeUrl(string $url): string
    {
        $decoded = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $trimmed = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', '', $decoded));

        if ($trimmed === '') {
            return '';
        }

        if (str_starts_with($trimmed, '//') || str_starts_with($trimmed, '/\\')) {
            return '#';
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '#')) {
            return $trimmed;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $trimmed : '#';
    }

    public static function sanitizeCssValue(string $value): string
    {
        $safe = $value;
        do {
            $prev = $safe;
            $safe = str_replace([';', '{', '}', '<', '>', '\\', "\n", "\r"], '', $safe);
            $safe = (string) preg_replace('/(url\s*\(|expression\s*\(|@import|javascript:|vbscript:)/i', '', $safe);
        } while ($safe !== $prev);

        return trim($safe);
    }

    private static function sanitizeChildren(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (! isset(self::ALLOWED_TAGS[$tag])) {
                $parent->removeChild($child);

                continue;
            }

            $allowedAttrs = self::ALLOWED_TAGS[$tag];
            $attrNames = [];
            foreach ($child->attributes as $attr) {
                $attrNames[] = $attr->name;
            }

            foreach ($attrNames as $attrName) {
                $lower = strtolower($attrName);
                if (! in_array($lower, $allowedAttrs, true)) {
                    $child->removeAttribute($attrName);

                    continue;
                }

                if ($lower === 'href' || $lower === 'src') {
                    $child->setAttribute($attrName, self::sanitizeUrl($child->getAttribute($attrName)));
                }
            }

            if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            self::sanitizeChildren($child);
        }
    }
}
