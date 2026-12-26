<?php

declare(strict_types=1);

namespace App\Ops\Http;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeadersMiddleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $surface = 'frontend'): Response
    {
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);
        View::share('cspNonce', $nonce);
        Vite::useCspNonce($nonce);

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Nonce', $nonce);

        $frameAncestors = $surface === 'builder' ? "'self'" : "'none'";
        if ($surface === 'builder') {
            $csp = "default-src 'self'; img-src 'self' data: https:; font-src 'self' data:; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; frame-ancestors {$frameAncestors}; base-uri 'self'; form-action 'self'; object-src 'none';";
        } else {
            $csp = "default-src 'self'; img-src 'self' data: https:; font-src 'self' data:; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.aparat.com https://codepen.io; style-src 'self' 'nonce-{$nonce}'; frame-ancestors {$frameAncestors}; base-uri 'self'; form-action 'self'; object-src 'none';";
        }

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Frame-Options', $surface === 'builder' ? 'SAMEORIGIN' : 'DENY');

        return $response;
    }
}
