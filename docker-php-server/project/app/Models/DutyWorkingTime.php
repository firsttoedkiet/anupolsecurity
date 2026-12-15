<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DutyWorkingTime extends Model
{
    use HasFactory;

    /**
     * หา slot กะตามวัน — ลอง parent_id จริงก่อน แล้ว fallback legacy (parent_id = 0 หลัง import DB)
     */
    public static function resolveForDutyDay(int $dutyTimeId, string $dayName, int $parentId): ?self
    {
        $base = static::query()
            ->where('duty_time_id', $dutyTimeId)
            ->where('day', $dayName);

        $row = (clone $base)->where('parent_id', $parentId)->first();
        if ($row) {
            return $row;
        }

        if ($parentId !== 0) {
            $legacy = (clone $base)->where('parent_id', 0)->first();
            if ($legacy) {
                return $legacy;
            }
        }

        // fallback วันอื่น (หลัง import DB อาจมีแค่ Mon แต่ยามทำงาน Wed)
        return static::query()
            ->where('duty_time_id', $dutyTimeId)
            ->where(function ($q) use ($parentId) {
                $q->where('parent_id', $parentId)->orWhere('parent_id', 0);
            })
            ->whereNotNull('from_time')
            ->whereNotNull('to_time')
            ->orderByRaw('CASE WHEN day = ? THEN 0 ELSE 1 END', [$dayName])
            ->first();
    }

    public function dutyType()
    {
        return $this->hasone('App\Models\DutyTimeType', 'id', 'duty_type');
    }
}
