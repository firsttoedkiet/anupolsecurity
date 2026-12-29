<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * รหัสบริษัทของผู้ใช้ที่ล็อกอินอยู่ ความหมายเดียวกับ parentId() ใน helper.php
 * แต่ใช้ได้ทั้งเว็บและ API และคืน 0 เมื่อไม่มีผู้ใช้ล็อกอิน (คำสั่งเบื้องหลัง)
 *
 * เจ้าของบริษัทต้องใช้ id ของตัวเอง ไม่ใช่ parent_id เพราะ parent_id ของเจ้าของชี้ไปที่ผู้ดูแลแพลตฟอร์ม
 */
class CurrentCompany
{
    public static function id(): int
    {
        foreach (['web', 'sanctum', 'api'] as $guard) {
            try {
                $user = Auth::guard($guard)->user();
            } catch (\Throwable $e) {
                continue;
            }
            if (! $user) {
                continue;
            }
            if ($user->type === 'owner') {
                return (int) ($user->tenant_root_user_id ?: $user->id);
            }
            if ($user->type === 'super admin') {
                return (int) $user->id;
            }

            return (int) $user->parent_id;
        }

        return 0;
    }
}
