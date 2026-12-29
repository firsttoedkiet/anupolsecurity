<?php

namespace App\Repositories;

use App\Models\ReserveMoney;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReserveMoneyRepository
{
    public function getPaginatedByParent(
        int $parentId,
        ?string $type = null,
        int $perPage = 20,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?\Illuminate\Http\Request $request = null
    ): LengthAwarePaginator {
        $query = $this->applyListFilters(
            ReserveMoney::with(['items', 'requesterUser'])->where('parent_id', $parentId),
            $type,
            $status,
            $startDate,
            $endDate
        );

        // TOR SYS-06: ค้น/เรียง server-side ทั้งตาราง
        if ($request !== null) {
            $query = applyListSearchSort(
                $query,
                $request,
                [
                    'requester_name' => true,
                    'transfer_account' => true,
                    'account_number' => true,
                    'requester' => fn ($q, $term) => $q->orWhereHas('requesterUser', fn ($u) => $u->where('name', 'like', '%'.$term.'%')),
                ],
                ['id', 'requester_name', 'reserve_date', 'type', 'status', 'created_at'],
                'reserve_date', 'desc'
            );
        } else {
            $query->orderBy('reserve_date', 'desc');
        }

        return $query
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByIdAndParent(int $id, int $parentId): ?ReserveMoney
    {
        return ReserveMoney::with('items')
            ->where('id', $id)
            ->where('parent_id', $parentId)
            ->first();
    }

    public function getByRequesterUserId(
        int $parentId,
        int $userId,
        ?string $type = null,
        ?string $status = null
    ): Collection {
        $query = ReserveMoney::with(['items', 'requesterUser'])
            ->where('parent_id', $parentId)
            ->where(function ($q) use ($userId) {
                $q->where('requester_user_id', $userId)
                    ->orWhere(function ($q2) use ($userId) {
                        $q2->whereNull('requester_user_id')->where('created_by', $userId);
                    });
            });

        if ($type) {
            $query->where('type', $type);
        }
        if ($status) {
            $query->where('status', $status);
        }

        return $query
            ->orderBy('reserve_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getForExport(
        int $parentId,
        ?string $type = null,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        return $this->applyListFilters(
            ReserveMoney::with(['items', 'requesterUser'])->where('parent_id', $parentId),
            $type,
            $status,
            $startDate,
            $endDate
        )
            ->orderBy('reserve_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    private function applyListFilters(
        $query,
        ?string $type = null,
        ?string $status = null,
        ?string $startDate = null,
        ?string $endDate = null
    ) {
        if ($type) {
            $query->where('type', $type);
        }

        if ($status) {
            $query->where('status', $status);
        }

        if ($startDate) {
            $query->whereDate('reserve_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('reserve_date', '<=', $endDate);
        }

        return $query;
    }
}
