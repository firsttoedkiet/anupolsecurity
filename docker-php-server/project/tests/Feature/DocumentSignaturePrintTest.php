<?php

namespace Tests\Feature;

use App\Models\Leave;
use App\Models\PurchaseOrder;
use App\Models\StockRequisition;
use App\Models\User;
use App\Services\LeaveSignatureImageService;
use App\Services\Warehouse\WarehouseSignatureStorage;
use App\Support\SignaturePng;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * ลายเซ็นที่เก็บตอนอนุมัติต้องออกในหน้าพิมพ์ และภาพเปล่าต้องไม่ถูกบันทึกเป็นลายเซ็น
 */
class DocumentSignaturePrintTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->user('Owner', 'owner', 0);
    }

    private function user(string $name, string $type, int $parentId, array $permissions = []): User
    {
        $user = User::forceCreate([
            'name' => $name, 'email' => uniqid('sig-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function png(bool $drawn): string
    {
        $image = imagecreatetruecolor(300, 120);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        if ($drawn) {
            imageline($image, 20, 60, 200, 80, imagecolorallocate($image, 17, 17, 17));
        }
        ob_start();
        imagepng($image);

        return ob_get_clean();
    }

    private function dataUrl(bool $drawn): string
    {
        return 'data:image/png;base64,' . base64_encode($this->png($drawn));
    }

    public function test_blank_canvas_is_detected_and_a_drawn_line_is_not(): void
    {
        $this->assertTrue(SignaturePng::isBlank($this->png(false)));
        $this->assertFalse(SignaturePng::isBlank($this->png(true)));
        $this->assertFalse(SignaturePng::isBlank('not an image'));
    }

    public function test_blank_signature_is_rejected_without_touching_the_stored_one(): void
    {
        Storage::disk('public')->put('upload/leave/old.png', $this->png(true));
        $leave = new Leave(['sign_applicant' => 'upload/leave/old.png']);
        try {
            app(LeaveSignatureImageService::class)->syncInlineSignatures($leave, new Request(['signature_applicant' => $this->dataUrl(false)]));
            $this->fail('ภาพเปล่าต้องไม่ผ่าน');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('signature', $e->errors());
        }
        Storage::disk('public')->assertExists('upload/leave/old.png');

        $this->assertNotEmpty(app(WarehouseSignatureStorage::class)->store($this->dataUrl(true), 'warehouse/signatures'));
        $this->expectException(InvalidArgumentException::class);
        app(WarehouseSignatureStorage::class)->store($this->dataUrl(false), 'warehouse/signatures');
    }

    public function test_requisition_print_shows_head_and_executive_signatures(): void
    {
        $head = $this->user('Head Signer', 'warehouse', $this->owner->id);
        $executive = $this->user('Executive Signer', 'manager', $this->owner->id);
        $viewer = $this->user('Viewer', 'warehouse', $this->owner->id, ['manage stock requisition', 'show stock requisition']);
        Storage::disk('public')->put('warehouse/signatures/head.png', $this->png(true));
        Storage::disk('public')->put('warehouse/signatures/exec.png', $this->png(true));
        $requisition = StockRequisition::forceCreate([
            'parent_id' => $this->owner->id, 'requisition_no' => 'SIG-' . uniqid(), 'requester_id' => $viewer->id, 'requester_name' => 'Viewer',
            'purpose' => 'operational', 'requisition_date' => now()->toDateString(), 'status' => 'approved',
            'head_approved_by' => $head->id, 'head_approved_at' => now(), 'head_signature' => 'warehouse/signatures/head.png',
            'executive_approved_by' => $executive->id, 'executive_approved_at' => now(), 'executive_signature' => 'warehouse/signatures/exec.png',
        ]);

        $this->actingAs($viewer)->get(route('stock-requisition.print', encrypt($requisition->id)))->assertOk()
            ->assertSee('warehouse/signatures/head.png')->assertSee('warehouse/signatures/exec.png')
            ->assertSee('Head Signer')->assertSee('Executive Signer')->assertSee(btDate(now()));
    }

    public function test_purchase_order_print_keeps_head_and_executive_apart(): void
    {
        $head = $this->user('Head Signer', 'warehouse', $this->owner->id);
        $executive = $this->user('Executive Signer', 'manager', $this->owner->id);
        $viewer = $this->user('Viewer', 'purchasing', $this->owner->id, ['manage purchase order', 'show purchase order']);
        foreach (['head', 'order', 'exec'] as $name) {
            Storage::disk('public')->put("warehouse/signatures/$name.png", $this->png(true));
        }
        $order = PurchaseOrder::forceCreate([
            'document_no' => 'SIG-' . uniqid(), 'reference_no' => 'SIG-' . uniqid(), 'to' => 'Vendor', 'order_date' => now()->toDateString(),
            'status' => 'pending_executive_approval', 'parent_id' => $this->owner->id, 'created_by' => $this->owner->id,
            'head_approved_by' => $head->id, 'head_approved_at' => now(),
            'head_approver_signature' => 'warehouse/signatures/head.png', 'order_approver_signature' => 'warehouse/signatures/order.png',
        ]);
        $url = route('purchase-order.print', encrypt($order->id));

        $this->actingAs($viewer)->get($url)->assertOk()
            ->assertSee('warehouse/signatures/head.png')->assertDontSee('warehouse/signatures/order.png');

        $order->forceFill(['status' => 'submitted', 'executive_approved_by' => $executive->id, 'executive_approved_at' => now(),
            'executive_approver_signature' => 'warehouse/signatures/exec.png', 'order_approver_signature' => 'warehouse/signatures/exec.png'])->save();
        $this->get($url)->assertOk()->assertSee('warehouse/signatures/head.png')->assertSee('warehouse/signatures/exec.png')
            ->assertSee('Head Signer')->assertSee('Executive Signer')->assertSee(btDate(now()));
    }

    public function test_leave_print_shows_the_in_system_approvals(): void
    {
        $patrol = $this->user('Patrol Signer', 'patrol', $this->owner->id);
        $operations = $this->user('Operations Signer', 'operations', $this->owner->id);
        $employee = $this->user('Leave Taker', 'security guard', $this->owner->id);
        $viewer = $this->user('HR Viewer', 'hr', $this->owner->id, ['manage leave', 'leave approve', 'edit leave', 'delete leave']);
        $leave = Leave::forceCreate([
            'parent_id' => $this->owner->id, 'guard_id' => $employee->id, 'leave_type' => 'sick', 'leave_unit' => 'day', 'reason' => 'QA',
            'start_date' => '2027-01-10', 'end_date' => '2027-01-10', 'status' => 'Pending',
        ]);
        $url = route('leave.print', encrypt($leave->id));
        $this->actingAs($viewer)->get($url)->assertOk()->assertDontSee('บันทึกจากระบบอนุมัติใบลา')->assertSee('อนุมัติได้ไม่เกิน 3 วัน');

        $leave->forceFill([
            'review_chain' => json_encode(['หัวหน้าชุด / สายตรวจ' => $patrol->id, 'OP' => $operations->id]),
            'review_log' => json_encode([['stage' => 'หัวหน้าชุด / สายตรวจ', 'actor' => $patrol->id, 'approved' => true, 'at' => '2027-01-05T09:30:00+07:00']]),
        ])->save();
        $this->get($url)->assertOk()->assertSee('Patrol Signer')->assertSee('05/01/2570 09:30')
            ->assertSee('Operations Signer')->assertSee('รออนุมัติ')->assertDontSee('อนุมัติได้ไม่เกิน 3 วัน');
    }
}
