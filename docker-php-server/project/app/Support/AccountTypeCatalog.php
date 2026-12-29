<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: แหล่งเดียวของ "ประเภทบัญชี" (ตัวอย่างรายการกลางใน TOR ที่ยังไม่เคยมีหน้าตั้งค่า)
 * tenant แก้ได้ผ่าน General Settings → คอลัมน์ general_settings.account_types (JSON)
 * รูปแบบ: [{"value":"salary","label":"ค่าจ้าง/เงินเดือน"}, ...] — ว่าง/พัง = กลับไปค่า default
 * ฟอร์มที่ใช้: บันทึกค่าใช้จ่าย (expenses.account_type เก็บ value แล้วแสดงผลเป็น label ปัจจุบัน)
 */
class AccountTypeCatalog
{
    public const DEFAULTS = [
        'salary' => 'ค่าจ้าง/เงินเดือน',
        'material' => 'วัสดุ/อุปกรณ์',
        'utility' => 'สาธารณูปโภค',
        'transport' => 'ขนส่ง/เดินทาง',
        'other' => 'อื่นๆ',
    ];

    /**
     * @return array<string, string> value => label
     */
    public static function options(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['account_types'] ?? null;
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
            if (count($clean) >= 20) {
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
