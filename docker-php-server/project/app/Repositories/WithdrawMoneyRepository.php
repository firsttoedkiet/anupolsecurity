<?php

namespace App\Repositories;

use App\Models\WithdrawMoney;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WithdrawMoneyRepository
{
    /**
     * ชื่อหน่วยงาน (ลูกค้า)
     * - รปภ.: จาก schedulings ล่าสุด
     * - ผู้ใช้ (มอบหมาย client-user-assignment): จาก client_user_assignments ที่ครอบคลุมวันเบิก
     *
     * @return array<int, string|\Illuminate\Database\Query\Expression>
     */
    private function selectWithResolvedClientName(): array
    {
        return [
            'withdraw_money.*',
            DB::raw('(
                COALESCE(
                    ('.$this->schedulingClientNameSubquery().'),
                    ('.$this->clientUserAssignmentClientNameSubquery().')
                )
            ) AS client_name'),
        ];
    }

    private function schedulingClientNameSubquery(): string
    {
        return '
            SELECT client_users.name
            FROM schedulings
            INNER JOIN users AS client_users ON client_users.id = schedulings.client
            WHERE schedulings.guard_id = withdraw_money.guard_id
            AND schedulings.parent_id = withdraw_money.parent_id
            ORDER BY schedulings.id DESC
            LIMIT 1
        ';
    }

    private function clientUserAssignmentClientNameSubquery(): string
    {
        return '
            SELECT client_users.name
            FROM client_user_assignments AS cua
            INNER JOIN users AS client_users ON client_users.id = cua.client_id
            WHERE cua.user_id = withdraw_money.guard_id
            AND cua.parent_id = withdraw_money.parent_id
            AND cua.start_date <= withdraw_money.withdraw_date
            AND cua.end_date >= withdraw_money.withdraw_date
            ORDER BY cua.id DESC
            LIMIT 1
        ';
    }

    public function getByParentId(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $query = $this->indexListBaseQuery(
            $parentId,
            $guardId,
            $status,
            $withdrawalType,
            $startDate,
            $endDate
        );

        return $query->select($this->selectWithResolvedClientName())
            ->with('userData.guards.types')
            ->orderBy('withdraw_date', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * ยอดรวมจำนวนเงิน ตามตัวกรองเดียวกับ getByParentId
     */
    public function sumAmountForIndexList(
        int $parentId,
        $guardId = null,
        ?string $status = null,
        ?string $withdrawalType = null,
        ?string $startDate = null,
        ?string $endDate = null
    ): float {
        $q = $this->indexListBaseQuery(
            $parentId,
            $guardId,
            $status,
            $withdrawalType,
            $startDate,
            $endDate
        );

        return (float) $q->sum('amount');
    }

    /**
     * @param int|string|null $guardId
     */
    private function indexListBaseQuery(
        int $parentId,
        $guardId,
        ?string $status,
        ?string $withdrawalType,
        ?string $startDate,
        ?string $endDate
    ): \Illuminate\Database\Eloquent\Builder {
        $query = WithdrawMoney::query()->where('parent_id', $parentId);

        if ($guardId !== null) {
            $query->where('guard_id', $guardId);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($withdrawalType !== null && $withdrawalType !== '') {
            $query->where('withdrawal_type', $withdrawalType);
        }

        if ($startDate !== null && $startDate !== '') {
            $query->where('withdraw_date', '>=', $startDate);
        }

        if ($endDate !== null && $endDate !== '') {
            $query->where('withdraw_date', '<=', $endDate);
        }

        return $query;
    }

    public function getForReport(int $parentId, ?int $guardId = null, ?string $status = null, ?string $startDate = null, ?string $endDate = null, ?string $tier = null, ?string $withdrawalType = null): Collection
    {
        $query = WithdrawMoney::with('userData.guards.types')
            ->select($this->selectWithResolvedClientName())
            ->where('parent_id', $parentId)
            ->orderBy('withdraw_date', 'asc')
            ->orderBy('id', 'asc');

        if ($guardId !== null) {
            $query->where('guard_id', $guardId);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        if ($startDate !== null) {
            $query->where('withdraw_date', '>=', $startDate);
        }

        if ($endDate !== null) {
            $query->where('withdraw_date', '<=', $endDate);
        }

        if ($tier !== null && $tier !== '') {
            $query->where('tier', $tier);
        }

        if ($withdrawalType !== null && $withdrawalType !== '') {
            $query->where('withdrawal_type', $withdrawalType);
        }

        return $query->get();
    }

    public function getPaginated(int $parentId, int $perPage = 15, ?int $guardId = null, ?string $status = null): LengthAwarePaginator
    {
        $query = WithdrawMoney::with('userData.guards.types')
            ->where('parent_id', $parentId)
            ->orderBy('withdraw_date', 'desc')
            ->orderBy('id', 'desc');

        if ($guardId !== null) {
            $query->where('guard_id', $guardId);
        }

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->paginate($perPage);
    }

    public function create(array $data): WithdrawMoney
    {
        return WithdrawMoney::create($data);
    }

    public function findById(int $id, ?int $parentId = null): ?WithdrawMoney
    {
        $query = WithdrawMoney::query()
            ->select($this->selectWithResolvedClientName())
            ->with('userData.guards');

        if ($parentId !== null) {
            $query->where('parent_id', $parentId);
        }

        return $query->find($id);
    }

    public function countByGuardAndDateRange(int $guardId, string $startDate, string $endDate): int
    {
        return WithdrawMoney::where('guard_id', $guardId)
            ->where('withdrawal_type', 'normal')
            ->whereBetween('withdraw_date', [$startDate, $endDate])
            ->count();
    }

    public function countByGuardWithdrawalTypeAndDateRange(int $guardId, string $withdrawalType, string $startDate, string $endDate): int
    {
        return WithdrawMoney::where('guard_id', $guardId)
            ->where('withdrawal_type', $withdrawalType)
            ->whereBetween('withdraw_date', [$startDate, $endDate])
            ->count();
    }

    public function hasWithdrawOnDateForWithdrawalType(int $guardId, string $date, string $withdrawalType): bool
    {
        return WithdrawMoney::where('guard_id', $guardId)
            ->where('withdrawal_type', $withdrawalType)
            ->where('withdraw_date', $date)
            ->exists();
    }

    public function countByGuardAndWeek(int $guardId, int $year, int $week): int
    {
        $startOfWeek = Carbon::now()->setISODate($year, $week)->startOfWeek();
        $endOfWeek = $startOfWeek->copy()->endOfWeek();

        return WithdrawMoney::where('guard_id', $guardId)
            ->where('withdrawal_type', 'normal')
            ->whereBetween('withdraw_date', [$startOfWeek->format('Y-m-d'), $endOfWeek->format('Y-m-d')])
            ->count();
    }

    public function hasWithdrawOnDate(int $guardId, string $date): bool
    {
        return WithdrawMoney::where('guard_id', $guardId)
            ->where('withdrawal_type', 'normal')
            ->where('withdraw_date', $date)
            ->exists();
    }

    public function hasWithdrawOnDayOfMonth(int $guardId, int $day, string $monthYear): bool
    {
        $date = Carbon::parse($monthYear)->day($day)->format('Y-m-d');
        return $this->hasWithdrawOnDate($guardId, $date);
    }

    /**
     * @return float|int|string|null
     */
    public function sumNormalAmountOnDate(int $guardId, string $dateYmd, ?int $excludeWithdrawId = null)
    {
        $q = WithdrawMoney::query()
            ->where('guard_id', $guardId)
            ->where('withdrawal_type', WithdrawMoney::TYPE_NORMAL)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereDate('withdraw_date', $dateYmd);

        if ($excludeWithdrawId !== null) {
            $q->where('id', '!=', $excludeWithdrawId);
        }

        return $q->sum('amount');
    }

    public function countNormalWithdrawalsInIsoWeek(int $guardId, Carbon $anyDateInWeek, ?int $excludeWithdrawId = null): int
    {
        $start = $anyDateInWeek->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        $end = $anyDateInWeek->copy()->endOfWeek(Carbon::SUNDAY)->format('Y-m-d');

        return $this->countNormalWithdrawalsBetween($guardId, $start, $end, $excludeWithdrawId);
    }

    /**
     * @return float|int|string|null
     */
    public function sumNormalAmountInIsoWeek(int $guardId, Carbon $anyDateInWeek, ?int $excludeWithdrawId = null)
    {
        $start = $anyDateInWeek->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        $end = $anyDateInWeek->copy()->endOfWeek(Carbon::SUNDAY)->format('Y-m-d');

        $q = WithdrawMoney::query()
            ->where('guard_id', $guardId)
            ->where('withdrawal_type', WithdrawMoney::TYPE_NORMAL)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereBetween('withdraw_date', [$start, $end]);

        if ($excludeWithdrawId !== null) {
            $q->where('id', '!=', $excludeWithdrawId);
        }

        return $q->sum('amount');
    }

    public function countNormalWithdrawalsInCalendarMonth(int $guardId, Carbon $monthAnchor, ?int $excludeWithdrawId = null): int
    {
        $start = $monthAnchor->copy()->startOfMonth()->format('Y-m-d');
        $end = $monthAnchor->copy()->endOfMonth()->format('Y-m-d');

        return $this->countNormalWithdrawalsBetween($guardId, $start, $end, $excludeWithdrawId);
    }

    public function countNormalWithdrawalsBetween(int $guardId, string $startYmd, string $endYmd, ?int $excludeWithdrawId = null): int
    {
        $q = WithdrawMoney::query()
            ->where('guard_id', $guardId)
            ->where('withdrawal_type', WithdrawMoney::TYPE_NORMAL)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereBetween('withdraw_date', [$startYmd, $endYmd]);

        if ($excludeWithdrawId !== null) {
            $q->where('id', '!=', $excludeWithdrawId);
        }

        return (int) $q->count();
    }

    public function countNonSecurityGuardWithdrawalsInCalendarMonth(int $guardId, Carbon $monthAnchor, ?int $excludeWithdrawId = null): int
    {
        $start = $monthAnchor->copy()->startOfMonth()->format('Y-m-d');
        $end = $monthAnchor->copy()->endOfMonth()->format('Y-m-d');

        $q = WithdrawMoney::query()
            ->where('guard_id', $guardId)
            ->where('withdrawal_type', WithdrawMoney::TYPE_NON_SECURITY_GUARD)
            ->whereIn('status', ['Pending', 'Approved'])
            ->whereBetween('withdraw_date', [$start, $end]);

        if ($excludeWithdrawId !== null) {
            $q->where('id', '!=', $excludeWithdrawId);
        }

        return (int) $q->count();
    }
}
