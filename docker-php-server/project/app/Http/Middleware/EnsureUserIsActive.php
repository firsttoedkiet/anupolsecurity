<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Re-checks account status on every request (TOR SYS-02: disabled account
 * must lose access within 5 minutes). Kills the web session and revokes
 * Sanctum tokens for deactivated users instead of only blocking login.
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->hasSession()) {
            $webUser = Auth::guard('web')->user();
            if ($webUser && $webUser->is_active !== null && (int) $webUser->is_active === 0) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                $webUser->tokens()->delete();

                return redirect()->route('login')->with('error', 'บัญชีถูกระงับการใช้งาน');
            }
        }

        $apiUser = Auth::guard('sanctum')->user();
        if ($apiUser && $apiUser->is_active !== null && (int) $apiUser->is_active === 0) {
            $apiUser->tokens()->delete();
            abort(403, 'บัญชีถูกระงับการใช้งาน');
        }

        return $next($request);
    }
}
