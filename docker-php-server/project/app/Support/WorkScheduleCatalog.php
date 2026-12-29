<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-17: "วันทำงาน / เวลาทำงาน" ของใบเสนอราคาและสัญญาจ้าง — รายการกลางที่ tenant แก้จากหน้าจอได้
 * เก็บใน general_settings.work_days และ work_hours (JSON แบบ list of strings ต่างจาก catalog อื่น
 * เพราะค่าที่เลือกถูกเก็บลงรายการเอกสารเป็นตัวอักษรไทยตรง ๆ — ไม่ใช้ slug)
 * ว่าง/พัง = กลับค่า default; ตัวเลือก "อื่น ๆ" (__other__) ระบบเติมให้อัตโนมัติเสมอ
 */
class WorkScheduleCatalog
{
    public const DEFAULT_DAYS = [
        'จันทร์ - ศุกร์',
        'จันทร์ - อาทิตย์',
        'ตามตารางที่ตกลง',
    ];

    public const DEFAULT_HOURS = [
        '07.00-19.00 น.',
        '19.00-07.00 น.',
        '07.00-19.00 น. และ 19.00-07.00 น.',
    ];

    /**
     * @return list<string>
     */
    public static function days(?int $parentId = null): array
    {
        return self::read('work_days', self::DEFAULT_DAYS, $parentId);
    }

    /**
     * @return list<string>
     */
    public static function hours(?int $parentId = null): array
    {
        return self::read('work_hours', self::DEFAULT_HOURS, $parentId);
    }

    /** map สำหรับ Form::select (key = ตัวค่าเอง) + ตัวเลือกกรอกเอง */
    public static function selectOptions(array $list): array
    {
        $opts = [];
        foreach ($list as $item) {
            $opts[$item] = $item;
        }
        $opts['__other__'] = __('Other');

        return $opts;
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

    /**
     * @return list<string>
     */
    private static function read(string $key, array $defaults, ?int $parentId): array
    {
        $parentId = $parentId ?? self::currentParentId();

        try {
            $raw = GeneralSetting::getForParent($parentId)[$key] ?? null;
        } catch (\Throwable $e) {
            return $defaults;
        }

        if (! is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        $list = self::normalizeList(is_array($decoded) ? $decoded : []);

        return $list !== [] ? $list : $defaults;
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
