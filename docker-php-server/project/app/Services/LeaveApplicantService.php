<?php

namespace App\Services;

use App\Models\ContractUser;
use App\Models\Leave;
use App\Models\Scheduling;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * ผู้ขอลา: รปภ. + พนักงานออฟฟิศ (ไม่รวม client, tenant, maintainer, super admin)
 */
class LeaveApplicantService
{
    public const APPLICANT_TYPES_EXCLUDED = ['client', 'tenant', 'maintainer', 'super admin'];

    public function isSecurityGuardType(?string $type): bool
    {
        return in_array($type ?? '', ['security guard', 'security_guard'], true);
    }

    public function isEligibleApplicant(?User $user): bool
    {
        if ($user === null || (int) ($user->parent_id ?? 0) === 0) {
            return false;
        }

        return ! in_array($user->type ?? '', self::APPLICANT_TYPES_EXCLUDED, true);
    }

    public function eligibleApplicantsQuery(int $parentId): Builder
    {
        return User::query()
            ->where('parent_id', $parentId)
            ->whereNotIn('type', self::APPLICANT_TYPES_EXCLUDED)
            ->orderBy('name');
    }

    /**
     * เห็นเฉพาะใบลาของตัวเอง (รปภ./ออฟฟิศ) — owner/manager/leave approve เห็นทั้งหมด
     */
    public function restrictsToOwnLeavesOnly(User $user): bool
    {
        if ($user->can('leave approve')) {
            return false;
        }

        if (in_array($user->type ?? '', ['owner', 'manager'], true)) {
            return false;
        }

        return $this->isEligibleApplicant($user);
    }

    /**
     * เลือกผู้ขอลาใน dropdown ได้ (ไม่ใช่แค่ส่งแทนตัวเอง)
     */
    public function canSelectOtherApplicants(User $user): bool
    {
        return ! $this->restrictsToOwnLeavesOnly($user);
    }

    public function leaveRecordIsSecurityGuard(Leave $leave): bool
    {
        if ($leave->relationLoaded('guards') && $leave->guards) {
            return $this->isSecurityGuardType($leave->guards->type);
        }

        $type = User::query()->whereKey($leave->guard_id)->value('type');

        return $this->isSecurityGuardType($type);
    }

    public function findEligibleApplicantOrFail(int $parentId, int $userId): User
    {
        $user = User::query()
            ->where('parent_id', $parentId)
            ->whereKey($userId)
            ->first();

        if (! $user || ! $this->isEligibleApplicant($user)) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
        }

        return $user;
    }

    /**
     * @return array{position: string, employee_code: string, department: string, division: string, unit_name: string, site_name: string}
     */
    public function resolveApplicantProfile(int $parentId, int $userId): array
    {
        $user = User::with(['guards.types'])->find($userId);
        $contractUser = ContractUser::where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->first();
        $position = $user?->guards?->types?->name ?? $contractUser?->position_label ?? $user?->type ?? null;
        $worksite = $this->resolveApplicantWorksite($parentId, $userId);
        $employeeCode = $contractUser?->contract_number ?? (string) $userId;
        $department = $worksite['unit_name'] !== '-' ? $worksite['unit_name'] : '';

        return [
            'position' => $position ?? '',
            'employee_code' => $employeeCode ?? '',
            'department' => $department,
            'division' => '',
            'unit_name' => $worksite['unit_name'],
            'site_name' => $worksite['site_name'],
        ];
    }

    /**
     * หน่วยงาน + ไซต์ จาก scheduling ที่ทับช่วงวันที่ระบุ (ใบลา = ช่วงลา, ไม่ส่งใบลา = วันนี้)
     *
     * @return array{unit_name: string, site_name: string}
     */
    public function resolveApplicantWorksite(int $parentId, int $userId, ?Leave $leave = null): array
    {
        if ($leave !== null) {
            [$periodStart, $periodEnd] = $this->resolveLeavePeriodBounds($leave);
        } else {
            $today = now()->toDateString();
            $periodStart = $periodEnd = $today;
        }

        $collected = $this->collectWorksiteLabelsFromSchedulings($parentId, $userId, $periodStart, $periodEnd);

        return [
            'unit_name' => $collected['units'] !== '' ? $collected['units'] : '-',
            'site_name' => $collected['sites'] !== '' ? $collected['sites'] : '-',
        ];
    }

    /**
     * @return array{0: string, 1: string} วันเริ่ม–สิ้นสุด (Y-m-d)
     */
    public function resolveLeavePeriodBounds(Leave $leave): array
    {
        if (($leave->leave_unit ?? 'day') === 'hour' && $leave->hourly_leave_date) {
            $day = Carbon::parse($leave->hourly_leave_date)->toDateString();

            return [$day, $day];
        }

        $start = $leave->start_date
            ? Carbon::parse($leave->start_date)->toDateString()
            : now()->toDateString();
        $end = $leave->end_date
            ? Carbon::parse($leave->end_date)->toDateString()
            : $start;

        return [$start, $end];
    }

    /**
     * @return Collection<int, Scheduling>
     */
    private function schedulingsOverlappingPeriod(int $parentId, int $userId, string $periodStart, string $periodEnd): Collection
    {
        return Scheduling::query()
            ->where('guard_id', $userId)
            ->where('parent_id', $parentId)
            ->whereDate('start_date', '<=', $periodEnd)
            ->whereDate('end_date', '>=', $periodStart)
            ->with(['locationes', 'clients'])
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array{units: string, sites: string}
     */
    private function collectWorksiteLabelsFromSchedulings(
        int $parentId,
        int $userId,
        string $periodStart,
        string $periodEnd,
    ): array {
        $schedulings = $this->schedulingsOverlappingPeriod($parentId, $userId, $periodStart, $periodEnd);

        $units = [];
        $sites = [];

        foreach ($schedulings as $sched) {
            $pair = $this->labelsFromScheduling($sched);
            if ($pair['unit'] !== '') {
                $units[] = $pair['unit'];
            }
            if ($pair['site'] !== '') {
                $sites[] = $pair['site'];
            }
        }

        return [
            'units' => implode(', ', array_values(array_unique($units))),
            'sites' => implode(', ', array_values(array_unique($sites))),
        ];
    }

    /**
     * หน่วยงาน = users.name จาก scheduling.client | ไซต์ = client_locations
     *
     * @return array{unit: string, site: string}
     */
    private function labelsFromScheduling(Scheduling $sched): array
    {
        $unit = trim((string) ($sched->clients?->name ?? ''));

        $site = '';
        if ($sched->locationes) {
            $site = trim((string) ($sched->locationes->site_name ?? ''));
            if ($site === '') {
                $site = trim((string) ($sched->locationes->location ?? ''));
            }
        }

        return ['unit' => $unit, 'site' => $site];
    }
}
