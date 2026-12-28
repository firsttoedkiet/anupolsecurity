<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: แหล่งเดียวของ "ประเภทการลา" — เดิม hardcode กระจาย 13 จุด (web/api/LINE/print)
 * tenant แก้ได้ผ่าน General Settings → คอลัมน์ general_settings.leave_types (JSON)
 * รูปแบบ: [{"value":"personal","label":"ลากิจ"}, ...] — ว่าง/พัง = กลับไปค่า default
 */
class LeaveTypeCatalog
{
    public const DEFAULTS = [
        'personal' => 'ลากิจ',
        'emergency_personal' => 'ลากิจฉุกเฉิน',
        'sick' => 'ลาป่วย',
        'vacation' => 'ลาพักผ่อน',
        'other' => 'ลาอื่นๆ',
    ];

    /**
     * @return array<string, string> value => label
     */
    public static function options(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['leave_types'] ?? null;
        } catch (\Throwable $e) {
            return self::DEFAULTS;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::DEFAULTS;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || $decoded === []) {
            return self::DEFAULTS;
        }

        $out = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = (string) ($row['value'] ?? '');
            $label = trim((string) ($row['label'] ?? ''));
            if (preg_match('/^[a-z0-9_-]{2,30}$/', $value) === 1 && $label !== '') {
                $out[$value] = mb_substr($label, 0, 60);
            }
        }

        return $out !== [] ? $out : self::DEFAULTS;
    }

    /**
     * @return list<string>
     */
    public static function values(?int $parentId = null): array
    {
        return array_keys(self::options($parentId));
    }

    public static function label(?string $type, ?int $parentId = null): string
    {
        if ($type === null || $type === '') {
            return '-';
        }

        return self::options($parentId)[$type] ?? $type;
    }

    /**
     * ตรวจว่า value อยู่ใน catalog ของ tenant หรือไม่ (ใช้ตอน validate ฟอร์มลา)
     */
    public static function isValid(?string $type, ?int $parentId = null): bool
    {
        return $type !== null && $type !== '' && array_key_exists($type, self::options($parentId));
    }

    public static function normalizeRows(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $value = strtolower(trim((string) ($row['value'] ?? '')));
            $label = trim((string) ($row['label'] ?? ''));
            if ($value === '' && $label === '') {
                continue;
            }
            if (preg_match('/^[a-z0-9_-]{2,30}$/', $value) !== 1) {
                continue;
            }
            if ($label === '' || mb_strlen($label) > 60) {
                continue;
            }
            if (count($clean) >= 10) {
                break;
            }
            $clean[] = ['value' => $value, 'label' => $label];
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
