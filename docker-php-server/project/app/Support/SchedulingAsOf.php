<?php

namespace App\Support;

use App\Models\Scheduling;
use Illuminate\Support\Carbon;

/**
 * สถานะการมอบหมายงาน (scheduling) เมื่อมองจากวันที่อ้างอิงหนึ่งวัน
 */
final class SchedulingAsOf
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    public const STATUS_UPCOMING = 'upcoming';

    public const STATUS_LEGACY = 'legacy';

    /**
     * @return self::STATUS_*
     */
    public static function status(Scheduling $scheduling, string $viewDateYmd): string
    {
        $d = $viewDateYmd;
        $start = self::toDateStringOrNull($scheduling->start_date);
        $end = self::toDateStringOrNull($scheduling->end_date);

        if ($start === null && $end === null) {
            return self::STATUS_LEGACY;
        }

        if ($start !== null && $d < $start) {
            return self::STATUS_UPCOMING;
        }

        if ($end !== null && $d > $end) {
            return self::STATUS_ENDED;
        }

        return self::STATUS_ACTIVE;
    }

    private static function toDateStringOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Carbon::parse($value)->format('Y-m-d');
    }
}
