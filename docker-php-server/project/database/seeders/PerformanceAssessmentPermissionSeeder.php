<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PerformanceAssessmentPermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            ['name' => 'manage performance assessment', 'guard_name' => 'web'],
            ['name' => 'create performance assessment', 'guard_name' => 'web'],
            ['name' => 'edit performance assessment', 'guard_name' => 'web'],
            ['name' => 'delete performance assessment', 'guard_name' => 'web'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']]
            );
        }

        $permNames = array_column($permissions, 'name');

        foreach (['owner', 'manager'] as $roleName) {
            $roles = Role::where('name', $roleName)->get();
            foreach ($roles as $role) {
                $role->givePermissionTo($permNames);
            }
        }

        $this->command->info('Performance Assessment permissions created and assigned successfully!');
    }
}
