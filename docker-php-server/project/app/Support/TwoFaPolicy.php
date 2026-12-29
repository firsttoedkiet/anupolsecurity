<?php

namespace App\Support;

use App\Models\GeneralSetting;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-02.8: ตำแหน่ง (Spatie role) ที่บริษัทบังคับให้ต้องเปิดใช้ 2FA
 * เก็บใน general_settings.twofa_required_roles เป็น JSON array ของชื่อ role (guard web)
 * ว่าง/พัง/ยังไม่ตั้ง = ไม่บังคับใคร — 2FA ยังเป็นเรื่องสมัครใจเหมือนเดิม
 */
class TwoFaPolicy
{
    public const MAX_ROLES = 30;

    /**
     * @return list<string>
     */
    public static function roles(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['twofa_required_roles'] ?? null;
        } catch (\Throwable $e) {
            return [];
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return self::normalizeInput(is_array($decoded) ? $decoded : []);
    }

    /**
     * ผู้ใช้คนนี้ถือตำแหน่งที่ถูกบังคับอย่างน้อยหนึ่งตำแหน่งหรือไม่
     */
    public static function requires(?User $user, ?int $parentId = null): bool
    {
        if (! $user) {
            return false;
        }

        $roles = self::roles($parentId);
        if ($roles === []) {
            return false;
        }

        try {
            foreach ($roles as $role) {
                if ($user->hasRole($role, 'web')) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    /**
     * ทำความสะอาดรายชื่อ role ที่รับมาจากฟอร์ม
     *
     * @param  mixed  $names
     * @return list<string>
     */
    public static function normalizeInput($names): array
    {
        if (! is_array($names)) {
            return [];
        }

        $clean = [];
        foreach ($names as $name) {
            if (! is_string($name)) {
                continue;
            }
            $name = trim($name);
            if ($name === '' || mb_strlen($name) > 100) {
                continue;
            }
            if (in_array($name, $clean, true)) {
                continue;
            }
            $clean[] = $name;
            if (count($clean) >= self::MAX_ROLES) {
                break;
            }
        }

        return $clean;
    }

    private static function currentParentId(): int
    {
        foreach (['web', 'sanctum', 'api'] as $guard) {
            try {
                $u = Auth::guard($guard)->user();
            } catch (\Throwable $e) {
                continue;
            }
            if ($u && isset($u->parent_id)) {
                return (int) $u->parent_id;
            }
        }

        return 0;
    }
}
