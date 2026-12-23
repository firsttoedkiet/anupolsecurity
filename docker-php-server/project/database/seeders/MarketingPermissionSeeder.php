<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MarketingPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'manage marketing dashboard',
            'manage marketing workspace',
            'manage contract addendum',
            'renew security contract',
            'revise marketing document',
            'void marketing document',
            'manage lead pipeline',
            'view billing status',
            'export marketing report',
            'manage document template',
            'show security employment contract',
            'show site survey info',
        ];

        $roleNames = ['owner', 'Marketing', 'super admin'];
        $roles = Role::query()
            ->where('guard_name', 'web')
            ->whereIn('name', $roleNames)
            ->get();

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);

            foreach ($roles as $role) {
                if (!$role->hasPermissionTo($permission)) {
                    $role->givePermissionTo($permission);
                }
            }
        }

        // Also grant Marketing Workspace & Dashboard to CEO role if present
        $ceoRole = Role::query()->where('guard_name', 'web')->where('name', 'CEO')->first();
        if ($ceoRole) {
            foreach (['manage marketing dashboard', 'manage marketing workspace'] as $ceoPermName) {
                $perm = Permission::query()->where('name', $ceoPermName)->where('guard_name', 'web')->first();
                if ($perm && !$ceoRole->hasPermissionTo($perm)) {
                    $ceoRole->givePermissionTo($perm);
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
