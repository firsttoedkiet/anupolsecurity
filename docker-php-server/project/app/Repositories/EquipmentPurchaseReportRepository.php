<?php

namespace App\Repositories;

use App\Models\StockRequisition;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class EquipmentPurchaseReportRepository
{
    /**
     * ใบเบิกพัสดุที่อยู่ในช่วงวันที่รายงาน (ใช้ COALESCE(disbursed_at, created_at))
     *
     * @return Collection<int, StockRequisition>
     */
    public function requisitionsBetween(int $parentId, Carbon $from, Carbon $to): Collection
    {
        return StockRequisition::query()
            ->with(['items.stockItem.category', 'requester.guards'])
            ->where('parent_id', $parentId)
            ->whereNotIn('status', ['draft', 'rejected'])
            ->whereRaw('COALESCE(disbursed_at, created_at) BETWEEN ? AND ?', [$from, $to])
            ->orderByRaw('COALESCE(disbursed_at, created_at) ASC')
            ->orderBy('id')
            ->get();
    }
}
