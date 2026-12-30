<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * QA fixture: 7-role users (Marketing/OP/Patrol/CEO/Finance/Warehouse/HR)
 * in ONE tenant — used by MarketingMultiRoleE2ETest (batch 6.14).
 * Emails are test-only (@anupol.local) — ต้องไม่ใช้ใน production
 */
class MarketingWorkflowTestUsersSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // tenant root owner — staff users' parentId() resolves to this id
        $tenant = User::firstOrCreate(
            ['email' => 'test.owner.e2e@anupol.local'],
            [
                'name' => 'E2E Tenant Owner',
                'password' => Hash::make('Testqa123!'),
                'type' => 'owner',
                'parent_id' => 0,
                'lang' => 'thai',
                'is_active' => 1,
                'email_verified_at' => now(),
            ]
        );
        if ((int) $tenant->parent_id === 0) {
            $tenant->forceFill(['parent_id' => $tenant->id])->save();
        }
        $tenant->syncRoles([Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'web'])]);

        // email => [user type, roles to sync, extra direct permissions]
        $defs = [
            'test.mk@anupol.local' => ['staff', ['Marketing Manager', 'Marketing'], [
                'manage quotation', 'show quotation', 'create quotation', 'edit quotation',
                'manage security employment contract', 'show security employment contract',
                'manage site survey info', 'show site survey info', 'manage op site survey',
                'create site survey info', 'edit site survey info', 'delete site survey info',
            ]],
            'test.mk_manager@anupol.local' => ['Marketing Manager', ['Marketing Manager'], [
                'manage quotation', 'show quotation', 'edit quotation',
                'manage security employment contract', 'show security employment contract',
            ]],
            'test.op@anupol.local' => ['staff', ['Operations'], [
                'manage new site handoff', 'manage op site survey',
                'manage patrol site survey', 'show site survey info',
            ]],
            'test.patrol@anupol.local' => ['Patrol', ['Patrol'], [
                'manage patrol site survey', 'show site survey info',
            ]],
            'test.ceo@anupol.local' => ['ceo', ['CEO'], []],
            'test.finance@anupol.local' => ['staff', [], [
                'manage invoice-new', 'create invoice-new', 'show invoice-new', 'view billing status',
            ]],
            'test.wh@anupol.local' => ['staff', [], [
                'manage stock requisition', 'create stock requisition', 'edit stock requisition',
                'show stock requisition', 'manage stock',
            ]],
            'test.hr@anupol.local' => ['staff', [], [
                'manage personnel request', 'create personnel request',
                'show personnel request', 'edit personnel request',
            ]],
        ];

        foreach ($defs as $email => [$type, $roleNames, $extraPerms]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'E2E ' . ucfirst(explode('.', explode('@', $email)[0])[1]),
                    'password' => Hash::make('Testqa123!'),
                    'type' => $type,
                    'parent_id' => $tenant->id,
                    'lang' => 'thai',
                    'is_active' => 1,
                    'email_verified_at' => now(),
                ]
            );
            // force same tenant even for users created by other suites
            if ((int) $user->parent_id !== (int) $tenant->id) {
                $user->forceFill(['parent_id' => $tenant->id])->save();
            }

            $roles = [];
            foreach ($roleNames as $roleName) {
                $roles[] = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            }
            $user->syncRoles($roles);

            foreach ($extraPerms as $permName) {
                $user->givePermissionTo(
                    Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web'])
                );
            }
        }

        // marketing role/permission map for the roles created above
        (new MarketingPermissionSeeder())->run();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
