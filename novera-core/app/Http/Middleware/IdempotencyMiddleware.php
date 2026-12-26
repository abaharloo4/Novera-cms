<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Api\Domain\ProblemDetails;
use App\Core\Actions\IdempotencyStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class IdempotencyMiddleware
{
    public function __construct(
        private readonly IdempotencyStore $store,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Only apply to mutating methods with an Idempotency-Key header
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $key = $request->header('Idempotency-Key');

        if ($key === null || $key === '') {
            return $next($request);
        }

        // Build scope from user + route
        $userId = Auth::id() ?: 'guest';
        $routeName = $request->route() ? $request->route()->getName() : $request->path();
        $scope = "api:{$userId}:{$routeName}";

        // Try to execute idempotently
        try {
            $response = $this->store->execute(
                scope: $scope,
                rawKey: $key,
                ttlSeconds: 86400, // 24 hours
                callback: function () use ($request, $next): array {
                    $response = $next($request);

                    // Cache the response data
                    $data = $response->getContent();
                    $decoded = json_decode($data, true);

                    return [
                        'status' => $response->getStatusCode(),
                        'headers' => $response->headers->all(),
                        'data' => $decoded,
                    ];
                },
            );

            return response()->json(
                $response['data'] ?? [],
                $response['status'] ?? 200,
                $response['headers'] ?? []
            );
        } catch (\RuntimeException $e) {
            if (str_contains($e->getMessage(), 'is already in progress')) {
                return ProblemDetails::response(
                    code: 'api.idempotency_conflict',
                    title: 'Idempotent operation in progress',
                    status: 409,
                    detail: $e->getMessage(),
                );
            }

            throw $e;
        }
    }
}
