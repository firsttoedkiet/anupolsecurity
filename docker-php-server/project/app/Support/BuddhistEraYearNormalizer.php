<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\Exceptions\InvalidFormatException;

/**
 * ถ้าวันที่บันทึกปีเป็น พ.ศ. (เลขปีสูง มัก 2480+) ให้ถือว่าตั้งใจเป็น พ.ศ. แล้วแปลงเป็น ค.ศ.
 * ใช้กับฟิลด์วันเข้าร่วม/วันเข้างานเมื่อผู้ใช้อาจกรอกสลับ ค.ศ./พ.ศ.
 */
final class BuddhistEraYearNormalizer
{
    /** เกินช่วงนี้ถือว่าเป็นปี พ.ศ. ที่ควรถอด 543 (ไม่รวมถ้าเป็น ปี ค.ศ. เกินจะใช้งานในอนาคตไกล) */
    private const MIN_YEAR_LIKELY_BE = 2400;

    /** ตัดกรณีปี พ.ศ. จากอนาคตไม่สมเหตุสมผล / เป็น ปี ค.ศ. ธรรมดาในอนาคต */
    private const MAX_YEAR_LIKELY_BE = 2800;

    public static function joinDateYearToGregorianCarbon(Carbon|string|null $value): ?Carbon
    {
        $c = self::parseToCarbonStartOfDay($value);
        if ($c === null) {
            return null;
        }
        $y = (int) $c->year;
        if ($y >= self::MIN_YEAR_LIKELY_BE && $y <= self::MAX_YEAR_LIKELY_BE) {
            $gy = $y - 543;

            return Carbon::parse(sprintf('%04d-%02d-%02d', $gy, (int) $c->month, (int) $c->day))->startOfDay();
        }

        return $c->copy()->startOfDay();
    }

    public static function joinDateYearToGregorianDateString(?string $ymd): ?string
    {
        if ($ymd === null || trim($ymd) === '') {
            return null;
        }
        try {
            $c = Carbon::parse($ymd)->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
        $n = self::joinDateYearToGregorianCarbon($c);

        return $n?->format('Y-m-d');
    }

    private static function parseToCarbonStartOfDay(Carbon|string|null $value): ?Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy()->startOfDay();
        }
        if ($value === null || $value === '') {
            return null;
        }
        try {
            return Carbon::parse((string) $value)->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
