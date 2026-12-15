<?php

namespace App\Services;

use App\Exports\GuardListExport;
use App\Models\Guard;
use App\Models\Scheduling;
use App\Models\User;
use App\Repositories\GuardRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class GuardExportService
{
    public function __construct(
        private GuardRepository $guardRepository
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function createGuardListExport(int $parentId, array $filters = []): GuardListExport
    {
        $restrictIds = $this->restrictUserIdsForExport($parentId);
        $guards = $this->guardRepository->listForIndex($parentId, $filters, $restrictIds);

        return new GuardListExport($this->buildRows($guards));
    }

    /**
     * @return array<int>|null
     */
    private function restrictUserIdsForExport(int $parentId): ?array
    {
        if (Auth::user()->type !== 'client') {
            return null;
        }

        $ids = Scheduling::query()
            ->where('parent_id', $parentId)
            ->where('client', Auth::id())
            ->whereDate('start_date', '<=', now())
            ->whereDate('end_date', '>=', now())
            ->pluck('guard_id')
            ->all();

        return $ids;
    }

    /**
     * @param  Collection<int, User>  $guards
     * @return array<int, array<int, string|int|float|null>>
     */
    private function buildRows(Collection $guards): array
    {
        $rows = [];

        foreach ($guards as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $g = $user->guards;
            $prefix = guardPrefix();
            $code = $g ? $prefix . $g->guard_id : '';

            $rows[] = [
                $g ? (string) ($g->name_prefix ?? '') : '',
                $g ? (string) ($g->first_name ?? '') : '',
                $g ? (string) ($g->middle_name ?? '') : '',
                $g ? (string) ($g->last_name ?? '') : '',
                (string) $user->email,
                $this->dashIfEmpty($user->phone_number),
                $this->genderLabel($g),
                $g ? dateFormat($g->dob) : '',
                $g ? $this->numOrEmpty($g->height) : '',
                $g ? $this->numOrEmpty($g->weight) : '',
                $g ? dateFormat($g->join_date) : '',
                $g ? $this->numOrEmpty($g->pay_per_hour) : '',
                $g ? $this->numOrEmpty($g->ot_pay_per_day ?? 0) : '',
                $g ? (string) ($g->address_no ?? '') : '',
                $g ? (string) ($g->address_moo ?? '') : '',
                $g ? (string) ($g->address_soi ?? '') : '',
                $g ? (string) ($g->address_road ?? '') : '',
                $g ? (string) ($g->subdistrict ?? '') : '',
                $g ? (string) ($g->district ?? '') : '',
                $g ? (string) ($g->province ?? '') : '',
                $g ? (string) ($g->zip_code ?? '') : '',
                $g ? (string) ($g->country ?? '') : '',
                $g ? (string) ($g->notes ?? '') : '',
                $g ? (string) ($g->bank_name ?? '') : '',
                $g ? (string) ($g->bank_account_number ?? '') : '',
                $g ? (string) ($g->bank_account_holder ?? '') : '',
                $g ? (string) ($g->tax_id ?? '') : '',
                $this->deductionLabel($g),
                $code,
                $g ? (string) (optional($g->types)->name ?? '') : '',
                $this->dashIfEmpty(optional(optional($user->latestSchedulingAsGuard)->clients)->name),
                $user->is_active ? __('Active') : __('Inactive'),
                $g && !empty($g->document) ? (string) $g->document : '',
                $g ? (string) ($g->language ?? $user->lang ?? '') : (string) ($user->lang ?? ''),
                $g ? (string) ($g->city ?? '') : '',
                $g ? (string) ($g->state ?? '') : '',
            ];
        }

        return $rows;
    }

    private function dashIfEmpty(?string $value): string
    {
        $v = trim((string) ($value ?? ''));

        return $v === '' ? '-' : $v;
    }

    private function numOrEmpty(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        return is_numeric($value) ? (string) $value : (string) $value;
    }

    private function genderLabel(?Guard $g): string
    {
        if ($g === null || $g->gender === null || $g->gender === '') {
            return '';
        }

        return match ($g->gender) {
            'Male' => 'ชาย',
            'Female' => 'หญิง',
            default => (string) $g->gender,
        };
    }

    private function deductionLabel(?Guard $g): string
    {
        if ($g === null) {
            return '';
        }

        $ss = (bool) $g->deduct_social_security;
        $tax = (bool) $g->deduct_withholding_tax;

        if ($ss && $tax) {
            return 'หักทั้งคู่';
        }
        if (!$ss && !$tax) {
            return 'ไม่หัก';
        }
        if ($ss && !$tax) {
            return 'หักประกันสังคม';
        }

        return 'หักภาษีหัก ณ ที่จ่าย';
    }
}
