<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CheckInPermissionSeeder extends Seeder
{
    /**
     * สร้าง permission check-in location และกำหนดให้บทบาท
     */
    public function run()
    {
        $permissions = [
            ['name' => 'manage check-in location', 'guard_name' => 'web'],
            ['name' => 'check-in at location', 'guard_name' => 'web'],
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

        $managerRoles = Role::where('name', 'manager')->get();
        foreach ($managerRoles as $role) {
            $role->givePermissionTo($permNames);
        }

        $securityGuardRoles = Role::where('name', 'security guard')->get();
        foreach ($securityGuardRoles as $role) {
            $role->givePermissionTo('check-in at location');
        }

        $superAdminRole = Role::where('name', 'super admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo($permNames);
        }

        $this->command->info('Check-in permissions assigned successfully.');
    }
}
