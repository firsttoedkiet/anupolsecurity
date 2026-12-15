<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class OwnerSharedTenantLinkService
{
    /**
     * Owner สำรอง (mirror) ใช้ parentId() = Owner หลัก → เห็นข้อมูล tenant ชุดเดียวกันโดยไม่ต้องโคลนตาราง
     */
    public function linkMirrorToPrimaryOwner(User $mirrorOwner, User $primaryOwner): void
    {
        $this->assertPair($mirrorOwner, $primaryOwner);

        if ($primaryOwner->tenant_root_user_id !== null) {
            throw ValidationException::withMessages([
                'primary' => [__('The primary owner must not itself be linked to another tenant root.')],
            ]);
        }

        $mirrorOwner->tenant_root_user_id = $primaryOwner->id;
        $mirrorOwner->save();

        $primaryOwner->loadMissing('roles');
        if ($primaryOwner->roles->isNotEmpty()) {
            $mirrorOwner->syncRoles($primaryOwner->roles);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * ซิงก์ Spatie roles จาก Owner หลัก → mirror (กรณีลิงก์ tenant ไปแล้วแต่เมนู/สิทธิ์ไม่ครบ)
     */
    public function syncMirrorRolesFromTenantRoot(User $mirrorOwner): void
    {
        if ($mirrorOwner->type !== 'owner') {
            throw ValidationException::withMessages([
                'mirror' => [__('User must be an owner.')],
            ]);
        }
        if ($mirrorOwner->tenant_root_user_id === null) {
            throw ValidationException::withMessages([
                'mirror' => [__('This owner is not linked to a shared tenant (tenant_root_user_id is empty).')],
            ]);
        }

        $primaryOwner = User::query()->find($mirrorOwner->tenant_root_user_id);
        if ($primaryOwner === null || $primaryOwner->type !== 'owner') {
            throw ValidationException::withMessages([
                'mirror' => [__('Tenant root user not found or is not an owner.')],
            ]);
        }

        $primaryOwner->loadMissing('roles');
        if ($primaryOwner->roles->isNotEmpty()) {
            $mirrorOwner->syncRoles($primaryOwner->roles);
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function unlinkMirrorOwner(User $mirrorOwner): void
    {
        if ($mirrorOwner->type !== 'owner') {
            throw ValidationException::withMessages([
                'mirror' => [__('User must be an owner.')],
            ]);
        }

        $mirrorOwner->tenant_root_user_id = null;
        $mirrorOwner->save();
    }

    private function assertPair(User $mirrorOwner, User $primaryOwner): void
    {
        if ($primaryOwner->type !== 'owner' || $mirrorOwner->type !== 'owner') {
            throw ValidationException::withMessages([
                'type' => [__('Both accounts must be owners.')],
            ]);
        }

        if ((int) $primaryOwner->id === (int) $mirrorOwner->id) {
            throw ValidationException::withMessages([
                'mirror' => [__('Primary and mirror must be different users.')],
            ]);
        }

        if ((int) $primaryOwner->parent_id !== (int) $mirrorOwner->parent_id) {
            throw ValidationException::withMessages([
                'mirror' => [__('Both owners must belong to the same super-admin (same parent_id).')],
            ]);
        }
    }
}
