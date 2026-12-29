<?php

namespace App\Http\Middleware;

use App\Support\TwoFaPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Verify2FA
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Not authenticated => no need to check
        if (!Auth::check()) {
            return $next($request);
        }

        // 2FA not enabled => normally no need to check
        if (is_null(Auth::user()->twofa_secret)) {
            // TOR SYS-02.8: ตำแหน่งที่บริษัทกำหนดต้องเปิด 2FA ก่อนใช้งาน
            // ยกเว้นหน้าตั้งค่า (ที่เปิด/enable 2FA ได้) และ logout กัน redirect วน
            if ($request->is('settings', 'settings/*', 'logout', 'login/otp')) {
                return $next($request);
            }

            if (TwoFaPolicy::requires(Auth::user())) {
                return redirect()->route('setting.index')
                    ->with('error', __('ความปลอดภัย: ตำแหน่งของคุณต้องเปิดใช้ 2FA — กรุณาตั้งค่าที่หน้าตั้งค่าก่อนใช้งาน'));
            }

            return $next($request);
        }

        // 2FA is already checked
        if (session("2fa_checked", false)) {
            return $next($request);
        }

        // at this point user must provide a valid OTP
        // but we must avoid an infinite loop
        if (request()->is('login/otp')) {
            return $next($request);
        }

        return redirect()->route('otp.show');
    }
}
