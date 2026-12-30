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

    public const MIN_PRE_REORDER_MULTIPLIER = 1.1;
    public const MAX_PRE_REORDER_MULTIPLIER = 5.0;

    public const DEFAULT_DEDUCTION_WEEKLY_CAP = 500.0;
    public const DEFAULT_DEDUCTION_MONTHLY_CAP = 1000.0;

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

    /** ตัวคูณจุดสั่งซื้อสำหรับเตือนล่วงหน้าทั้งบริษัท null = ปิด */
    public static function preReorderMultiplier(?int $parentId = null): ?float
    {
        if (!Schema::hasColumn('general_settings', 'warehouse_pre_reorder_multiplier')) {
            return null;
        }

        return self::normalizePreReorderMultiplier(
            GeneralSetting::where('parent_id', $parentId ?? HolidayCatalog::currentParentId())->value('warehouse_pre_reorder_multiplier')
        );
    }

    public static function normalizePreReorderMultiplier(mixed $value): ?float
    {
        if (!is_numeric($value) || (float) $value <= 0) {
            return null;
        }

        return max(self::MIN_PRE_REORDER_MULTIPLIER, min(self::MAX_PRE_REORDER_MULTIPLIER, round((float) $value, 2)));
    }

    /** เพดานหักเงินเดือนค่าใบเบิกต่อพนักงานหนึ่งคน รวมทุกใบ */
    public static function requisitionDeductionWeeklyCap(?int $parentId = null): float
    {
        return self::deductionCap('requisition_deduction_weekly_cap', self::DEFAULT_DEDUCTION_WEEKLY_CAP, $parentId);
    }

    /** ใช้คุมทั้งเดือนปฏิทินและรอบจ่าย 26–25 */
    public static function requisitionDeductionMonthlyCap(?int $parentId = null): float
    {
        return self::deductionCap('requisition_deduction_monthly_cap', self::DEFAULT_DEDUCTION_MONTHLY_CAP, $parentId);
    }

    private static function deductionCap(string $column, float $default, ?int $parentId): float
    {
        $value = Schema::hasColumn('general_settings', $column)
            ? GeneralSetting::where('parent_id', $parentId ?? HolidayCatalog::currentParentId())->value($column)
            : null;

        return is_numeric($value) && (float) $value >= 1 ? round((float) $value, 2) : $default;
    }

    /** ใบเบิกประจำตัวแจ้ง HR ทุกใบเสมอ ค่านี้ปิดได้เฉพาะใบเบิกหน้างาน */
    public static function notifyHrOnSiteRequisition(?int $parentId = null): bool
    {
        $value = Schema::hasColumn('general_settings', 'notify_hr_on_site_requisition')
            ? GeneralSetting::where('parent_id', $parentId ?? HolidayCatalog::currentParentId())->value('notify_hr_on_site_requisition')
            : null;

        return $value === null || (bool) $value;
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
