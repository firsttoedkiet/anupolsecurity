<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests run against an "installed" app: without this marker the auth
        // screens redirect to the install wizard (see AuthenticatedSessionController).
        if (!file_exists(storage_path('installed'))) {
            file_put_contents(storage_path('installed'), 'testing');
        }

        // An installed system always has user id 1 (from the installer seeder);
        // several tests reference parent_id/created_by = 1 as an FK target.
        if (!\App\Models\User::whereKey(1)->exists()) {
            \App\Models\User::forceCreate([
                'id' => 1,
                'name' => 'System Owner',
                'email' => 'system-owner@example.test',
                'password' => bcrypt('secret-not-used'),
                'type' => 'owner',
                'parent_id' => 1,
                'lang' => 'english',
                'is_active' => 1,
                'email_verified_at' => now(),
            ]);
        }

        // Standard install-time roles + marketing module permissions
        // (an installed system always has these from the seeders).
        foreach (['owner', 'super admin', 'Marketing', 'Operations', 'Patrol', 'Marketing Manager', 'CEO'] as $roleName) {
            \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }
        $this->seed(\Database\Seeders\MarketingPermissionSeeder::class);

        if (!\App\Models\User::find(1)->hasRole('owner')) {
            \App\Models\User::find(1)->assignRole('owner');
        }
    }
}
