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
        $clean = (string) preg_replace('/<(script|foreignObject|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $svgContent);
        $clean = (string) preg_replace('/<(script|foreignObject|iframe|object|embed)\b[^>]*\/?>/is', '', $clean);
        $clean = (string) preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = (string) preg_replace('/(?:href|xlink:href)\s*=\s*(?:"\s*(?:javascript|vbscript|data\s*:\s*text\/html):?[^"]*"|\'\s*(?:javascript|vbscript|data\s*:\s*text\/html):?[^\']*\'|(?:javascript|vbscript):[^\s>]+)/i', '', $clean);

        return trim($clean);
    }
}
