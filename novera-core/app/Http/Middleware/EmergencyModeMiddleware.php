<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Api\ProblemDetails;
use App\Core\Actions\EmergencyModeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EmergencyModeMiddleware
{
    public function __construct(
        private readonly EmergencyModeService $emergency,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->emergency->isActive()) {
            return $next($request);
        }

        if ($request->is('api/v1/emergency/*')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(
                ProblemDetails::make(
                    status: 503,
                    code: 'emergency_mode',
                    title: 'حالت اضطراری سیستم فعال است.',
                    detail: 'دسترسی موقت به این سرویس تا رفع رخداد امنیتی متوقف شده است.',
                ),
                503,
            );
        }

        abort(503, 'حالت اضطراری سیستم فعال است.');
    }
}
