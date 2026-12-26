<?php

declare(strict_types=1);

namespace App\Api\Domain;

use Illuminate\Http\JsonResponse;

final class ProblemDetails
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public static function response(
        string $code,
        string $title,
        int $status,
        ?string $detail = null,
        array $errors = [],
    ): JsonResponse {
        $payload = [
            'type' => "https://novera.ir/errors/{$code}",
            'title' => $title,
            'status' => $status,
            'code' => $code,
        ];

        if ($detail !== null) {
            $payload['detail'] = $detail;
        }

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return new JsonResponse($payload, $status, ['Content-Type' => 'application/problem+json']);
    }
}
