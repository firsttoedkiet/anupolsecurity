<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;

/** Model ที่ใช้ต้องประกาศ $runningNumbers เป็น [คอลัมน์ => ชื่อเมธอดที่ออกเลข] */
trait HasRunningNumber
{
    private static bool $readLatestNumber = false;

    /** เลขลำดับถัดไปจากเลขสูงสุดที่ใช้แล้วในคำนำหน้าเดียวกัน จึงไม่ซ้ำเมื่อมีการลบหรือขึ้นปีใหม่ */
    protected static function nextRunningNumber(string $column, string $prefix, int $parentId): int
    {
        return 1 + (int) static::where('parent_id', $parentId)
            ->where($column, 'like', $prefix . '%')
            ->when(self::$readLatestNumber, fn ($q) => $q->lockForUpdate())
            ->pluck($column)
            ->map(fn ($no) => ctype_digit($suffix = substr((string) $no, strlen($prefix))) ? (int) $suffix : 0)
            ->max();
    }

    /** ถ้ามีคนได้เลขเดียวกันไปก่อน ให้ออกเลขใหม่แล้วบันทึกอีกครั้ง */
    protected function performInsert(Builder $query)
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return parent::performInsert($query);
            } catch (QueryException $e) {
                if ($attempt >= 5 || (int) ($e->errorInfo[1] ?? 0) !== 1062 || !str_contains($e->getMessage(), '_running_no_unique')) {
                    throw $e;
                }
                // ล็อกตอนอ่าน เพื่อให้เห็นเลขล่าสุดแม้อยู่ใน transaction ที่เริ่มก่อนอีกคนบันทึก
                self::$readLatestNumber = true;
                try {
                    foreach (static::$runningNumbers as $column => $generator) {
                        $this->setAttribute($column, static::$generator((int) $this->parent_id));
                    }
                } finally {
                    self::$readLatestNumber = false;
                }
            }
        }
    }
}
