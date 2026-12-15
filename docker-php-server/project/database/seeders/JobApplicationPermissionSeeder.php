<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class JobApplicationPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Job Application Permissions
        $permissions = [
            [
                'name' => 'manage job application',
                'guard_name' => 'web',
            ],
            [
                'name' => 'create job application',
                'guard_name' => 'web',
            ],
            [
                'name' => 'edit job application',
                'guard_name' => 'web',
            ],
            [
                'name' => 'show job application',
                'guard_name' => 'web',
            ],
            [
                'name' => 'delete job application',
                'guard_name' => 'web',
            ],
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $permission['guard_name']]
            );
        }

        $jobApplicationPermissionNames = [
            'manage job application',
            'create job application',
            'edit job application',
            'show job application',
            'delete job application',
        ];

        $tenantJobApplicationApproverRoles = [
            'owner',
            'manager',
            'hr',
            'ceo',
            'hr(golf)',
            'hr (golf)',
            'hr(tip)',
            'hr (tip)',
            'it(hr)',
            'it (hr)',
        ];

        foreach ($tenantJobApplicationApproverRoles as $roleName) {
            foreach (Role::where('name', $roleName)->get() as $role) {
                $role->givePermissionTo($jobApplicationPermissionNames);
            }
        }

        // For new system installations, also add to super admin if exists
        $superAdminRole = Role::where('name', 'super admin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo([
                'manage job application',
                'create job application',
                'edit job application',
                'show job application',
                'delete job application',
            ]);
        }

        $this->command->info('Job Application permissions created and assigned successfully!');
    }
}
