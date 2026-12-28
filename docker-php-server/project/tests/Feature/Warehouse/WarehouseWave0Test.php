<?php

namespace Tests\Feature\Warehouse;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\StockRequisition;
use App\Services\StockMovementService;
use App\Services\WarehouseApprovalGuardService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Tests\TestCase;
use Throwable;

class WarehouseWave0Test extends TestCase
{
    private function canUseWarehouseDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return Schema::hasTable('stock_items') && Schema::hasTable('stock_movements');
        } catch (Throwable $e) {
            $this->markTestSkipped('Database unavailable for WH-12 integration test: ' . $e->getMessage());
        }
    }

    private function makeIsolatedStockItem(int $initialQty = 10): StockItem
    {
        $item = new StockItem();
        $item->equipment_code = 'TEST-W0-' . uniqid();
        $item->name = 'Wave0 Test Item';
        $item->quantity = $initialQty;
        $item->unit_price = 100;
        $item->parent_id = 1;
        $item->save();

        return $item;
    }

    public function test_wh12_100_round_sequential_receive_and_issue_integrity(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);
        $initialQty = 50;
        $sumReceive = 0;
        $sumIssue = 0;

        DB::beginTransaction();
        try {
            $item = $this->makeIsolatedStockItem($initialQty);

            for ($i = 1; $i <= 100; $i++) {
                if ($i % 2 === 1) {
                    $qty = ($i % 5) + 1;
                    $service->receive($item->id, $qty, "Test receive #{$i}", $item->parent_id);
                    $sumReceive += $qty;
                } else {
                    $qty = ($i % 3) + 1;
                    $service->issue($item->id, $qty, "Test issue #{$i}", $item->parent_id);
                    $sumIssue += $qty;
                }
            }

            $fresh = StockItem::findOrFail($item->id);
            $expected = $initialQty + $sumReceive - $sumIssue;

            $this->assertSame($expected, (int) $fresh->quantity);
            $this->assertSame(50, StockMovement::where('stock_item_id', $item->id)->where('type', 'receive')->count());
            $this->assertSame(50, StockMovement::where('stock_item_id', $item->id)->where('type', 'issue')->count());
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh12_negative_stock_blocked_by_default(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);

        DB::beginTransaction();
        try {
            $item = $this->makeIsolatedStockItem(5);

            try {
                $service->issue($item->id, 10, 'Should fail', $item->parent_id);
                $this->fail('Expected InvalidArgumentException when issuing beyond available stock.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(5, (int) StockItem::findOrFail($item->id)->quantity);
                $this->assertSame(0, StockMovement::where('stock_item_id', $item->id)->count());
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh12_negative_stock_requires_approval_and_non_empty_reason(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);

        DB::beginTransaction();
        try {
            $item = $this->makeIsolatedStockItem(2);

            try {
                $service->issue($item->id, 5, 'Missing approver', $item->parent_id, null, null, null, null, true, null, 'Urgent');
                $this->fail('Expected InvalidArgumentException when approvedBy is null.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(2, (int) StockItem::findOrFail($item->id)->quantity);
            }

            try {
                $service->issue($item->id, 5, 'Blank reason', $item->parent_id, null, null, null, null, true, 99, '   ');
                $this->fail('Expected InvalidArgumentException when reason is blank.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(2, (int) StockItem::findOrFail($item->id)->quantity);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh12_negative_stock_allowed_with_approval_and_reason(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);

        DB::beginTransaction();
        try {
            $item = $this->makeIsolatedStockItem(2);

            $movement = $service->issue(
                $item->id,
                5,
                'Emergency issue',
                $item->parent_id,
                1,
                null,
                'EM-001',
                null,
                true,
                99,
                'Emergency operational requirement'
            );

            $this->assertSame(-3, (int) StockItem::findOrFail($item->id)->quantity);
            $this->assertSame('issue', $movement->type);
            $this->assertSame(5, (int) $movement->quantity);

            if (Schema::hasColumn('stock_movements', 'allow_negative_approved_by')) {
                $this->assertSame(99, (int) $movement->allow_negative_approved_by);
            }
            if (Schema::hasColumn('stock_movements', 'allow_negative_reason')) {
                $this->assertSame('Emergency operational requirement', $movement->allow_negative_reason);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh12_adjust_records_signed_delta_movement(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);

        DB::beginTransaction();
        try {
            $item = $this->makeIsolatedStockItem(10);

            $downMovement = $service->adjust($item->id, 7, 'Count shortage', $item->parent_id, 1, 'CNT-001', 'stock_count', 123);
            $this->assertSame(7, (int) StockItem::findOrFail($item->id)->quantity);
            $this->assertSame('adjustment', $downMovement->type);
            $this->assertSame(-3, (int) $downMovement->quantity);

            $upMovement = $service->adjust($item->id, 12, 'Count overage', $item->parent_id, 1, 'CNT-002', 'stock_count', 124);
            $this->assertSame(12, (int) StockItem::findOrFail($item->id)->quantity);
            $this->assertSame('adjustment', $upMovement->type);
            $this->assertSame(5, (int) $upMovement->quantity);

            try {
                $service->adjust($item->id, -1, 'Invalid negative count', $item->parent_id);
                $this->fail('Expected InvalidArgumentException for negative adjustment quantity.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(12, (int) StockItem::findOrFail($item->id)->quantity);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh12_outer_transaction_prevents_partial_deduction(): void
    {
        if (!$this->canUseWarehouseDatabase()) {
            return;
        }

        $service = app(StockMovementService::class);

        DB::beginTransaction();
        try {
            $itemA = $this->makeIsolatedStockItem(10);
            $itemB = $this->makeIsolatedStockItem(1);

            try {
                DB::transaction(function () use ($service, $itemA, $itemB) {
                    $service->issue($itemA->id, 4, 'First item ok', $itemA->parent_id);
                    $service->issue($itemB->id, 5, 'Second item fails', $itemB->parent_id);
                }, 3);
                $this->fail('Expected outer transaction to roll back.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(10, (int) StockItem::findOrFail($itemA->id)->quantity);
                $this->assertSame(1, (int) StockItem::findOrFail($itemB->id)->quantity);
            }
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh08_blocks_maker_from_approving_own_document(): void
    {
        $guard = new WarehouseApprovalGuardService();

        $pr = new PurchaseRequest();
        $pr->setAttribute('created_by', 10);

        $this->expectException(InvalidArgumentException::class);
        $guard->assertCanSign($pr, 'approver', 10);
    }

    public function test_wh08_blocks_maker_on_reviewer_order_approver_and_disburse_slots(): void
    {
        $guard = new WarehouseApprovalGuardService();

        $cases = [
            [tap(new PurchaseRequest(), fn ($m) => $m->setAttribute('created_by', 7)), 'reviewer', 7],
            [tap(new PurchaseOrder(), fn ($m) => $m->setAttribute('created_by', 8)), 'order_approver', 8],
            [tap(new StockRequisition(), fn ($m) => $m->setAttribute('created_by', 9)), 'approver_disburse', 9],
        ];

        foreach ($cases as [$doc, $slot, $userId]) {
            try {
                $guard->assertCanSign($doc, $slot, $userId);
                $this->fail("Expected maker to be blocked on slot {$slot}.");
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function test_wh08_blocks_same_user_signing_two_different_slots(): void
    {
        $guard = new WarehouseApprovalGuardService();

        $pr = new PurchaseRequest();
        $pr->setAttribute('created_by', 1);
        $pr->setAttribute('preparer_signed_by', 2);

        try {
            $guard->assertCanSign($pr, 'reviewer', 2);
            $this->fail('Expected duplicate signer across PR slots to be blocked.');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $sr = new StockRequisition();
        $sr->setAttribute('created_by', 1);
        $sr->setAttribute('requester_signed_by', 3);

        try {
            $guard->assertCanSign($sr, 'approver_disburse', 3);
            $this->fail('Expected duplicate signer across SR slots to be blocked.');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    public function test_wh08_allows_distinct_signers_across_slots(): void
    {
        $guard = new WarehouseApprovalGuardService();

        $pr = new PurchaseRequest();
        $pr->setAttribute('created_by', 1);
        $pr->setAttribute('preparer_signed_by', 2);
        $pr->setAttribute('reviewer_signed_by', 3);

        $guard->assertCanSign($pr, 'approver', 4);

        $po = new PurchaseOrder();
        $po->setAttribute('created_by', 1);
        $guard->assertCanSign($po, 'order_approver', 2);

        $sr = new StockRequisition();
        $sr->setAttribute('created_by', 1);
        $sr->setAttribute('requester_signed_by', 2);
        $sr->setAttribute('recorder_signed_by', 3);
        $guard->assertCanSign($sr, 'approver_disburse', 4);

        $this->assertTrue(true);
    }

    public function test_wh08_rejects_unknown_slot_and_unsupported_model(): void
    {
        $guard = new WarehouseApprovalGuardService();

        try {
            $guard->assertCanSign(new PurchaseRequest(), 'nonexistent_slot', 5);
            $this->fail('Expected unknown slot to throw.');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        $unsupported = new class extends Model {
        };

        try {
            $guard->assertCanSign($unsupported, 'approver', 5);
            $this->fail('Expected unsupported model to throw.');
        } catch (InvalidArgumentException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }

    public function test_wave0_static_safety_contracts(): void
    {
        $stockService = file_get_contents(app_path('Services/StockMovementService.php'));
        $this->assertStringContainsString('}, 3);', $stockService);
        $this->assertStringContainsString('lockForUpdate()', $stockService);
        $this->assertStringContainsString('sort($ids);', $stockService);
        $this->assertStringContainsString('public function adjust(', $stockService);
        $this->assertStringContainsString('bool $allowNegative = false', $stockService);

        $reqController = file_get_contents(app_path('Http/Controllers/StockRequisitionController.php'));
        $this->assertStringContainsString('requisitionE2eService->disburse(', $reqController);

        $reqService = file_get_contents(app_path('Services/StockRequisitionE2eService.php'));
        $this->assertStringContainsString("sortBy('stock_item_id')", $reqService);
        $this->assertStringContainsString('DB::transaction(', $reqService);
        $this->assertStringContainsString('lockForUpdate()', $reqService);

        $grController = file_get_contents(app_path('Services/GoodsReceiptService.php'));
        $this->assertStringContainsString("sortBy('stock_item_id')", $grController);
        $this->assertStringContainsString('DB::transaction(function () use ($gr, $userId)', $grController);
        $this->assertStringContainsString('lockForUpdate()', $grController);

        $migration = file_get_contents(database_path('migrations/2026_12_20_180000_add_warehouse_wave0_columns.php'));
        $this->assertStringContainsString('Schema::hasColumn(', $migration);

        $seeder = file_get_contents(database_path('seeders/WarehousePermissionSeeder.php'));
        $this->assertStringContainsString('Permission::firstOrCreate(', $seeder);
        $this->assertStringContainsString('forgetCachedPermissions()', $seeder);

        $partial = file_get_contents(resource_path('views/partials/employee-select.blade.php'));
        $this->assertStringContainsString('asort($sortedUsers', $partial);
        $this->assertStringContainsString('basic-select', $partial);
    }
}
