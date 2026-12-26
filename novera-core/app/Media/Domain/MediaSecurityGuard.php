<?php

declare(strict_types=1);

namespace App\Media\Domain;

use InvalidArgumentException;

final class MediaSecurityGuard
{
    /** @var array<string, list<string>> */
    private const array ALLOWED_EXTENSIONS = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'gif' => ['image/gif'],
        'svg' => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
        'pdf' => ['application/pdf'],
        'woff2' => ['font/woff2', 'application/octet-stream'],
    ];

    public static function assertSafeUpload(string $originalName, string $detectedMime, string $rawContent): string
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (! isset(self::ALLOWED_EXTENSIONS[$extension])) {
            throw new InvalidArgumentException("File extension [.{$extension}] is not allowed.");
        }

        if (! in_array($detectedMime, self::ALLOWED_EXTENSIONS[$extension], true)) {
            throw new InvalidArgumentException("MIME type [{$detectedMime}] does not match extension [.{$extension}].");
        }

        if (preg_match('/<\?(php|=)/i', $rawContent) === 1) {
            throw new InvalidArgumentException('Potentially malicious PHP payload detected inside uploaded file.');
        }

        return $extension;
    }

    public static function sanitizeSvg(string $svgContent): string
    {
        if (trim($svgContent) === '') {
            return '';
        }

        $dom = new \DOMDocument;
        $prevUseErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($svgContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (! $loaded || $dom->documentElement === null || strtolower($dom->documentElement->localName) !== 'svg') {
            return '';
        }

        $allowedTags = [
            'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line',
            'polyline', 'polygon', 'defs', 'lineargradient', 'radialgradient',
            'stop', 'clippath', 'title', 'desc', 'symbol',
        ];
        $allowedAttrs = [
            'id', 'class', 'xmlns', 'viewbox', 'width', 'height', 'fill',
            'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap',
            'stroke-linejoin', 'stroke-opacity', 'stroke-dasharray', 'd', 'cx', 'cy',
            'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'points', 'transform',
            'opacity', 'offset', 'stop-color', 'stop-opacity', 'clip-path',
            'preserveaspectratio', 'aria-hidden', 'aria-label', 'role', 'focusable',
        ];

        self::sanitizeSvgNode($dom->documentElement, $allowedTags, $allowedAttrs);

        return trim((string) $dom->saveXML($dom->documentElement));
    }

    /**
     * @param  list<string>  $allowedTags
     * @param  list<string>  $allowedAttrs
     */
    private static function sanitizeSvgNode(\DOMNode $node, array $allowedTags, array $allowedAttrs): void
    {
        if (! $node instanceof \DOMElement) {
            return;
        }

        $tagName = strtolower($node->localName);
        if (! in_array($tagName, $allowedTags, true)) {
            $node->parentNode?->removeChild($node);

            return;
        }

        $toRemove = [];
        foreach ($node->attributes as $attr) {
            $attrName = strtolower($attr->nodeName);
            $attrVal = html_entity_decode(trim($attr->nodeValue ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $attrValNorm = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $attrVal));

            if (
                ! in_array($attrName, $allowedAttrs, true)
                || str_starts_with($attrName, 'on')
                || str_contains($attrValNorm, 'javascript:')
                || str_contains($attrValNorm, 'vbscript:')
                || str_contains($attrValNorm, 'data:text/html')
                || str_contains($attrValNorm, 'expression(')
            ) {
                $toRemove[] = $attr->nodeName;
            }
        }
        foreach ($toRemove as $name) {
            $node->removeAttribute($name);
        }

        $children = iterator_to_array($node->childNodes);
        foreach ($children as $child) {
            if ($child instanceof \DOMElement) {
                self::sanitizeSvgNode($child, $allowedTags, $allowedAttrs);
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }
}
