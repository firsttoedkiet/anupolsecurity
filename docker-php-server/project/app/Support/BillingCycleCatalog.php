<?php

namespace App\Support;

/**
 * รอบวางบิลที่ใช้ร่วมกันตั้งแต่ลูกค้า ใบเสนอราคา สัญญา จนถึงหน้าออกใบวางบิล
 */
class BillingCycleCatalog
{
    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            'monthly' => __('รายเดือน'),
            'bi_monthly' => __('เดือนละ 2 ครั้ง (ทุก 15 วัน)'),
            // biweekly และ yearly มีในข้อมูลลูกค้าอยู่ก่อนแล้ว จึงต้องส่งต่อได้
            'biweekly' => __('ทุก 2 สัปดาห์'),
            'quarterly' => __('รายไตรมาส'),
            'yearly' => __('รายปี'),
            'one_time' => __('ครั้งเดียว (จบงาน)'),
            'custom' => __('กำหนดเอง'),
        ];
    }

    public static function label(?string $key): string
    {
        return $key === null || $key === '' ? '' : (self::options()[$key] ?? $key);
    }

    /** ข้อความสรุป เช่น "รายเดือน · วางบิลวันที่ 25 · เครดิต 30 วัน" */
    public static function summary(?string $cycle, int|string|null $day, ?string $condition): string
    {
        return implode(' · ', array_filter([
            self::label($cycle),
            $day ? __('วางบิลวันที่ :day', ['day' => (int) $day]) : '',
            trim((string) $condition),
        ]));
    }

    /** @return array<string, mixed> กฎตรวจค่าที่ใช้ในฟอร์มใบเสนอราคา */
    public static function rules(): array
    {
        return [
            'billing_cycle' => ['nullable', 'string', 'in:' . implode(',', array_keys(self::options()))],
            'billing_day' => ['nullable', 'integer', 'min:1', 'max:31'],
            'billing_condition' => ['nullable', 'string', 'max:255'],
            'operational_notes' => ['nullable', 'string', 'max:3000'],
            'event_start_date' => ['nullable', 'date'],
            'event_end_date' => ['nullable', 'date', 'after_or_equal:event_start_date'],
            'is_annual_event' => ['nullable', 'boolean'],
        ];
    }
}
