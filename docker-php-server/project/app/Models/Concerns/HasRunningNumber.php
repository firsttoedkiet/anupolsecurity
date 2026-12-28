<?php

namespace App\Models\Concerns;

trait HasRunningNumber
{
    /** เลขลำดับถัดไปจากเลขสูงสุดที่ใช้แล้วในคำนำหน้าเดียวกัน จึงไม่ซ้ำเมื่อมีการลบหรือขึ้นปีใหม่ */
    protected static function nextRunningNumber(string $column, string $prefix, int $parentId): int
    {
        return 1 + (int) static::where('parent_id', $parentId)
            ->where($column, 'like', $prefix . '%')
            ->pluck($column)
            ->map(fn ($no) => ctype_digit($suffix = substr((string) $no, strlen($prefix))) ? (int) $suffix : 0)
            ->max();
    }
}
