<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * หน้าทำงานภายในของบริษัท: บัญชีลูกค้าเข้าไม่ได้ แม้อยู่ใน parent_id เดียวกัน
 */
class StaffOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_if($request->user()?->type === 'client', 403, __('Permission Denied.'));

        return $next($request);
    }
}
