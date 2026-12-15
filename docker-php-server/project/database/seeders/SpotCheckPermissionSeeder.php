<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SpotCheckPermissionSeeder extends Seeder
{
    /**
     * สร้าง permission spot check และกำหนดให้บทบาท Owner (และ super admin ถ้ามี)
     */
    public function run()
    {
        $permissions = [
            ['name' => 'manage spot check', 'guard_name' => 'web'],
            ['name' => 'show spot check', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission['name'],
                'guard_name' => $permission['guard_name'],
            ]);
        }

        $permNames = array_column($permissions, 'name');

        $ownerRoles = Role::where('name', 'owner')->get();
        foreach ($ownerRoles as $role) {
            $role->givePermissionTo($permNames);
        }

        $superAdminRole = Role::where('name', 'super admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo($permNames);
        }

        $securityGuardRoles = Role::where('name', 'security guard')->get();
        foreach ($securityGuardRoles as $role) {
            $role->givePermissionTo('show spot check');
        }

        $this->command->info('Spot check permissions assigned to Owner (and super admin) successfully.');
    }
}
