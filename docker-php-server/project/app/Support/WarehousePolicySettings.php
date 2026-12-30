<?php

namespace App\Support;

use App\Models\GeneralSetting;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Schema;

/**
 * ข้อ 8 & 21: ค่าตั้งการแจ้งเตือนระบบคลังต่อบริษัท (ใช้ได้ทั้งเว็บและ CLI โดยไม่ต้องพึ่ง settings() ของผู้ล็อกอิน)
 */
class WarehousePolicySettings
{
    public const DEFAULT_EMERGENCY_PO_DAYS = 3;
    public const MIN_EMERGENCY_PO_DAYS = 1;
    public const MAX_EMERGENCY_PO_DAYS = 30;

    /** ค่าตั้งต้นวันที่เตือนตรวจนับประจำเดือน (เสนอไว้ที่วันที่ 25, ช่วง 1–31, null = ปิดเตือน) */
    public const DEFAULT_COUNT_REMINDER_DAY = 25;

    public static function emergencyPoApprovalDays(?int $parentId = null): int
    {
        $pid = $parentId ?? HolidayCatalog::currentParentId();
        if (!Schema::hasColumn('general_settings', 'warehouse_emergency_po_approval_days')) {
            return self::DEFAULT_EMERGENCY_PO_DAYS;
        }
        try {
            $raw = GeneralSetting::where('parent_id', $pid)->value('warehouse_emergency_po_approval_days');
        } catch (\Throwable) {
            return self::DEFAULT_EMERGENCY_PO_DAYS;
        }

        if ($raw === null || $raw === '' || !is_numeric($raw)) {
            return self::DEFAULT_EMERGENCY_PO_DAYS;
        }

        return max(self::MIN_EMERGENCY_PO_DAYS, min(self::MAX_EMERGENCY_PO_DAYS, (int) $raw));
    }

    public static function countReminderDay(?int $parentId = null): ?int
    {
        $pid = $parentId ?? HolidayCatalog::currentParentId();
        if (!Schema::hasColumn('general_settings', 'warehouse_count_reminder_day')) {
            return self::DEFAULT_COUNT_REMINDER_DAY;
        }
        try {
            $row = GeneralSetting::where('parent_id', $pid)->first(['warehouse_count_reminder_day']);
            if (!$row) {
                return self::DEFAULT_COUNT_REMINDER_DAY;
            }
            $raw = $row->warehouse_count_reminder_day;
        } catch (\Throwable) {
            return self::DEFAULT_COUNT_REMINDER_DAY;
        }

        if ($raw === null || $raw === '') {
            return null;
        }

        return max(1, min(31, (int) $raw));
    }

    public static function countReminderLastMonth(int $parentId): ?string
    {
        if (!Schema::hasColumn('general_settings', 'warehouse_count_reminder_last_month')) {
            return null;
        }

        return GeneralSetting::where('parent_id', $parentId)->value('warehouse_count_reminder_last_month') ?: null;
    }

    public static function markCountReminderSent(int $parentId, string $yearMonth): void
    {
        if (!Schema::hasColumn('general_settings', 'warehouse_count_reminder_last_month')) {
            return;
        }

        GeneralSetting::updateOrCreate(
            ['parent_id' => $parentId],
            ['warehouse_count_reminder_last_month' => $yearMonth]
        );
    }

    /**
     * คลังมือสองหลักสำหรับรับคืนชุด ถ้ายังไม่ตั้งหรือคลังที่ตั้งไว้ใช้ไม่ได้แล้ว ใช้คลังมือสองแรกที่เปิดใช้งาน
     */
    public static function defaultSecondHandWarehouseId(?int $parentId = null): ?int
    {
        $pid = $parentId ?? HolidayCatalog::currentParentId();
        if (!Schema::hasColumn('warehouses', 'stock_condition')) {
            return null;
        }
        $warehouses = Warehouse::where('parent_id', $pid)->where('is_active', true)->condition('second_hand');
        $chosen = Schema::hasColumn('general_settings', 'warehouse_default_second_hand_id')
            ? GeneralSetting::where('parent_id', $pid)->value('warehouse_default_second_hand_id')
            : null;
        if ($chosen && (clone $warehouses)->whereKey($chosen)->exists()) {
            return (int) $chosen;
        }
        $first = $warehouses->orderBy('id')->value('id');

        return $first ? (int) $first : null;
    }

    public static function normalizeEmergencyDays(mixed $value): int
    {
        if ($value === null || trim((string) $value) === '' || !is_numeric($value)) {
            return self::DEFAULT_EMERGENCY_PO_DAYS;
        }

        return max(self::MIN_EMERGENCY_PO_DAYS, min(self::MAX_EMERGENCY_PO_DAYS, (int) $value));
    }

    public static function normalizeCountReminderDay(mixed $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        return max(1, min(31, (int) $value));
    }
}
