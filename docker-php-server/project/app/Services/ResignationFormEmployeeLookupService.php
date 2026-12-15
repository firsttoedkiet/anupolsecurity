<?php

namespace App\Services;

use App\Models\ContractUser;
use App\Models\ResignationForm;
use App\Models\Scheduling;
use App\Models\User;

class ResignationFormEmployeeLookupService
{
    /**
     * ดึงข้อมูลสำหรับกรอกใบลาออกอัตโนมัติเมื่อเลือกพนักงาน (ต้องอยู่ภายใต้ parent เดียวกัน)
     *
     * @return array{
     *     title_prefix: string,
     *     full_name: string,
     *     employee_code: string,
     *     position: string,
     *     phone: string,
     *     department: string
     * }|null
     */
    public function detailsForUser(int $userId, int $parentId): ?array
    {
        $user = User::with(['guards.types'])->where('parent_id', $parentId)->find($userId);
        if ($user === null) {
            return null;
        }

        $guard = $user->guards;
        $contractUser = ContractUser::query()
            ->where('user_id', $userId)
            ->where('parent_id', $parentId)
            ->orderByDesc('id')
            ->first();

        $typeLabels = [
            'security guard' => __('security guard'),
            'security_guard' => __('security guard'),
            'security chief' => __('security chief'),
            'security_chief' => __('security chief'),
            'manager' => 'ผู้จัดการ',
            'owner' => 'เจ้าของ',
        ];

        $normalizedType = strtolower(str_replace('_', ' ', trim((string) ($user->type ?? ''))));
        $isSecurityGuard = $normalizedType === 'security guard';

        // รปภ.: อย่าใช้ contract_users เป็น fallback — แถวสัญญาอาจเป็นบทบาทผู้ใช้/พนักงานอื่น ทำให้ตำแหน่งผิด
        if ($isSecurityGuard) {
            $position = trim((string) ($guard?->types?->name ?? ''));
            if ($position === '') {
                $position = (string) ($typeLabels['security guard'] ?? '');
            }
        } else {
            $position = $guard?->types?->name
                ?? ($contractUser ? $contractUser->position_label : null)
                ?? ($typeLabels[$user->type] ?? $user->type ?? '');
        }

        $position = $this->translatePositionLabel(trim((string) ($position ?? '')));

        if ($isSecurityGuard) {
            $sched = Scheduling::where('guard_id', $user->id)
                ->where('end_date', '>=', now())
                ->latest()
                ->first();
            $affiliation = $sched?->clients?->name ?? '';
        } else {
            $affiliation = $contractUser?->unit_name ?? '';
        }

        $fullName = '';
        if ($guard !== null) {
            $fullName = trim(buildGuardFullName(
                $guard->name_prefix,
                $guard->first_name,
                $guard->middle_name,
                $guard->last_name
            ));
        }
        if ($fullName === '') {
            $fullName = trim((string) ($user->name ?? ''));
        }

        $employeeCode = '';
        if ($guard !== null && $guard->guard_id !== null && $guard->guard_id !== '') {
            $employeeCode = formatGuardNumber($guard->guard_id);
        }

        $contractTitlePrefix = $isSecurityGuard ? null : $contractUser?->title_prefix;

        return [
            'title_prefix' => $this->mapToFormPrefix(
                $guard?->name_prefix,
                $contractTitlePrefix,
                $guard?->gender
            ),
            'full_name' => $fullName,
            'employee_code' => $employeeCode,
            'position' => $position,
            'phone' => trim((string) ($user->phone_number ?? '')),
            'department' => $affiliation !== '' ? $affiliation : '',
        ];
    }

    /**
     * แปลชื่อตำแหน่งจากประเภทระบบ (เช่น security guard / security chief) ตาม locale
     */
    private function translatePositionLabel(string $position): string
    {
        if ($position === '') {
            return '';
        }
        $normalized = strtolower(str_replace('_', ' ', trim($position)));

        return match ($normalized) {
            'security guard' => __('security guard'),
            'security chief' => __('security chief'),
            default => $position,
        };
    }

    private function mapToFormPrefix(?string $guardPrefix, ?string $contractPrefix, ?string $gender): string
    {
        $p = trim((string) ($guardPrefix ?: $contractPrefix ?: ''));
        $map = [
            'นาย' => ResignationForm::PREFIX_MR,
            'Mr.' => ResignationForm::PREFIX_MR,
            'Mr' => ResignationForm::PREFIX_MR,
            'นาง' => ResignationForm::PREFIX_MRS,
            'Mrs.' => ResignationForm::PREFIX_MRS,
            'Mrs' => ResignationForm::PREFIX_MRS,
            'นางสาว' => ResignationForm::PREFIX_MISS,
            'Miss' => ResignationForm::PREFIX_MISS,
            'ด.ช.' => ResignationForm::PREFIX_MR,
            'ด.ญ.' => ResignationForm::PREFIX_MISS,
        ];
        if ($p !== '' && isset($map[$p])) {
            return $map[$p];
        }

        $lower = mb_strtolower($p);
        if ($lower !== '' && str_contains($lower, 'mrs')) {
            return ResignationForm::PREFIX_MRS;
        }
        if ($lower !== '' && str_contains($lower, 'miss')) {
            return ResignationForm::PREFIX_MISS;
        }
        if ($lower !== '' && str_contains($lower, 'mr')) {
            return ResignationForm::PREFIX_MR;
        }

        if ($gender === 'Female') {
            return ResignationForm::PREFIX_MISS;
        }
        if ($gender === 'Male') {
            return ResignationForm::PREFIX_MR;
        }

        return ResignationForm::PREFIX_MR;
    }
}
