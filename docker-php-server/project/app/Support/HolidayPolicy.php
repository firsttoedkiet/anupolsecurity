<?php

namespace App\Support;

use App\Models\ClientLocation;
use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Schema;

/**
 * TOR SYS-05b (batch 7.3) — กติมารวมจาก owner (2026-12-28):
 *  1. วันหยุดนักขัตฤกษ์ครอบคลุมทั้งออฟฟิศและหน้างาน รปภ.
 *  2. รปภ. ทำงานปกติที่หน้างานที่ setting "เปิดทำการวันหยุด" = เปิด (default)
 *     หน้างานที่ปิด → วันนั้นถือเป็นวันหยุด (ค่าจ้างทำงานวันหยุด = ขั้น 2 ยังไม่ผูก)
 *  3. พนักงานออฟฟิศ = หยุดได้รับค่าจ้างอัตโนมัติ ยกเว้น type ที่ owner ติ๊กไว้
 *     ใน general_settings.holiday_work_positions
 *  4. หน้าจัดสเวด: ติดป้ายเท่านั้น ไม่บล็อก (คำสั่ง owner ข้อ 4)
 *
 * ใช้เป็นแหล่งเดียวทุกเครื่องดสาย/ขาด (LateAbsentReport / assignment tracking / LINE notify / mobile API)
 * กันกติกาเพี้ยนกันคนละจุด
 */
class HolidayPolicy
{
    /** users.type สายหน้างาน — ตัดสินด้วย toggle ราย site ไม่ใช่ catalog วันหยุด */
    public const FIELD_TYPES = ['security guard', 'security_guard', 'Patrol', 'team leader'];

    /** ตัวเลือกในจอ General Settings (value = users.type จริงใน DB) */
    public const CHOICES_OFFICE = ['employee', 'HR', 'Finance', 'Marketing', 'Marketing Manager', 'Operations', 'Resource', 'Purchasing', 'Maid', 'manager', 'CEO'];
    public const CHOICES_FIELD = ['security guard', 'Patrol', 'team leader'];

    /**
     * วันนั้น user ไม่ต้องทำงาน (ให้ display เป็น "วันหยุด" แทน สาย/ขาด/ยังไม่เช็คอิน)
     *
     * @param object|null $user     ผู้ใช้ (ต้องมี ->type/->parent_id — User model)
     * @param mixed       $date     'Y-m-d'|Carbon|strtotime-parseable
     * @param ClientLocation|null $location หน้างานที่ตัดสินวันนั้น (null = ไม่มีบริบท site)
     * @param int|null    $parentId tenant (default = currentParentId)
     */
    public static function isNonWorkingDay(?object $user, $date, ?ClientLocation $location = null, ?int $parentId = null): bool
    {
        if ($user === null) {
            return false;
        }

        return self::isNonWorkingDayRaw(
            (string) ($user->type ?? ''),
            $date,
            $location !== null ? $location->openOnPublicHolidays() : null,
            $parentId
        );
    }

    /**
     * เวอร์ชันสำหรับ raw SQL rows (ไม่มี model) — เช่น report query ที่ select เป็นคอลัมน์แบน
     * @param bool|null $siteOpen null = ไม่มีบริบทหน้างาน
     */
    public static function isNonWorkingDayRaw(string $userType, $date, ?bool $siteOpen = null, ?int $parentId = null): bool
    {
        if (! HolidayCatalog::isHoliday($date, $parentId)) {
            return false;
        }

        // ตำแหน่งที่ owner ระบุ "ต้องทำงานวันหยุด" → เป็นวันทำงานปกติ
        if ($userType !== '' && in_array($userType, self::workPositions($parentId), true)) {
            return false;
        }

        if ($siteOpen !== null) {
            return ! $siteOpen;
        }

        // ไม่มีบริบทหน้างาน: สายหน้างานคงพฤติกรรมเดิม (ทำงาน) — สายออฟฟิศ = หยุด
        return ! in_array($userType, self::FIELD_TYPES, true);
    }

    /**
     * select column สำหรับ query ที่ join client_locations — ใส่เฉพาะเมื่อ migration 7.3 รันแล้ว
     * (deploy โค้ดนำหน้า migration ต้องไม่ crash; ไม่มีคอลัมน์ → ตัดสินตาม type แทน)
     * @return list<string>
     */
    public static function siteSelectColumns(): array
    {
        static $cached = null;

        if ($cached === null) {
            $cached = Schema::hasColumn('client_locations', 'open_on_public_holidays')
                ? ['client_locations.open_on_public_holidays as site_open_holiday']
                : [];
        }

        return $cached;
    }

    /**
     * list users.type ที่ต้องทำงานแม้เป็นวันหยุดบริษัท (owner ตั้งใน General Settings)
     * @return list<string>
     */
    public static function workPositions(?int $parentId = null): array
    {
        $parentId = $parentId ?? HolidayCatalog::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)['holiday_work_positions'] ?? null;
        } catch (\Throwable $e) {
            return [];
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($t) => is_string($t) ? trim($t) : '', $decoded),
            fn ($t) => $t !== ''
        ));
    }

    /**
     * ล้าง input ฟอร์ม → list เก็บลง DB (ตัดค่าที่ไม่ควรมี: บัญชีบริหาร/ลูกค้า)
     * @param array<int|string, mixed> $types
     * @return list<string>
     */
    public static function normalizeWorkPositions(array $types): array
    {
        $blocked = ['owner', 'super admin', 'client', ''];
        $out = [];

        foreach ($types as $t) {
            if (! is_string($t)) {
                continue;
            }
            $t = trim($t);
            if (in_array($t, $blocked, true) || mb_strlen($t) > 60) {
                continue;
            }
            $out[$t] = true;
        }

        return array_keys($out);
    }
}
