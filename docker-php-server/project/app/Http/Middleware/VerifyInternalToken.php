<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Guards /api/internal/* endpoints (node-scheduler, cron jobs).
 * Fails closed: if INTERNAL_API_TOKEN is not configured, every request is rejected.
 */
class VerifyInternalToken
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('services.internal_api.token', '');

        if ($token === '' || ! hash_equals($token, (string) $request->header('X-Internal-Token', ''))) {
            abort(401, 'Invalid internal token.');
        }

        return $next($request);
    }
}
