<?php

namespace Tests\Feature\Warehouse;

use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\StockRequisitionItem;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WarehouseMobileFlow01ApiTest extends TestCase
{
    private function createTestUser(string $type, int $parentId): User
    {
        return User::create([
            'name' => 'Mobile Test ' . $type . ' ' . uniqid(),
            'email' => 'mobile_' . uniqid() . '@example.test',
            'password' => Hash::make('password123'),
            'type' => $type,
            'parent_id' => $parentId,
            'is_active' => 1,
        ]);
    }

    private function createDisbursedRequisition(User $requester, int $parentId, string $status = 'disbursed'): StockRequisition
    {
        $warehouse = Warehouse::create([
            'code' => 'WH-MOB-' . uniqid(),
            'name' => 'Mobile Test WH',
            'parent_id' => $parentId,
        ]);

        $item = StockItem::create([
            'equipment_code' => 'EQ-MOB-' . uniqid(),
            'name' => 'Uniform Hat',
            'quantity' => 15,
            'unit_price' => 120,
            'selling_price' => 180,
            'warehouse_id' => $warehouse->id,
            'parent_id' => $parentId,
        ]);

        $req = StockRequisition::create([
            'requisition_no' => 'REQ-MOB-' . uniqid(),
            'requester_id' => $requester->id,
            'requester_name' => $requester->name,
            'purpose' => 'operational',
            'delivery_method' => 'courier',
            'warehouse_id' => $warehouse->id,
            'requisition_date' => now()->toDateString(),
            'status' => $status,
            'disbursed_at' => $status === 'disbursed' || $status === 'partially_disbursed' ? now() : null,
            'parent_id' => $parentId,
            'created_by' => $requester->id,
        ]);

        StockRequisitionItem::create([
            'stock_requisition_id' => $req->id,
            'stock_item_id' => $item->id,
            'quantity' => 2,
            'unit' => 'ใบ',
            'unit_price' => 180,
        ]);

        return $req;
    }

    public function test_mobile_flow01_routes_registered_and_detail_returns_wave4_fields(): void
    {
        $routes = collect(Route::getRoutes())->map(fn ($r) => $r->uri())->all();
        $this->assertContains('api/stock-requisition/{id}/confirm-receipt', $routes);
        $this->assertContains('api/stock-requisition/{id}/report-discrepancy', $routes);
        $this->assertContains('api/stock-requisition/manager/{id}/confirm-receipt', $routes);
        $this->assertContains('api/stock-requisition/manager/{id}/report-discrepancy', $routes);

        DB::beginTransaction();
        try {
            $guard = $this->createTestUser('security guard', 1);
            $req = $this->createDisbursedRequisition($guard, 1, 'disbursed');

            Sanctum::actingAs($guard);
            $response = $this->getJson("/api/stock-requisition/{$req->id}");

            $response->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.id', $req->id)
                ->assertJsonPath('data.status', 'disbursed')
                ->assertJsonPath('data.delivery_method', 'courier')
                ->assertJsonPath('data.is_receipt_confirmed', false)
                ->assertJsonPath('data.discrepancy_status', null)
                ->assertJsonPath('data.can_confirm_receipt', true)
                ->assertJsonPath('data.can_report_discrepancy', true);
        } finally {
            DB::rollBack();
        }
    }

    public function test_guard_can_confirm_receipt_and_blocks_non_owner_or_invalid_status(): void
    {
        DB::beginTransaction();
        try {
            $guard = $this->createTestUser('security guard', 1);
            $otherGuard = $this->createTestUser('security guard', 1);
            $req = $this->createDisbursedRequisition($guard, 1, 'disbursed');

            // Another guard cannot confirm someone else's requisition
            Sanctum::actingAs($otherGuard);
            $this->postJson("/api/stock-requisition/{$req->id}/confirm-receipt")
                ->assertStatus(403)
                ->assertJsonPath('success', false);

            // Requester confirms receipt -> status becomes completed
            Sanctum::actingAs($guard);
            $res = $this->postJson("/api/stock-requisition/{$req->id}/confirm-receipt");
            $res->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.status', 'completed')
                ->assertJsonPath('data.is_receipt_confirmed', true)
                ->assertJsonPath('data.can_confirm_receipt', false)
                ->assertJsonPath('data.can_report_discrepancy', false);

            $req->refresh();
            $this->assertSame('completed', $req->status);
            $this->assertSame($guard->id, (int) $req->received_by);
            $this->assertNotNull($req->received_at);

            // Confirming again fails with 422
            $this->postJson("/api/stock-requisition/{$req->id}/confirm-receipt")
                ->assertStatus(422)
                ->assertJsonPath('success', false);
        } finally {
            DB::rollBack();
        }
    }

    public function test_only_the_requester_can_report_discrepancy_and_blocks_confirm_while_open(): void
    {
        DB::beginTransaction();
        try {
            $guard = $this->createTestUser('security guard', 1);
            $manager = $this->createTestUser('manager', 1);
            \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'manage stock requisition', 'guard_name' => 'web']);
            $manager->givePermissionTo('manage stock requisition');
            $req = $this->createDisbursedRequisition($guard, 1, 'disbursed');

            // Validation rejects invalid discrepancy_type or empty notes
            Sanctum::actingAs($guard);
            $this->postJson("/api/stock-requisition/{$req->id}/report-discrepancy", [
                'discrepancy_type' => 'damaged_unknown',
                'discrepancy_notes' => '',
            ])->assertStatus(422)
                ->assertJsonPath('success', false);

            // Valid discrepancy report (shortage)
            $res = $this->postJson("/api/stock-requisition/{$req->id}/report-discrepancy", [
                'discrepancy_type' => 'shortage',
                'discrepancy_notes' => 'Received only 1 hat instead of 2',
                'received_qty' => [$req->items()->first()->id => 1],
            ]);
            $res->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.discrepancy_status', 'open')
                ->assertJsonPath('data.discrepancy_type', 'shortage')
                ->assertJsonPath('data.discrepancy_notes', 'Received only 1 hat instead of 2')
                ->assertJsonPath('data.can_confirm_receipt', false)
                ->assertJsonPath('data.can_report_discrepancy', false);

            $req->refresh();
            $this->assertSame('open', $req->discrepancy_status);
            $this->assertSame('shortage', $req->discrepancy_type);
            $this->assertSame($guard->id, (int) $req->discrepancy_reported_by);
            $this->assertNotNull($req->discrepancy_reported_at);

            // Confirm receipt is blocked while discrepancy is open
            $this->postJson("/api/stock-requisition/{$req->id}/confirm-receipt")
                ->assertStatus(422)
                ->assertJsonPath('success', false);

            // ผู้จัดการแจ้งแทนผู้เบิกไม่ได้ ผู้เบิกใช้ route เดียวกันได้
            $req2 = $this->createDisbursedRequisition($guard, 1, 'partially_disbursed');
            Sanctum::actingAs($manager);
            $this->postJson("/api/stock-requisition/manager/{$req2->id}/report-discrepancy", [
                'discrepancy_type' => 'wrong_item',
                'discrepancy_notes' => 'Wrong size delivered',
            ])->assertStatus(403);
            Sanctum::actingAs($guard);
            $res2 = $this->postJson("/api/stock-requisition/manager/{$req2->id}/report-discrepancy", [
                'discrepancy_type' => 'wrong_item',
                'discrepancy_notes' => 'Wrong size delivered',
                'received_qty' => [$req2->items()->first()->id => 0],
            ]);
            $res2->assertStatus(200)
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.discrepancy_status', 'open')
                ->assertJsonPath('data.discrepancy_type', 'wrong_item');

            // Draft/submitted requisition cannot report discrepancy
            $reqDraft = $this->createDisbursedRequisition($guard, 1, 'submitted');
            Sanctum::actingAs($guard);
            $this->postJson("/api/stock-requisition/{$reqDraft->id}/report-discrepancy", [
                'discrepancy_type' => 'shortage',
                'discrepancy_notes' => 'Not dispatched yet',
            ])->assertStatus(422)
                ->assertJsonPath('success', false);
        } finally {
            DB::rollBack();
        }
    }
}
