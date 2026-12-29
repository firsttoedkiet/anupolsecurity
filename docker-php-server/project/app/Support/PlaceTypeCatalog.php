<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17.5: "ประเภทสถานที่" (หมู่บ้าน/อาคารสูง/โรงงาน/คอนโด,แมนชั่น/อื่นๆ)
 * เป็นรายการกลางที่ tenant แก้จากหน้าจอได้ — เก็บใน general_settings.place_types (JSON list of strings)
 * ค่าที่เลือกถูกเก็บลงเอกสารเป็นตัวอักษรไทยตรง ๆ (เหมือน work_days) ไม่ใช้ slug
 * "อื่นๆ" เป็นค่าพิเศษของฟอร์ม (เปิดช่องกรอกเอง) — ระบบเติมให้เสมอแม้ผู้ดูแลลบออกจากรายการ
 * ว่าง/พัง = กลับค่า default
 */
class PlaceTypeCatalog
{
    /** ค่าพิเศษของฟอร์ม: เลือกแล้วให้กรอกประเภทเอง */
    public const OTHER = 'อื่นๆ';

    public const DEFAULTS = [
        'หมู่บ้าน',
        'อาคารสูง',
        'โรงงาน',
        'คอนโด,แมนชั่น',
        self::OTHER,
    ];

    /**
     * ตัวเลือกสำหรับ Form::select (key = ตัวค่าเอง) + "อื่นๆ" ที่มีเสมอ
     *
     * @return array<string, string> value => value
     */
    public static function options(?int $parentId = null): array
    {
        $options = [];
        foreach (self::names($parentId) as $name) {
            $options[$name] = $name;
        }
        if (! array_key_exists(self::OTHER, $options)) {
            $options[self::OTHER] = self::OTHER;
        }

        return $options;
    }

    /**
     * รายชื่อที่ผู้ดูแลตั้งไว้ (ยังไม่เติม "อื่นๆ")
     *
     * @return list<string>
     */
    public static function names(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['place_types'] ?? null;
        } catch (\Throwable $e) {
            return self::DEFAULTS;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::DEFAULTS;
        }

        $decoded = json_decode($raw, true);
        $list = self::normalizeList(is_array($decoded) ? $decoded : []);

        return $list !== [] ? $list : self::DEFAULTS;
    }

    public static function isValid(?string $placeType, ?int $parentId = null): bool
    {
        return $placeType !== null && $placeType !== '' && array_key_exists($placeType, self::options($parentId));
    }

    /**
     * @return list<string>
     */
    public static function normalizeList($rows): array
    {
        if (! is_array($rows)) {
            return [];
        }
        $clean = [];
        foreach ($rows as $row) {
            $text = trim((string) $row);
            if ($text === '' || mb_strlen($text) > 60) {
                continue;
            }
            if (in_array($text, $clean, true)) {
                continue;
            }
            $clean[] = $text;
            if (count($clean) >= 15) {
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
