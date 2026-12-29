<?php

namespace Tests\Feature\Warehouse;

use App\Models\AssetTransfer;
use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\UniformReturn;
use App\Models\UnitAssetRegister;
use App\Models\Warehouse;
use App\Services\StockCountService;
use App\Services\StockMovementService;
use App\Services\UniformReturnService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class WarehouseWave3Test extends TestCase
{
    use ExplainsVariance;

    public function test_wh05_uniform_return_50pct_refund_second_hand_item_and_settle(): void
    {
        DB::beginTransaction();
        try {
            $source = StockItem::create([
                'equipment_code' => 'EQ-UNI-' . uniqid(),
                'name' => 'Security Shirt',
                'quantity' => 20,
                'unit_price' => 300,
                'selling_price' => 500,
                'guard_deduct_price' => 400,
                'item_condition' => 'new',
                'parent_id' => 1,
            ]);

            $service = app(UniformReturnService::class);
            $return = $service->processReturn([
                'guard_user_id' => 1,
                'stock_item_id' => $source->id,
                'quantity' => 2,
                'months_worked' => 6,
                'returned_at' => now()->toDateString(),
                'notes' => 'Resigned guard uniform return',
            ], 1, 1);

            $this->assertSame(400.0, (float) $return->original_price);
            $this->assertSame(400.0, (float) $return->refund_amount); // 400 * 2 * 0.5
            $this->assertSame(200.0, (float) $return->resale_price);  // 400 * 0.5
            $this->assertSame('pending_accounting', $return->accounting_status);

            // Original new stock item unchanged
            $this->assertSame(20, (int) StockItem::findOrFail($source->id)->quantity);

            // Separate -2ND stock item created & received 2 units
            $secondHand = StockItem::findOrFail($return->second_hand_stock_item_id);
            $this->assertStringEndsWith('-2ND', $secondHand->equipment_code);
            $this->assertSame('second_hand', $secondHand->item_condition);
            $this->assertSame(2, (int) $secondHand->quantity);
            $this->assertSame(200.0, (float) $secondHand->selling_price);

            // Movement recorded with uniform_return reference
            $movement = StockMovement::where('stock_item_id', $secondHand->id)
                ->where('reference_type', 'uniform_return')
                ->where('reference_id', $return->id)
                ->first();
            $this->assertNotNull($movement);
            $this->assertSame(2, (int) $movement->quantity);

            // Accounting settle
            $settled = $service->settle($return);
            $this->assertSame('settled', $settled->accounting_status);
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh05_stock_count_enforces_three_role_separation_and_adjusts_only_on_verify(): void
    {
        DB::beginTransaction();
        try {
            $warehouse = Warehouse::create([
                'code' => 'WH-CNT-' . uniqid(),
                'name' => 'Count Test WH ' . uniqid(),
                'parent_id' => 1,
            ]);

            $item = StockItem::create([
                'equipment_code' => 'EQ-CNT-' . uniqid(),
                'name' => 'Counted Radio',
                'quantity' => 10,
                'unit_price' => 1000,
                'selling_price' => 1500,
                'warehouse_id' => $warehouse->id,
                'parent_id' => 1,
            ]);

            $service = app(StockCountService::class);
            // Keeper = 10, Counter = 20, Verifier = 30
            $count = $service->createCount($warehouse->id, now()->toDateString(), 10, 1, 10);
            $countItem = $count->items->firstWhere('stock_item_id', $item->id);
            $this->assertNotNull($countItem);
            $this->assertSame(10, (int) $countItem->system_qty);

            // Keeper (10) cannot count own warehouse
            try {
                $service->recordCount($count, [
                    $countItem->id => ['counted_qty' => 7],
                ], 10);
                $this->fail('Expected keeper to be blocked from counting own warehouse.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('draft', $count->fresh()->status);
            }

            // Counter (20) records blind count = 7 (diff = -3), stock_items.quantity MUST remain 10
            $counted = $service->recordCount($count, [
                $countItem->id => ['counted_qty' => 7, 'adjustment_reason' => 'Shortage found'],
            ], 20);
            $this->assertSame('counted', $counted->status);
            $this->assertSame(-3, (int) $counted->items->firstWhere('id', $countItem->id)->diff_qty);
            $this->assertSame(10, (int) StockItem::findOrFail($item->id)->quantity);

            // Counter (20) cannot verify own count
            try {
                $service->verify($counted, 20);
                $this->fail('Expected counter to be blocked from verifying own count.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(10, (int) StockItem::findOrFail($item->id)->quantity);
            }

            // Creator (10) cannot verify own count sheet
            try {
                $service->verify($counted, 10);
                $this->fail('Expected creator to be blocked from verifying own count sheet.');
            } catch (InvalidArgumentException $e) {
                $this->assertSame(10, (int) StockItem::findOrFail($item->id)->quantity);
            }

            // ผู้ทวนสอบ (30) ยืนยัน: มีผลต่างจึงรออนุมัติ และสต็อกยังไม่เปลี่ยน
            $pending = $service->verify($this->explain($counted, 20), 30);
            $this->assertSame('verified_pending_approval', $pending->status);
            $this->assertSame(10, (int) StockItem::findOrFail($item->id)->quantity);

            // ผู้อนุมัติ (40) อนุมัติ จึงปรับยอดเป็น 7
            $verified = $service->approveAdjustment($pending, 40);
            $this->assertSame('verified', $verified->status);
            $this->assertSame(30, (int) $verified->verified_by);
            $this->assertSame(7, (int) StockItem::findOrFail($item->id)->quantity);

            $movement = StockMovement::where('stock_item_id', $item->id)
                ->where('reference_type', 'stock_count')
                ->where('reference_id', $count->id)
                ->first();
            $this->assertNotNull($movement);
            $this->assertSame('adjustment', $movement->type);
            $this->assertSame(-3, (int) $movement->quantity);
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh07_site_asset_transfer_history_and_withdraw(): void
    {
        DB::beginTransaction();
        try {
            $register = UnitAssetRegister::create([
                'company_name' => 'Test Company',
                'unit_name' => 'Test Site A',
                'check_date' => now()->toDateString(),
                'parent_id' => 1,
                'created_by' => 1,
                'client_location_id' => 101,
            ]);

            AssetTransfer::create([
                'parent_id' => 1,
                'unit_asset_register_id' => $register->id,
                'transfer_type' => AssetTransfer::TYPE_MOVE,
                'from_client_location_id' => 101,
                'to_client_location_id' => 202,
                'transfer_date' => now()->toDateString(),
                'reason' => 'Move to Site B',
                'transferred_by' => 1,
            ]);
            $register->client_location_id = 202;
            $register->save();

            $this->assertSame(202, (int) $register->fresh()->client_location_id);

            AssetTransfer::create([
                'parent_id' => 1,
                'unit_asset_register_id' => $register->id,
                'transfer_type' => AssetTransfer::TYPE_WITHDRAW,
                'from_client_location_id' => 202,
                'to_client_location_id' => null,
                'transfer_date' => now()->toDateString(),
                'reason' => 'Contract ended',
                'transferred_by' => 1,
            ]);
            $register->client_location_id = null;
            $register->save();

            $this->assertNull($register->fresh()->client_location_id);
            $this->assertSame(2, $register->transfers()->count());
        } finally {
            DB::rollBack();
        }
    }

    public function test_wh09_qr_svg_lookup_and_scan_receive_issue(): void
    {
        $renderer = new ImageRenderer(
            new RendererStyle(140, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $svg = $writer->writeString('BC-TEST-QR-001');
        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);

        DB::beginTransaction();
        try {
            $item = StockItem::create([
                'equipment_code' => 'EQ-QR-' . uniqid(),
                'barcode' => 'BC-QR-' . uniqid(),
                'name' => 'Scannable Torch',
                'quantity' => 5,
                'unit_price' => 100,
                'selling_price' => 180,
                'parent_id' => 1,
            ]);

            $found = StockItem::where('parent_id', 1)
                ->where(function ($q) use ($item) {
                    $q->where('barcode', $item->barcode)
                        ->orWhere('equipment_code', $item->barcode);
                })
                ->first();
            $this->assertNotNull($found);
            $this->assertSame($item->id, $found->id);

            $movementService = app(StockMovementService::class);
            $movementService->receive($item->id, 3, 'QR Scan RECEIVE', 1, 1, null, 'SCAN ' . $item->barcode);
            $this->assertSame(8, (int) $item->fresh()->quantity);

            $movementService->issue($item->id, 2, 'QR Scan ISSUE', 1, 1, null, 'SCAN ' . $item->barcode);
            $this->assertSame(6, (int) $item->fresh()->quantity);
        } finally {
            DB::rollBack();
        }
    }

    public function test_wave3_routes_and_config_contracts(): void
    {
        $this->assertSame(0.5, (float) config('warehouse.uniform_refund_rate'));
        $this->assertSame(0.5, (float) config('warehouse.second_hand_price_rate'));
        $this->assertSame(90, (int) config('warehouse.default_aging_idle_days'));

        $this->assertTrue(Route::has('uniform-return.index'));
        $this->assertTrue(Route::has('uniform-return.settle'));
        $this->assertTrue(Route::has('stock-count.index'));
        $this->assertTrue(Route::has('stock-count.count-form'));
        $this->assertTrue(Route::has('stock-count.verify'));
        $this->assertTrue(Route::has('stock-count.reject'));
        $this->assertTrue(Route::has('unit-asset-register.site-report'));
        $this->assertTrue(Route::has('unit-asset-register.transfer-form'));
        $this->assertTrue(Route::has('unit-asset-register.transfer'));
        $this->assertTrue(Route::has('stock.barcodes.print'));
        $this->assertTrue(Route::has('stock.scan'));
        $this->assertTrue(Route::has('stock.scan.lookup'));
        $this->assertTrue(Route::has('stock.scan.action'));
    }
}
