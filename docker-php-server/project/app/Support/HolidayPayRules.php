<?php

namespace App\Support;

use App\Models\GeneralSetting;

/**
 * TOR SYS-05.7: "ค่าจ้างเมื่อทำงานในวันหยุด" — ตัวคูณที่ tenant ตั้งเองได้
 * เก็บใน general_settings.holiday_pay_rules (JSON object)
 *   daily_multiplier        = ตัวคูณค่าจ้างรายวันเมื่อทำงานวันหยุด (default 2 ตาม พ.ร.บ.คุ้มครองแรงงาน)
 *   holiday_ot_multiplier   = ตัวคูณค่า OT ที่ทำในวันหยุด (default 3)
 *   monthly_multiplier      = ตัวคูณสำหรับพนักงานเงินเดือนประจำ (default 2)
 * ว่าง/พัง/ไม่ใช่ตัวเลข = คืนค่า default ทีละตัว, ค่าที่รับถูก clamp ไว้ 0–10 กันค่ามั่ว
 * owner decision 2026-12-29: ใช้สูตรตามกฎหมายเป็นค่าเริ่มต้น แต่แก้ตัวคูณได้
 */
class HolidayPayRules
{
    public const KEYS = ['daily_multiplier', 'holiday_ot_multiplier', 'monthly_multiplier'];

    public const DEFAULTS = [
        'daily_multiplier' => 2.0,
        'holiday_ot_multiplier' => 3.0,
        'monthly_multiplier' => 2.0,
    ];

    public const MIN = 0.0;
    public const MAX = 10.0;

    /**
     * @return array{daily_multiplier: float, holiday_ot_multiplier: float, monthly_multiplier: float}
     */
    public static function get(?int $parentId = null): array
    {
        $parentId = $parentId ?? HolidayCatalog::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['holiday_pay_rules'] ?? null;
        } catch (\Throwable $e) {
            return self::DEFAULTS;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return self::DEFAULTS;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return self::DEFAULTS;
        }

        $out = [];
        foreach (self::KEYS as $key) {
            $value = $decoded[$key] ?? null;
            $out[$key] = is_numeric($value) ? self::clamp((float) $value) : self::DEFAULTS[$key];
        }

        return $out;
    }

    /**
     * ล้าง input ฟอร์ม → เก็บเฉพาะ key ที่เป็นตัวเลข (ว่าง/มั่วถูกข้าม)
     * ผู้เรียกใช้ผลลัพธ์ว่าง = ล้างค่าเป็น null (get() จะคืน default ให้เอง)
     *
     * @param array<string, mixed> $input
     * @return array<string, float>
     */
    public static function normalizeInput(array $input): array
    {
        $out = [];
        foreach (self::KEYS as $key) {
            $raw = $input[$key] ?? null;
            if ($raw === null || trim((string) $raw) === '' || ! is_numeric($raw)) {
                continue;
            }
            $out[$key] = self::clamp((float) $raw);
        }

        return $out;
    }

    private static function clamp(float $value): float
    {
        return round(max(self::MIN, min(self::MAX, $value)), 2);
    }
}
