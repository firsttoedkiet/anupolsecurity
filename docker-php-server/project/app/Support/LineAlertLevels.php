<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Schema;

/**
 * TOR SYS-15: ระดับความสำคัญของ LINE แจ้งเตือนแต่ละประเภทงาน และระดับขั้นต่ำที่ tenant ตั้งไว้
 *
 * เก็บค่าตั้งใน general_settings.line_alert_levels (JSON {"category": 1..3})
 * ค่าเริ่มต้น = รับทุกข้อความ (ขั้นต่ำ 1) ผู้ที่แก้ไม่พบค่าหรือค่าพังจะได้ค่าเริ่มต้นเสมอ
 * message ส่วนตัว (ผลอนุมัติ/มอบงานให้พนักงาน) ไม่ได้ติดหมวดไว้ = ส่งทุกครั้ง ไม่ถูกกรองด้วยขั้นตอนนี้
 */
class LineAlertLevels
{
    public const LOW = 1;
    public const MEDIUM = 2;
    public const HIGH = 3;

    /** category => [label สำหรับหน้าจอ, ระดับของข้อความในหมวดนี้] */
    public const CATEGORIES = [
        'incident' => ['label' => 'เหตุฉุกเฉิน/อุบัติการณ์', 'severity' => self::HIGH],
        'shift_attendance' => ['label' => 'มาสาย/ขาดงาน', 'severity' => self::MEDIUM],
        'leave_request' => ['label' => 'ใบลาที่รออนุมัติ', 'severity' => self::MEDIUM],
        'approval_inbox' => ['label' => 'งานรออนุมัติทั่วไป', 'severity' => self::MEDIUM],
        'day_off' => ['label' => 'วันหยุด/เปลี่ยนวันหยุด', 'severity' => self::LOW],
        'job_application' => ['label' => 'ใบสมัครงานใหม่', 'severity' => self::LOW],
        'scheduling_reminder' => ['label' => 'เตือนตารางงาน', 'severity' => self::LOW],
        'executive_quotation' => ['label' => 'ใบเสนอราคาเกินวงเงินรอผู้บริหารอนุมัติ', 'severity' => self::HIGH],
        'executive_urgent_sign' => ['label' => 'เอกสาร/สัญญาเร่งด่วนรอผู้บริหารลงนาม', 'severity' => self::HIGH],
        'executive_procurement' => ['label' => 'ใบสั่งซื้อ/ใบเบิกเกินวงเงินรอผู้บริหารอนุมัติ', 'severity' => self::HIGH],
        'executive_digest' => ['label' => 'สรุปเอกสารค้างอนุมัติผู้บริหารประจำวัน', 'severity' => self::MEDIUM],
    ];

    /**
     * โหมดประหยัด: ส่งเฉพาะเรื่องผู้บริหารและเหตุฉุกเฉิน หมวดอื่นรับเฉพาะระดับสูงซึ่งเท่ากับหยุดส่ง LINE
     *
     * @return array<string, int>
     */
    public static function savingPreset(): array
    {
        $out = [];
        foreach (array_keys(self::CATEGORIES) as $key) {
            $out[$key] = $key === 'incident' || str_starts_with($key, 'executive_') ? self::LOW : self::HIGH;
        }

        return $out;
    }

    /** ระดับเริ่มต้นของหมวดที่ไม่รู้จัก — ถือว่าสำคัญปานกลาง */
    public const DEFAULT_SEVERITY = self::MEDIUM;

    /**
     * @return array<int, string> ระดับ => คำอ่าน
     */
    public static function levelLabels(): array
    {
        return [
            self::LOW => 'ต่ำ (รับทั้งหมด)',
            self::MEDIUM => 'ปานกลาง (รับระดับปานกลางขึ้นไป)',
            self::HIGH => 'สูง (รับเฉพาะระดับสูง)',
        ];
    }

    public static function severity(string $category): int
    {
        return (int) (self::CATEGORIES[$category]['severity'] ?? self::DEFAULT_SEVERITY);
    }

    /**
     * ระดับขั้นต่ำต่อหมวดของ tenant (ค่าเริ่มต้น = รับทั้งหมด)
     *
     * @return array<string, int>
     */
    public static function minimums(?int $parentId = null): array
    {
        $out = [];
        foreach (array_keys(self::CATEGORIES) as $key) {
            $out[$key] = self::LOW;
        }

        // ค่ากลางของระบบ (parent 0) ก่อน แล้วให้ tenant ทับรายหมวด
        self::applyStored($out, self::readRaw(0));
        if ($parentId !== null && $parentId > 0) {
            self::applyStored($out, self::readRaw($parentId));
        }

        return $out;
    }

    private static function readRaw(int $parentId): ?string
    {
        try {
            $row = GeneralSetting::query()->where('parent_id', $parentId)->first();
        } catch (\Throwable $e) {
            return null;
        }

        if (! $row || ! Schema::hasColumn((new GeneralSetting)->getTable(), 'line_alert_levels')) {
            return null;
        }

        $raw = $row->getAttribute('line_alert_levels');

        return is_string($raw) ? $raw : null;
    }

    /** @param array<string,int> $out */
    private static function applyStored(array &$out, ?string $raw): void
    {
        if ($raw === null || trim($raw) === '') {
            return;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return;
        }

        foreach ($decoded as $key => $value) {
            if (isset($out[$key])) {
                $value = (int) $value;
                if ($value >= self::LOW && $value <= self::HIGH) {
                    $out[$key] = $value;
                }
            }
        }
    }

    /**
     * @return array<string, int> ค่าที่ผ่านการตรวจแล้ว พร้อมใช้บันทึก (เฉพาะหมวดที่รู้จัก)
     */
    public static function normalizeInput(mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $out = [];
        foreach ($input as $key => $value) {
            if (! is_string($key) || ! isset(self::CATEGORIES[$key])) {
                continue;
            }
            $value = (int) $value;
            $out[$key] = max(self::LOW, min(self::HIGH, $value));
        }

        return $out;
    }

    /** หมวดที่ไม่รู้จักหรือไม่มีค่าตั้ง = ส่งตามเดิม ไม่ทำให้ของเดิมหยุดทำงาน */
    public static function allows(string $category, ?int $parentId = null): bool
    {
        if (! isset(self::CATEGORIES[$category])) {
            return true;
        }

        $minimums = self::minimums($parentId);

        return self::severity($category) >= ($minimums[$category] ?? self::LOW);
    }
}
