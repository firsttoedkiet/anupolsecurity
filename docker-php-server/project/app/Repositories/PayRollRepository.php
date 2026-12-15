<?php

namespace App\Repositories;

use App\Models\PayRoll;
use Illuminate\Support\Collection;

class PayRollRepository
{
    /**
     * Payroll รปภ. ของพนักงานในปีปฏิทินที่กำหนด (ตาม end_date) เรียงงวดสำหรับคิดยอดสะสม
     *
     * @return Collection<int, PayRoll>
     */
    public function guardPayrollsOrderedForYearToDate(int $parentId, int $guardId, int $calendarYear): Collection
    {
        return PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardId)
            ->whereYear('end_date', $calendarYear)
            ->where(function ($q): void {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            })
            ->orderBy('end_date')
            ->orderBy('id')
            ->get();
    }
}
