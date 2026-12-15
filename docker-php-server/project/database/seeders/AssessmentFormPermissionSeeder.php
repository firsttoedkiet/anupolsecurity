<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AssessmentFormPermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            ['name' => 'manage assessment form', 'guard_name' => 'web'],
            ['name' => 'create assessment form', 'guard_name' => 'web'],
            ['name' => 'edit assessment form', 'guard_name' => 'web'],
            ['name' => 'delete assessment form', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']]
            );
        }

        $permNames = array_column($permissions, 'name');

        $ownerRoles = Role::where('name', 'owner')->get();
        foreach ($ownerRoles as $ownerRole) {
            $ownerRole->givePermissionTo($permNames);
        }

        $managerRoles = Role::where('name', 'manager')->get();
        foreach ($managerRoles as $managerRole) {
            $managerRole->givePermissionTo($permNames);
        }

        $superAdminRole = Role::where('name', 'super admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo($permNames);
        }

        $this->command->info('Assessment Form permissions created and assigned successfully!');
    }
}
