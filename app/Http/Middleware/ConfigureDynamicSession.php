<?php

namespace App\Http\Middleware;

use Closure;

class ConfigureDynamicSession
{
    public function handle($request, Closure $next)
    {
        if (env('SESSION_SECURE_COOKIE') === null) {
            config(['session.secure' => $request->isSecure()]);
        }

        return $next($request);
    }
}
