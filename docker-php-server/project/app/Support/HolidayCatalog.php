<?php

namespace App\Support;

use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Auth;

/**
 * TOR SYS-05: "วันหยุด" ตัวแปรที่ 4 ตาม TOR — เดิมระบบไม่มี concept วันหยุดนักขัตฤกษ์เลย
 * ตั้งค่าผ่าน General Settings → general_settings.holidays (JSON)
 * รูปแบบ: [{"date":"2026-01-01","name":"วันขึ้นปีใหม่"}, ...]
 * หมายเหตุ: ยังไม่ผูกกับ logic สายงานัดอัตโนมัติของ รปภ. (หน้างานลูกค้าเปิดแม้วันหยุดบริษัท)
 * — รอ owner ยืนยันขอบเขต (พนักงานออฟฟิต/รปภ.) ก่อนต่อ consumer ถัดไป
 */
class HolidayCatalog
{
    public const MAX_ROWS = 200;

    /** @var array<int, list<array{date: string, name: string}>> */
    private static array $cache = [];

    /** ล้าง request-cache — เรียกหลัง save general_settings (tests/หน้าจอแก้ค่าแล้วอ่านต่อทันที) */
    public static function flushCache(): void
    {
        self::$cache = [];
    }

    /**
     * @return list<array{date: string, name: string}> เรียงตามวันที่
     */
    public static function rows(?int $parentId = null): array
    {
        $parentId = $parentId ?? self::currentParentId();

        if (isset(self::$cache[$parentId])) {
            return self::$cache[$parentId];
        }

        self::$cache[$parentId] = $loaded = self::loadRows($parentId);

        return $loaded;
    }

    private static function loadRows(int $parentId): array
    {

        try {
            $raw = GeneralSetting::getForParent($parentId)['holidays'] ?? null;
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

        $out = [];
        $seen = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $date = trim((string) ($row['date'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if (! self::validDate($date) || $name === '' || isset($seen[$date])) {
                continue;
            }
            $seen[$date] = true;
            $out[] = ['date' => $date, 'name' => mb_substr($name, 0, 80)];
            if (count($out) >= self::MAX_ROWS) {
                break;
            }
        }

        usort($out, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $out;
    }

    /**
     * @return list<array{date: string, name: string}> เฉพาะปี พ.ศ./ค.ศ. ที่ถาม
     */
    public static function forYear(int $year, ?int $parentId = null): array
    {
        $prefix = sprintf('%04d-', $year);

        return array_values(array_filter(
            self::rows($parentId),
            fn ($r) => str_starts_with($r['date'], $prefix)
        ));
    }

    public static function isHoliday($date, ?int $parentId = null): bool
    {
        $ymd = self::toYmd($date);
        if ($ymd === null) {
            return false;
        }
        foreach (self::rows($parentId) as $row) {
            if ($row['date'] === $ymd) {
                return true;
            }
        }

        return false;
    }

    public static function name(?string $ymd, ?int $parentId = null): ?string
    {
        foreach (self::rows($parentId) as $row) {
            if ($row['date'] === $ymd) {
                return $row['name'];
            }
        }

        return null;
    }

    /**
     * @param array<int|string, mixed> $rows input ฟอร์ม holidays_rows[][date]/[name]
     * @return list<array{date: string, name: string}>
     */
    public static function normalizeRows(array $rows): array
    {
        $clean = [];
        $seen = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $dateRaw = trim((string) ($row['date'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if ($dateRaw === '' && $name === '') {
                continue;
            }
            // batch 7.3d: รับปี พ.ศ. จากฟอร์ม (2400+ = แปลงเป็น ค.ศ. ก่อนเก็บ) — ผู้ใช้ไทยพิมพ์ 2569 เป็นธรรมชาติ
            $date = self::canonDate($dateRaw);
            if ($date === null || $name === '' || mb_strlen($name) > 80) {
                continue;
            }
            if (isset($seen[$date])) {
                continue;
            }
            $seen[$date] = true;
            $clean[] = ['date' => $date, 'name' => $name];
            if (count($clean) >= self::MAX_ROWS) {
                break;
            }
        }

        usort($clean, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $clean;
    }

    /**
     * batch 7.3c: วิเคราะห์ว่าทำไม normalizeRows ทิ้งบางแถว (ตัดสินตามลำดับเดียวกับ normalizeRows)
     * แถวว่างเปล่าทั้งสองช่องไม่นับเป็นปัญหา (ผู้ใช้กด + แล้วไม่กรอก)
     *
     * @param  array<int|string, mixed>  $rows  input ฟอร์ม holidays_rows
     * @return array{no_date:int,no_name:int,too_long:int,dup:int,over:int}
     */
    public static function droppedReasons(array $rows): array
    {
        $out = ['no_date' => 0, 'no_name' => 0, 'too_long' => 0, 'dup' => 0, 'over' => 0];
        $seen = [];
        $accepted = 0;
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $date = self::canonDate(trim((string) ($row['date'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));
            if (trim((string) ($row['date'] ?? '')) === '' && $name === '') {
                continue;
            }
            if ($date === null) {
                $out['no_date']++;
                continue;
            }
            if ($name === '') {
                $out['no_name']++;
                continue;
            }
            if (mb_strlen($name) > 80) {
                $out['too_long']++;
                continue;
            }
            if (isset($seen[$date])) {
                $out['dup']++;
                continue;
            }
            if ($accepted >= self::MAX_ROWS) {
                $out['over']++;
                continue;
            }
            $seen[$date] = true;
            $accepted++;
        }

        return $out;
    }

    /**
     * batch 7.3e: แปลงวันที่จากฟอร์มก่อน validate — ปลีกปี พ.ศ. (2400–2800 → −543)
     * ตามสูตรเดียวกับ BuddhistEraYearNormalizer (ผู้ใช้ไทยพิมพ์ 2569-12-31 ต้องผ่าน)
     * คืน Y-m-d (ค.ศ.) หรือ null เมื่อใช้ไม่ได้
     */
    private static function canonDate(string $raw): ?string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $raw) !== 1) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $raw));
        if ($y >= 2400 && $y <= 2800) {
            $y -= 543;
        }
        if ($y < 1990 || $y > 2200 || ! checkdate($m, $d, $y)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    private static function validDate(string $date): bool
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date) !== 1) {
            return false;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));

        return checkdate($m, $d, $y) && $y >= 1990 && $y <= 2200;
    }

    private static function toYmd($date): ?string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('Y-m-d');
        }
        if (! is_string($date) || trim($date) === '') {
            return null;
        }
        $ts = strtotime(trim($date));

        return $ts === false ? null : date('Y-m-d', $ts);
    }

    public static function currentParentId(): int
    {
        foreach (['web', 'sanctum', 'api'] as $guard) {
            try {
                $u = Auth::guard($guard)->user();
            } catch (\Throwable $e) {
                continue;
            }
            if (! $u) {
                continue;
            }

            // ตรง semanticsเดียวกับ parentId() helper (helper.php) — จอ General Settings
            // บันทึกรายการใต้ id ตาม helper นี้ ถ้า อ่านด้วย raw parent_id เจ้าของ (owner) จะไม่เห็นของตัว
            if (in_array($u->type ?? '', ['owner', 'super admin'], true)) {
                return (int) (($u->tenant_root_user_id ?? null) ?: $u->id);
            }

            return (int) ($u->parent_id ?? 0);
        }

        return 0;
    }
}
