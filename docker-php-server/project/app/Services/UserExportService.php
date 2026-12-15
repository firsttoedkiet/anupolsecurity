<?php

namespace App\Services;

use App\Exports\UserListExport;
use App\Models\User;
use App\Repositories\UserListRepository;
use Illuminate\Support\Collection;

class UserExportService
{
    public function __construct(
        private UserListRepository $userListRepository
    ) {
    }

    public function createUserListExport(int $parentId, bool $isSuperAdmin): UserListExport
    {
        $users = $this->userListRepository->forExport($parentId, $isSuperAdmin);

        if ($isSuperAdmin) {
            return new UserListExport(
                $this->buildRowsSuperAdmin($users),
                $this->headingsSuperAdmin()
            );
        }

        return new UserListExport(
            $this->buildRowsTenant($users),
            $this->headingsTenant()
        );
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array<int, array<int, string>>
     */
    private function buildRowsTenant(Collection $users): array
    {
        $rows = [];

        foreach ($users as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $rows[] = [
                (string) $user->name,
                (string) $user->email,
                '',
                $this->phoneCell($user->phone_number),
                (string) $user->type,
                (string) ($user->bank_account_number ?? ''),
                (string) ($user->bank_account_holder ?? ''),
                $this->deductionLabel($user),
                $this->statusLabel($user),
            ];
        }

        return $rows;
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array<int, array<int, string>>
     */
    private function buildRowsSuperAdmin(Collection $users): array
    {
        $rows = [];

        foreach ($users as $user) {
            if (!$user instanceof User) {
                continue;
            }

            $packageTitle = optional($user->subscriptions)->title ?? '';
            $expire = '';
            if (!empty($user->subscription_expire_date)) {
                $expire = dateFormat($user->subscription_expire_date);
            } else {
                $expire = __('Unlimited');
            }

            $rows[] = [
                (string) $user->name,
                (string) $user->email,
                '',
                $this->phoneCell($user->phone_number),
                (string) $user->type,
                (string) ($user->bank_account_number ?? ''),
                (string) ($user->bank_account_holder ?? ''),
                $this->deductionLabel($user),
                $this->statusLabel($user),
                $packageTitle,
                $expire,
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function headingsTenant(): array
    {
        return [
            'ชื่อ',
            'อีเมล',
            'รหัสผ่าน (ไม่ส่งออกเพื่อความปลอดภัย)',
            'หมายเลขโทรศัพท์',
            'บทบาท',
            'เลขที่บัญชี',
            'ชื่อเจ้าของบัญชี',
            'การหักเงิน',
            'สถานะ',
        ];
    }

    /**
     * @return list<string>
     */
    private function headingsSuperAdmin(): array
    {
        return [
            'ชื่อ',
            'อีเมล',
            'รหัสผ่าน (ไม่ส่งออกเพื่อความปลอดภัย)',
            'หมายเลขโทรศัพท์',
            'บทบาท',
            'เลขที่บัญชี',
            'ชื่อเจ้าของบัญชี',
            'การหักเงิน',
            'สถานะ',
            'แพ็กเกจที่ใช้งาน',
            'วันหมดอายุแพ็กเกจ',
        ];
    }

    private function phoneCell(?string $phone): string
    {
        $p = trim((string) ($phone ?? ''));

        return $p === '' ? '-' : $p;
    }

    private function deductionLabel(User $user): string
    {
        $ss = (bool) $user->deduct_social_security;
        $tax = (bool) $user->deduct_withholding_tax;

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

    private function statusLabel(User $user): string
    {
        return $user->is_active ? 'ใช้งาน' : 'ระงับ';
    }
}
