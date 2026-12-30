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
            // Feedback #24 และ #28
            'create site stock requisition',
            'view hr stock requisition',
        ];

        // Feedback #1 (Q1): เฉพาะเจ้าของ หัวหน้าคลัง และจัดซื้อ เพิ่มสินค้าและหมวดหมู่ได้
        $stockMasterPermissions = [
            'manage stock', 'create stock',
            'manage stock category', 'create stock category', 'edit stock category', 'delete stock category',
        ];

        foreach (array_merge($permissions, $stockMasterPermissions) as $permissionName) {
            Permission::firstOrCreate([
                'name' => $permissionName,
                'guard_name' => 'web',
            ]);
        }

        // ข้อ 6: เฉพาะหัวหน้าคลังเท่านั้นที่อนุมัติรับซื้อคืน ไม่แจก approve uniform buyback ให้ super admin / owner
        $ownerPermissions = array_values(array_diff($permissions, ['approve uniform buyback', 'view hr stock requisition']));
        foreach (['super admin', 'owner'] as $roleName) {
            $roles = Role::where('name', $roleName)->get();
            foreach ($roles as $role) {
                $role->givePermissionTo($ownerPermissions);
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
            'manage stock category',
            'create stock category',
            'edit stock category',
            'delete stock category',
            'manage stock movement',
            'create stock movement',
            'manage stock requisition',
            'approve stock requisition',
            'disburse stock requisition',
            'manage purchase request',
            'approve purchase request',
            'manage purchase order',
            'approve purchase order',
            'approve uniform buyback',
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

        // สิทธิ์ขั้นต่ำของบทบาทอื่นใน Flow คลัง เติมให้เฉพาะบทบาทและสิทธิ์ที่มีอยู่แล้ว ไม่ถอนสิทธิ์เดิม
        $rolePermissions = [
            'Finance' => ['verify 3way match', 'manage goods receipt'],
            'Purchasing' => [
                'manage purchase request', 'create purchase request', 'edit purchase request',
                'manage purchase order', 'create purchase order', 'edit purchase order', 'manage goods receipt',
                'manage stock', 'create stock', 'manage stock category', 'create stock category',
            ],
            'Operations' => ['create site stock requisition', 'manage stock requisition', 'create stock requisition', 'manage unit asset register', 'edit unit asset register'],
            'CEO' => [
                'executive approve stock requisition', 'executive approve purchase order',
                'approve emergency purchase order', 'approve stock count',
            ],
        ];
        foreach ($rolePermissions as $roleName => $names) {
            $available = Permission::whereIn('name', $names)->pluck('name')->all();
            foreach (Role::where('name', $roleName)->get() as $role) {
                $role->givePermissionTo($available);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Warehouse permissions and Warehouse Head role seeded successfully.');
    }
}
