<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** แอปมือถือส่ง X-App-Lang ตามภาษาที่ผู้ใช้เลือก ถ้าไม่ส่งจะใช้ภาษาหลักของระบบ */
class SetApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        $locale = ['th' => 'thai', 'en' => 'english'][$request->header('X-App-Lang')] ?? null;
        if ($locale) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
