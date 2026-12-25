<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class WarehousePermissionSeeder extends Seeder
{
    /**
     * สร้างสิทธิ์สำหรับระบบคลัง (WH-01 – WH-12) และมอบให้บทบาท super admin / owner
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view stock cost price',
            'approve purchase request',
            'approve purchase order',
            'approve emergency purchase order',
            'verify 3way match',
            'approve uniform buyback',
            'count stock',
            'verify stock count',
            'allow negative stock',
        ];

        foreach ($permissions as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        foreach (['super admin', 'owner'] as $roleName) {
            $roles = Role::where('name', $roleName)->get();
            foreach ($roles as $role) {
                $role->givePermissionTo($permissions);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Warehouse permissions seeded and assigned successfully.');
    }
}
