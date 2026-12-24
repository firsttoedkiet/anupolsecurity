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
            'manage new site handoff',
            'manage role handover',
            'manage minimum wage rate',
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
            'manage op site survey',
            'manage patrol site survey',
            'review quotation as marketing manager',
            'review security employment contract as marketing manager',
            'approve quotation',
            'approve security employment contract',
        ];

        $rolePermissionsMap = [
            'owner' => $permissions,
            'super admin' => $permissions,
            'Marketing' => [
                'manage marketing dashboard',
                'manage marketing workspace',
                'manage new site handoff',
                'manage role handover',
                'manage minimum wage rate',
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
            ],
            'Operations' => [
                'manage new site handoff',
                'manage op site survey',
                'manage patrol site survey',
                'show site survey info',
                'show security employment contract',
            ],
            'Patrol' => [
                'manage patrol site survey',
                'show site survey info',
            ],
            'Marketing Manager' => [
                'manage marketing dashboard',
                'manage marketing workspace',
                'manage lead pipeline',
                'export marketing report',
                'view billing status',
                'manage quotation',
                'show quotation',
                'review quotation as marketing manager',
                'manage security employment contract',
                'show security employment contract',
                'review security employment contract as marketing manager',
                'show site survey info',
            ],
            'CEO' => [
                'manage marketing dashboard',
                'manage marketing workspace',
                'export marketing report',
                'approve quotation',
                'approve security employment contract',
                'show security employment contract',
            ],
        ];

        $permModels = [];
        foreach ($permissions as $permissionName) {
            $permModels[$permissionName] = Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach ($rolePermissionsMap as $roleName => $allowedPerms) {
            $roles = Role::query()
                ->where('guard_name', 'web')
                ->where('name', $roleName)
                ->get();

            foreach ($roles as $role) {
                foreach ($allowedPerms as $permName) {
                    $perm = $permModels[$permName] ?? null;
                    if ($perm && !$role->hasPermissionTo($perm)) {
                        $role->givePermissionTo($perm);
                    }
                }
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
