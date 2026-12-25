<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: แหล่งเดียวของ "ประเภทเอกสาร" (Document Registration) — เดิม hardcode ใน DocumentRegistration const
 * tenant แก้ได้ผ่าน General Settings → คอลัมน์ general_settings.document_types (JSON)
 * รูปแบบ: [{"value":"regulation","label":"ระเบียบ"}, ...] — ว่าง/พัง = กลับไป default 5 ชนิด
 * หมายเหตุ: const ใน DocumentRegistration ยังเก็บไว้เพื่อความเข้ากันได้กับข้อมูลเดิมในฐานข้อมูล
 */
class DocumentTypeCatalog
{
    /**
     * value => lang key (แปลตอนเรียก เพื่อไม่พัง multi-language เดิม)
     */
    public const DEFAULT_KEYS = [
        'manual' => 'document registration type manual',
        'regulation' => 'document registration type regulation',
        'work_instruction' => 'document registration type work instruction',
        'form' => 'document registration type form',
        'other' => 'document registration type other',
    ];

    /**
     * @return array<string, string> value => label
     */
    public static function options(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['document_types'] ?? null;
        } catch (\Throwable $e) {
            return self::defaults();
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::defaults();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || $decoded === []) {
            return self::defaults();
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

        // 'other' ต้องอยู่เสมอ — ข้อมูลเก่าอาจเก็บ document_type='other' + other_type_label
        if (isset(self::DEFAULT_KEYS['other']) && ! isset($out['other'])) {
            $out['other'] = __('document registration type other');
        }

        return $out !== [] ? $out : self::defaults();
    }

    /**
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        $out = [];
        foreach (self::DEFAULT_KEYS as $value => $key) {
            $out[$value] = __($key);
        }

        return $out;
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
            if (count($clean) >= 15) {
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
