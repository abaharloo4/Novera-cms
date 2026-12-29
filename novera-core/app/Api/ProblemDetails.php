<?php

declare(strict_types=1);

namespace App\Api;

final class ProblemDetails
{
    /**
     * @return array{type: string, title: string, status: int, detail: string, code: string}
     */
    public static function make(int $status, string $code, string $title, string $detail = ''): array
    {
        $safeCode = preg_replace('/[^a-z0-9_\-]/i', '', $code) ?? 'error';

        return [
            'type' => "https://novera.ir/errors/{$safeCode}",
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'code' => $safeCode,
        ];
    }
}
