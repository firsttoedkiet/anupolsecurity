<?php

namespace App\Repositories;

use App\Models\Scheduling;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SchedulingRepository
{
    public function create(array $data): Scheduling
    {
        return Scheduling::query()->create($data);
    }

    public function findForParent(int $id, int $parentId): ?Scheduling
    {
        return Scheduling::query()
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function deleteManyForParent(array $ids, int $parentId): int
    {
        if ($ids === []) {
            return 0;
        }

        return Scheduling::query()
            ->where('parent_id', $parentId)
            ->whereIn('id', $ids)
            ->delete();
    }

    /**
     * ตารางงานของรปภ. ที่ยังคาบเกี่ยวกับวันที่กำหนดเป็นต้นไป (วันสิ้นสุดยังไม่ผ่าน)
     */
    public function getActiveForGuardFromDate(int $parentId, int $guardUserId, string $fromDate): Collection
    {
        return Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardUserId)
            ->where('end_date', '>=', $fromDate)
            ->get(['id', 'start_date', 'end_date', 'duty_time']);
    }

    /**
     * @return Builder<Scheduling>
     */
    private function queryForGuardClientWithOptionalDateOverlap(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $rangeFrom,
        ?string $rangeTo
    ): Builder {
        $q = Scheduling::query()
            ->with(['locationes', 'dutys'])
            ->where('parent_id', $parentId)
            ->where('guard_id', $guardUserId)
            ->where('client', $clientUserId);

        $hasFrom = $rangeFrom !== null && $rangeFrom !== '';
        $hasTo = $rangeTo !== null && $rangeTo !== '';

        if ($hasFrom && $hasTo) {
            $q->where(function ($w) use ($rangeFrom, $rangeTo) {
                $w->where(function ($x) use ($rangeTo) {
                    $x->whereNull('start_date')->orWhereDate('start_date', '<=', $rangeTo);
                })->where(function ($x) use ($rangeFrom) {
                    $x->whereNull('end_date')->orWhereDate('end_date', '>=', $rangeFrom);
                });
            });
        } elseif ($hasFrom) {
            $q->where(function ($w) use ($rangeFrom) {
                $w->whereNull('end_date')->orWhereDate('end_date', '>=', $rangeFrom);
            });
        } elseif ($hasTo) {
            $q->where(function ($w) use ($rangeTo) {
                $w->whereNull('start_date')->orWhereDate('start_date', '<=', $rangeTo);
            });
        }

        return $q->orderByRaw('start_date IS NULL')
            ->orderByDesc('start_date')
            ->orderByDesc('id');
    }

    /**
     * รายการมอบหมายงานของรปภ. ต่อลูกค้า (ทุกช่วง รวมที่จบแล้วและกำลังทำ)
     * หากมี date_from / date_to จะคัดเฉพาะรายการที่ช่วงมอบหมายคาบเกี่ยวกับช่วงนั้น
     *
     * @return Collection<int, Scheduling>
     */
    public function listForGuardClientWithOptionalDateOverlap(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $rangeFrom,
        ?string $rangeTo
    ): Collection {
        return $this->queryForGuardClientWithOptionalDateOverlap(
            $parentId,
            $guardUserId,
            $clientUserId,
            $rangeFrom,
            $rangeTo
        )->get();
    }

    /**
     * เหมือน listForGuardClientWithOptionalDateOverlap แต่แบ่งหน้า
     */
    public function paginateForGuardClientWithOptionalDateOverlap(
        int $parentId,
        int $guardUserId,
        int $clientUserId,
        ?string $rangeFrom,
        ?string $rangeTo,
        int $perPage = 15,
        string $pageName = 'ga_scheduling_page'
    ): LengthAwarePaginator {
        return $this->queryForGuardClientWithOptionalDateOverlap(
            $parentId,
            $guardUserId,
            $clientUserId,
            $rangeFrom,
            $rangeTo
        )->paginate($perPage, ['*'], $pageName)->withQueryString();
    }
}
