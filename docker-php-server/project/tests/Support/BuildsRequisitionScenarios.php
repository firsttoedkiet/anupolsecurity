<?php

namespace Tests\Support;

use App\Models\Client;
use App\Models\ContractEquipmentItem;
use App\Models\Scheduling;
use App\Models\SecurityEmploymentContract;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/** บริษัท คลัง หมวดหมู่ สัญญา และ รปภ. สำหรับชุดทดสอบใบเบิก (ข้อ #24–#28) */
trait BuildsRequisitionScenarios
{
    private User $owner;

    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->person('owner', [], 0);
        $this->owner->forceFill(['parent_id' => $this->owner->id])->save();
        $this->warehouse = Warehouse::create(['parent_id' => $this->owner->id, 'name' => 'คลัง W4', 'code' => uniqid('W'), 'is_active' => true]);
    }

    private function person(string $type, array $permissions = [], ?int $parentId = null, ?string $role = null): User
    {
        $user = User::create([
            'name' => $type . ' ' . uniqid(), 'email' => uniqid('w4') . '@example.test', 'password' => bcrypt('x'),
            'type' => $type, 'parent_id' => $parentId ?? $this->owner->id, 'lang' => 'thai', 'is_active' => 1,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        if ($role) {
            $user->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => 'web', 'parent_id' => $user->parent_id]));
        }

        return $user;
    }

    /** ลำดับอนุมัติจริง: เจ้าหน้าที่คลัง หัวหน้าคลัง ผู้บริหาร การเงิน */
    private function staff(string $tier): User
    {
        return $this->person(...match ($tier) {
            'staff' => ['Warehouse', ['manage stock requisition', 'disburse stock requisition', 'manage stock']],
            'head' => ['Warehouse Head', ['manage stock requisition', 'approve stock requisition']],
            'executive' => ['CEO', ['manage stock requisition', 'executive approve stock requisition']],
            'finance' => ['Finance', ['verify 3way match']],
        });
    }

    private function item(string $name, string $scope, array $data = []): StockItem
    {
        $category = StockCategory::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'หมวด ' . $scope], ['equipment_scope' => $scope, 'show_size' => $scope === 'personal']);

        return StockItem::create($data + [
            'equipment_code' => uniqid('EQ'), 'name' => $name, 'category_id' => $category->id, 'warehouse_id' => $this->warehouse->id,
            'quantity' => 50, 'unit_price' => 100, 'selling_price' => 250, 'guard_deduct_price' => 250, 'item_condition' => 'new', 'parent_id' => $this->owner->id,
        ]);
    }

    /** @param list<array{0: string, 1: StockItem, 2: int}> $equipment ประเภท สินค้า จำนวน */
    private function contract(array $equipment = [], array $data = []): SecurityEmploymentContract
    {
        $clientUser = $this->person('client');
        $client = Client::create(['parent_id' => $this->owner->id, 'user_id' => $clientUser->id, 'client_id' => random_int(1000, 999999)]);
        $contract = SecurityEmploymentContract::forceCreate($data + [
            'parent_id' => $this->owner->id, 'client_id' => $client->id, 'contract_no' => uniqid('CT'), 'contract_date' => now()->toDateString(),
            'contractor_company_name' => 'Anupol', 'contractor_address' => '-', 'contractor_rep_name' => '-',
            'employer_company_name' => 'หน่วยงาน ' . uniqid(), 'employer_address' => '-', 'employer_rep_name' => '-', 'site_location_detail' => '-',
            'contract_start_date' => now()->subMonth()->toDateString(), 'contract_end_date' => now()->addYear()->toDateString(),
            'renewal_period_months' => 12, 'vat_rate' => 7, 'status' => 'published', 'customer_sign_status' => 'signed', 'executive_approval_status' => 'approved',
        ]);
        foreach ($equipment as [$scope, $item, $quantity]) {
            ContractEquipmentItem::create([
                'parent_id' => $this->owner->id, 'security_employment_contract_id' => $contract->id, 'equipment_scope' => $scope,
                'stock_item_id' => $item->id, 'item_group_code' => $item->item_group_code, 'item_name' => $item->name, 'quantity' => $quantity, 'unit' => 'ชิ้น',
            ]);
        }

        return $contract;
    }

    private function schedule(User $guard, SecurityEmploymentContract $contract, ?string $from = null, ?string $to = null): void
    {
        Scheduling::forceCreate([
            'parent_id' => $this->owner->id, 'guard_id' => $guard->id, 'client' => Client::find($contract->client_id)->user_id,
            'start_date' => $from ?? now()->toDateString(), 'end_date' => $to ?? now()->toDateString(),
        ]);
    }

    /** @param list<array{0: StockItem, 1: int}> $lines */
    private function mobileSubmit(User $guard, array $lines, array $extra = [])
    {
        Sanctum::actingAs($guard);

        return $this->postJson('/api/stock-requisition/submit', $extra + ['purpose' => 'operational'] + $this->lines($lines));
    }

    /** @param list<array{0: StockItem, 1: int}> $lines */
    private function webForm(User $requester, array $lines, array $extra = []): array
    {
        return $extra + ['requester_id' => $requester->id, 'purpose' => 'operational', 'submit_action' => 'submit'] + $this->lines($lines);
    }

    private function lines(array $lines): array
    {
        return [
            'warehouse_id' => $this->warehouse->id, 'requisition_date' => now()->toDateString(),
            'items' => array_map(fn ($line) => ['stock_item_id' => $line[0]->id, 'quantity' => $line[1]], $lines),
        ];
    }

    private function latestFor(User $requester): StockRequisition
    {
        return StockRequisition::where('requester_id', $requester->id)->latest('id')->firstOrFail();
    }
}
