<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\View;

class SecurityHeaders
{
    public function handle($request, Closure $next)
    {
        $nonce = base64_encode(random_bytes(16));

        app()->instance('csp-nonce', $nonce);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $csp = implode('; ', [
            "script-src 'self' 'nonce-{$nonce}' https://www.googletagmanager.com https://www.google-analytics.com https://use.fontawesome.com",
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
