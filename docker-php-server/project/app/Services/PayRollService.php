<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\PatrolWorkVisit;
use App\Models\PayRoll;
use App\Models\UserTimeAttendance;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PayRollService
{
    public const INDEX_PERIOD_MONTH = 'month';

    public const INDEX_PERIOD_FIRST = 'first';

    public const INDEX_PERIOD_SECOND = 'second';

    public const INDEX_PERIOD_26_25 = 'period_26_25';

    /**
     * @return array<string, string>
     */
    public static function indexPeriodScopeLabels(): array
    {
        return [
            self::INDEX_PERIOD_MONTH => __('employee_working_summary.period_scope_month'),
            self::INDEX_PERIOD_FIRST => __('employee_working_summary.period_first_half'),
            self::INDEX_PERIOD_SECOND => __('employee_working_summary.period_second_half'),
            self::INDEX_PERIOD_26_25 => __('employee_working_summary.period_26_25'),
        ];
    }

    /**
     * @return array{date_from: string, date_to: string}
     */
    public function resolveIndexPeriodDateRange(string $salaryMonth, ?string $periodScope = null): array
    {
        $monthStart = Carbon::parse($salaryMonth.'-01')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $scope = $periodScope ?: self::INDEX_PERIOD_MONTH;
        if (! in_array($scope, [self::INDEX_PERIOD_MONTH, self::INDEX_PERIOD_FIRST, self::INDEX_PERIOD_SECOND, self::INDEX_PERIOD_26_25], true)) {
            $scope = self::INDEX_PERIOD_MONTH;
        }

        if ($scope === self::INDEX_PERIOD_FIRST) {
            return [
                'date_from' => $monthStart->format('Y-m-d'),
                'date_to' => $monthStart->copy()->day(15)->format('Y-m-d'),
            ];
        }

        if ($scope === self::INDEX_PERIOD_SECOND) {
            return [
                'date_from' => $monthStart->copy()->day(16)->format('Y-m-d'),
                'date_to' => $monthEnd->format('Y-m-d'),
            ];
        }

        if ($scope === self::INDEX_PERIOD_26_25) {
            return [
                'date_from' => $monthStart->copy()->subMonth()->day(26)->format('Y-m-d'),
                'date_to' => $monthStart->copy()->day(25)->format('Y-m-d'),
            ];
        }

        return [
            'date_from' => $monthStart->format('Y-m-d'),
            'date_to' => $monthEnd->format('Y-m-d'),
        ];
    }

    /**
    * @return array{guard_id?: int, guard_type?: int, client_id?: int, status?: string, date_from?: string, date_to?: string, salary_month?: string, period_scope?: string}
     */
    public function normalizeGuardIndexFilters(array $input): array
    {
        $status = ! empty($input['status']) ? (string) $input['status'] : null;
        if ($status !== null && ! in_array($status, ['Paid', 'Unpaid'], true)) {
            $status = null;
        }

        $filters = array_filter([
            'guard_id' => ! empty($input['guard_id']) ? (int) $input['guard_id'] : null,
            'guard_type' => ! empty($input['guard_type']) ? (int) $input['guard_type'] : null,
            'client_id' => ! empty($input['client_id']) ? (int) $input['client_id'] : null,
            'status' => $status,
            'salary_month' => ! empty($input['salary_month']) ? (string) $input['salary_month'] : null,
            'period_scope' => ! empty($input['period_scope']) ? (string) $input['period_scope'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        return array_merge($filters, $this->indexPeriodDatesFromInput($input));
    }

    /**
     * @return array{user_id?: int, status?: string, date_from?: string, date_to?: string, salary_month?: string, period_scope?: string}
     */
    public function normalizeUserIndexFilters(array $input): array
    {
        $status = ! empty($input['status']) ? (string) $input['status'] : null;
        if ($status !== null && ! in_array($status, ['Paid', 'Unpaid'], true)) {
            $status = null;
        }

        $filters = array_filter([
            'user_id' => ! empty($input['user_id']) ? (int) $input['user_id'] : null,
            'status' => $status,
            'salary_month' => ! empty($input['salary_month']) ? (string) $input['salary_month'] : null,
            'period_scope' => ! empty($input['period_scope']) ? (string) $input['period_scope'] : null,
        ], fn ($v) => $v !== null && $v !== '');

        return array_merge($filters, $this->indexPeriodDatesFromInput($input));
    }

    /**
     * @return array{date_from?: string, date_to?: string}
     */
    private function indexPeriodDatesFromInput(array $input): array
    {
        if (empty($input['salary_month'])) {
            return [];
        }

        $periodDates = $this->resolveIndexPeriodDateRange(
            (string) $input['salary_month'],
            ! empty($input['period_scope']) ? (string) $input['period_scope'] : self::INDEX_PERIOD_MONTH
        );

        return array_filter($periodDates, fn ($v) => $v !== null && $v !== '');
    }

    /**
    * @param  array{guard_id?: int, guard_type?: int, client_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function guardPayrollsIndexQuery(int $parentId, ?int $forcedGuardId, array $filters = []): Builder
    {
        $query = PayRoll::query()
            ->with(['UserData.guards.types'])
            ->where('parent_id', $parentId)
            ->where(function (Builder $q): void {
                $q->where('payroll_kind', 'guard')->orWhereNull('payroll_kind');
            });

        if ($forcedGuardId !== null) {
            $query->where('guard_id', $forcedGuardId);
        } else {
            $this->applyGuardIndexFilters($query, $parentId, $filters);
        }

        $query->orderByDesc('id');

        return $query;
    }

    /**
    * @param  array{guard_id?: int, guard_type?: int, client_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function guardPayrollsForIndex(int $parentId, ?int $forcedGuardId, array $filters = []): LengthAwarePaginator
    {
        return $this->guardPayrollsIndexQuery($parentId, $forcedGuardId, $filters)
            ->paginate(datatableListPerPage());
    }

    /**
    * @param  array{guard_id?: int, guard_type?: int, client_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     * @return EloquentCollection<int, PayRoll>
     */
    public function guardPayrollsForIndexExport(int $parentId, ?int $forcedGuardId, array $filters = []): EloquentCollection
    {
        return $this->guardPayrollsIndexQuery($parentId, $forcedGuardId, $filters)->get();
    }

    /**
    * @param  array{guard_id?: int, guard_type?: int, client_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function sumSalaryForIndexFilters(int $parentId, ?int $forcedGuardId, array $filters = []): float
    {
        return (float) $this->guardPayrollsIndexQuery($parentId, $forcedGuardId, $filters)->sum('salary');
    }

    /**
     * @param  array{guard_id?: int, guard_type?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    private function applyGuardIndexFilters(Builder $query, int $parentId, array $filters): void
    {
        if (! empty($filters['guard_id'])) {
            $query->where('guard_id', (int) $filters['guard_id']);
        }

        if (! empty($filters['guard_type'])) {
            $query->whereHas('UserData', function (Builder $uq) use ($filters): void {
                $uq->whereHas('guards', function (Builder $gq) use ($filters): void {
                    $gq->where('guard_type', (int) $filters['guard_type']);
                });
            });
        }

        if (! empty($filters['client_id'])) {
            $query->whereHas('UserData.latestSchedulingAsGuard', function (Builder $sq) use ($parentId, $filters): void {
                $sq->where('parent_id', $parentId)
                    ->where('client', (int) $filters['client_id']);
            });
        }

        $this->applySharedIndexFilters($query, $filters);
    }

    /**
     * @param  array{user_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function applyUserPayrollIndexFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['user_id'])) {
            $query->where('guard_id', (int) $filters['user_id']);
        }

        $this->applySharedIndexFilters($query, $filters);
    }

    /**
     * @param  array{status?: string, date_from?: string, date_to?: string}  $filters
     */
    private function applySharedIndexFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['date_from']) && ! empty($filters['date_to'])) {
            $query->whereDate('start_date', '>=', $filters['date_from'])
                ->whereDate('end_date', '<=', $filters['date_to']);
        } elseif (! empty($filters['date_from'])) {
            $query->whereDate('end_date', '>=', $filters['date_from']);
        } elseif (! empty($filters['date_to'])) {
            $query->whereDate('start_date', '<=', $filters['date_to']);
        }
    }

    /**
     * ยอดรวมเงินเดือน (salary) ของรายการที่แสดงในหน้า payroll index เท่านั้น
     */
    public function sumSalaryForIndexList(Collection $payRolls): float
    {
        return (float) $payRolls->sum(fn ($item) => (float) ($item->salary ?? 0));
    }

    /**
     * @param  array{user_id?: int, status?: string, date_from?: string, date_to?: string}  $filters
     */
    public function sumSalaryForUserPayrollIndex(int $parentId, array $filters = []): float
    {
        $query = PayRoll::query()
            ->where('parent_id', $parentId)
            ->where('payroll_kind', 'user');

        $this->applyUserPayrollIndexFilters($query, $filters);

        return (float) $query->sum('salary');
    }

    /**
     * Soft-delete payroll (ยังอยู่ใน DB แต่ไม่โชว์บนหน้าเว็บ)
     * และคืนสถานะการเชื่อมกับ attendance / user time attendance เพื่อสร้างงวดใหม่ได้
     */
    public function deletePayrollWithLinkedRows(PayRoll $payroll): void
    {
        if (($payroll->payroll_kind ?? 'guard') === 'user') {
            UserTimeAttendance::where('generate_payroll', $payroll->id)->update(['generate_payroll' => 0]);
            PatrolWorkVisit::where('generate_payroll', $payroll->id)->update(['generate_payroll' => 0]);
        } else {
            Attendance::where('generate_payroll', $payroll->id)->update(['generate_payroll' => 0]);
        }

        app(StockRequisitionPayrollDeductionService::class)->releaseSchedulesForPayroll($payroll);

        // SoftDeletes: ตั้ง deleted_at ไม่ลบแถวจริง
        $payroll->delete();
    }
}
