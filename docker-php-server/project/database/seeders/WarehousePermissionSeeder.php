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
            'approve stock requisition',
            'executive approve stock requisition',
            'approve purchase request',
            'approve purchase order',
            'executive approve purchase order',
            'approve emergency purchase order',
            'verify 3way match',
            'approve uniform buyback',
            'count stock',
            'verify stock count',
            'approve stock count',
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

        // Assign Step 3 final approval permission ('approve stock count') to Executive / Manager / Company roles
        $stockCountApproverRoles = Role::whereIn('name', [
            'Executive', 'executive',
            'Manager', 'manager',
            'Company', 'company',
            'CEO', 'ceo',
        ])->get();
        foreach ($stockCountApproverRoles as $approverRole) {
            $approverRole->givePermissionTo('approve stock count');
        }

        // Ensure Draw.io Swimlane role "Warehouse Head" (หัวหน้าคลังสินค้า — Tier-1 Approver) exists
        $ownerRole = Role::where('name', 'owner')->first();
        $companyParentId = $ownerRole ? (int) $ownerRole->id : 2;
        $whHeadRole = Role::firstOrCreate(
            ['name' => 'Warehouse Head', 'guard_name' => 'web'],
            ['parent_id' => $companyParentId]
        );
        $whHeadPerms = [
            'manage warehouse',
            'manage stock',
            'create stock',
            'edit stock',
            'manage stock movement',
            'create stock movement',
            'manage stock requisition',
            'approve stock requisition',
            'disburse stock requisition',
            'manage purchase request',
            'approve purchase request',
            'manage purchase order',
            'approve purchase order',
            'manage goods receipt',
            'manage unit asset register',
            'count stock',
            'verify stock count',
            'view stock cost price',
            'allow negative stock',
        ];
        $existingPerms = Permission::whereIn('name', $whHeadPerms)->pluck('name')->all();
        if (!empty($existingPerms)) {
            $whHeadRole->givePermissionTo($existingPerms);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Warehouse permissions and Warehouse Head role seeded successfully.');
    }
}
