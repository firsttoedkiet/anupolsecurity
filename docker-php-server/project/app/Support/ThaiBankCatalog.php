<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: แหล่งเดียวของ "รายการธนาคาร" — เดิม hardcode ใน config/thai_banks.php แก้ไม่ได้ผ่านหน้าจอ
 * tenant แก้ได้ผ่าน General Settings → คอลัมน์ general_settings.banks (JSON list ของชื่อบanked)
 * รูปแบบ: ["ธนาคารกรุงเทพ", ...] — ว่าง/พัง = กลับไป default จาก config/thai_banks.php
 */
class ThaiBankCatalog
{
    public const PLACEHOLDER_KEY = '';
    public const PLACEHOLDER_LABEL = '-- เลือกธนาคาร --';

    public const MAX_ROWS = 40;

    /**
     * @return array<string, string> value => label (รวม placeholder ตัวแรก)
     */
    public static function options(?int $parentId = null): array
    {
        $names = self::names($parentId);

        $out = [self::PLACEHOLDER_KEY => self::PLACEHOLDER_LABEL];
        foreach ($names as $name) {
            $out[$name] = $name;
        }

        return $out;
    }

    /**
     * @return list<string> เฉพาะชื่อธนาคาร ไม่มี placeholder
     */
    public static function names(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['banks'] ?? null;
        } catch (\Throwable $e) {
            return self::defaultNames();
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::defaultNames();
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || $decoded === []) {
            return self::defaultNames();
        }

        $out = [];
        foreach ($decoded as $name) {
            $name = trim((string) $name);
            if ($name === '' || mb_strlen($name) > 80) {
                continue;
            }
            $out[$name] = true;
            if (count($out) >= self::MAX_ROWS) {
                break;
            }
        }

        return $out !== [] ? array_keys($out) : self::defaultNames();
    }

    /**
     * @return list<string>
     */
    public static function defaultNames(): array
    {
        $config = config('thai_banks.banks', []);
        $names = [];
        foreach (array_keys($config) as $key) {
            if ($key !== '') {
                $names[] = (string) $key;
            }
        }

        return $names !== [] ? $names : [
            'ธนาคารกรุงเทพ',
            'ธนาคารกสิกรไทย',
            'ธนาคารกรุงไทย',
            'ธนาคารไทยพาณิชย์',
            'ธนาคารกรุงศรีอยุธยา',
            'ธนาคารทหารไทยธนชาต',
            'ธนาคารออมสิน',
            'ธนาคารเพื่อการเกษตรและสหกรณ์การเกษตร',
            'ธนาคารอาคารสงเคราะห์',
            'ธนาคารอื่นๆ',
        ];
    }

    public static function isKnown(?string $name, ?int $parentId = null): bool
    {
        return $name !== null && $name !== '' && in_array($name, self::names($parentId), true);
    }

    /**
     * @param  array<int|string, mixed>  $rows  input จากฟอร์ม (list ของชื่อธนาคาร)
     * @return list<string>
     */
    public static function normalizeNames(array $rows): array
    {
        $clean = [];
        foreach ($rows as $row) {
            $name = trim((string) (is_array($row) ? ($row['value'] ?? reset($row)) : $row));
            if ($name === '' || mb_strlen($name) > 80) {
                continue;
            }
            if (in_array($name, $clean, true)) {
                continue;
            }
            if (count($clean) >= self::MAX_ROWS) {
                break;
            }
            $clean[] = $name;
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
