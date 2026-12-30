<?php

namespace Tests\Feature\Warehouse;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Feedback #6: ใบวางบิลผิดหรือไม่ครบ ตีกลับ ส่งผู้ขาย รับฉบับแก้ไข ตรวจซ้ำ
 */
class VendorBillingRejectionWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private int $pid;
    private User $finance;
    private User $buyer;
    private GoodsReceipt $gr;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->pid = $this->user('owner', 1)->id;
        $this->finance = $this->user('Finance', $this->pid, ['verify 3way match', 'manage goods receipt']);
        $this->buyer = $this->user('Purchasing', $this->pid, ['create purchase order', 'manage goods receipt']);
        $this->gr = $this->receipt();
    }

    private function user(string $type, int $parentId, array $permissions = []): User
    {
        $user = User::forceCreate(['name' => $type, 'email' => uniqid('vb-') . '@example.test', 'password' => '!', 'type' => $type, 'lang' => 'thai', 'parent_id' => $parentId, 'is_active' => 1, 'email_verified_at' => now()]);
        foreach ($permissions as $name) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function receipt(): GoodsReceipt
    {
        $po = PurchaseOrder::create(['reference_no' => uniqid('PO-'), 'document_no' => uniqid('D-'), 'to' => 'ร้าน ก', 'order_date' => today(), 'payment_term_type' => 'credit', 'is_vat_applicable' => true, 'status' => 'closed', 'parent_id' => $this->pid, 'created_by' => $this->buyer->id]);
        $line = $po->items()->create(['item_name' => 'เสื้อ', 'unit' => 'ตัว', 'quantity' => 10, 'unit_price' => 100]);
        $gr = GoodsReceipt::create(['reference_no' => uniqid('GR-'), 'purchase_order_id' => $po->id, 'receipt_date' => today(), 'status' => 'received', 'payment_term_type' => 'credit', 'three_way_match_status' => 'pending', 'payment_status' => 'unpaid', 'parent_id' => $this->pid, 'created_by' => $this->buyer->id]);
        GoodsReceiptItem::forceCreate(['goods_receipt_id' => $gr->id, 'purchase_order_item_id' => $line->id, 'item_name' => 'เสื้อ', 'unit' => 'ตัว', 'order_quantity' => 10, 'received_quantity' => 10, 'unit_price' => 100]);

        return $gr->fresh();
    }

    private function act(User $user, string $route, array $data = [])
    {
        return $this->actingAs($user)->post(route('goods-receipt.' . $route, $this->gr->id), $data);
    }

    private function reject(array $data = [])
    {
        return $this->act($this->finance, '3way-match', $data + ['invoice_no' => 'INV-1', 'invoice_amount' => 1070, 'action' => 'hold', 'discrepancy_type' => 'incomplete_documents', 'missing_documents' => ['tax_invoice'], 'hold_reason' => 'ไม่มีใบกำกับภาษี']);
    }

    private function pdf(string $name): UploadedFile
    {
        return UploadedFile::fake()->create($name, 5, 'application/pdf');
    }

    private function bells(User $user, string $title): int
    {
        return UserNotification::where('user_id', $user->id)->where('title', 'like', $title . '%')->count();
    }

    public function test_full_workflow_keeps_every_round_and_blocks_payment_until_matched(): void
    {
        $this->reject(['vendor_invoice_attachment' => $this->pdf('a.pdf')])->assertSessionHas('success');
        $this->gr->refresh();
        $first = $this->gr->vendor_invoice_attachment;
        $this->assertSame(['on_hold', 'pending_purchasing', 'incomplete_documents', ['tax_invoice']], [$this->gr->three_way_match_status, $this->gr->vendor_return_status, $this->gr->invoice_discrepancy_type, $this->gr->missing_documents]);
        $this->assertSame(1, $this->gr->invoiceRevisions()->count());
        $this->assertSame(1, $this->bells($this->buyer, 'เอกสารไม่ตรง พักจ่าย'));

        $this->act($this->finance, 'record-ap', ['ap_due_date' => today()->addMonth()->toDateString()])->assertSessionHas('error');
        $this->act($this->finance, 'confirm-payment', ['payment_proof' => $this->pdf('pay.pdf')])->assertSessionHas('error');
        $this->assertSame('unpaid', $this->gr->fresh()->payment_status);

        $due = today()->addDays(3)->toDateString();
        $this->act($this->buyer, '3way-send-to-vendor', ['contact_note' => 'ส่งอีเมล', 'vendor_response_due_at' => $due])->assertSessionHas('success');
        $this->gr->refresh();
        $this->assertSame(['sent_to_vendor', $due, $this->buyer->id], [$this->gr->vendor_return_status, $this->gr->vendor_response_due_at->toDateString(), (int) $this->gr->sent_to_vendor_by]);
        $this->assertSame(2, $this->gr->invoiceRevisions()->count());
        $this->assertSame(1, $this->bells($this->finance, 'ส่งใบวางบิลกลับผู้ขายแล้ว'));
        $this->get(route('goods-receipt.show', encrypt($this->gr->id)))->assertOk()
            ->assertSee('ส่งกลับผู้ขายแล้ว รอเอกสารแก้')->assertSee('รอมาแล้ว 0 วัน')->assertSee('เอกสารประกอบไม่ครบ (ขาด ใบกำกับภาษี)');

        $this->act($this->buyer, '3way-resubmit', ['invoice_no' => 'INV-1A', 'invoice_amount' => 1070, 'vendor_invoice_attachment' => $this->pdf('b.pdf')])->assertSessionHas('success');
        $this->gr->refresh();
        $this->assertSame(['pending', 'vendor_revised', 1], [$this->gr->three_way_match_status, $this->gr->vendor_return_status, $this->gr->invoice_revision_count]);
        $this->assertNotSame($first, $this->gr->vendor_invoice_attachment);
        Storage::disk('public')->assertExists($first);
        $this->actingAs($this->finance)->get(route('goods-receipt.show', encrypt($this->gr->id)))->assertOk()
            ->assertSee($first, false)->assertSee($this->gr->vendor_invoice_attachment, false)->assertSee('name="discrepancy_type"', false);

        $this->act($this->finance, '3way-match', ['invoice_no' => 'INV-1A', 'invoice_amount' => 1070, 'action' => 'match', 'items_checked' => 1])->assertSessionHas('success');
        $this->assertSame(['matched', 'resolved'], [$this->gr->fresh()->three_way_match_status, $this->gr->fresh()->vendor_return_status]);
        $log = $this->gr->invoiceRevisions()->reorder('id')->get();
        $this->assertSame([['rejected_by_finance', 1, $first], ['sent_to_vendor', 1, $first], ['resubmitted', 2, $this->gr->vendor_invoice_attachment], ['matched', 2, $this->gr->vendor_invoice_attachment]], $log->map(fn ($r) => [$r->action, $r->revision_no, $r->attachment_path])->all());
        $this->assertSame('ไม่มีใบกำกับภาษี', $log[0]->reason);

        $this->act($this->finance, 'record-ap', ['ap_due_date' => today()->addMonth()->toDateString()])->assertSessionHas('success');
        $this->act($this->finance, 'confirm-payment', ['payment_proof' => $this->pdf('pay.pdf')])->assertSessionHas('success');
        $this->assertSame('paid', $this->gr->fresh()->payment_status);
    }

    public function test_overdue_reminder_repeats_until_the_revision_arrives(): void
    {
        $this->reject();
        $this->act($this->buyer, '3way-send-to-vendor', ['contact_note' => 'LINE', 'vendor_response_due_at' => today()->toDateString()]);
        auth()->logout();
        $run = function (): int {
            $this->artisan('warehouse:check-overdue-vendor-invoices', ['--parent_id' => $this->pid])->assertSuccessful();

            return $this->bells($this->buyer, 'ผู้ขายส่งใบวางบิลแก้ไขเกินกำหนด');
        };
        $this->assertSame(0, $run());
        $this->travel(1)->days();
        $this->assertSame(1, $run());
        $this->travel(1)->days();
        $this->assertSame(2, $run());

        $this->act($this->buyer, '3way-resubmit', ['invoice_no' => 'INV-2', 'invoice_amount' => 1070]);
        auth()->logout();
        $this->assertSame(2, $run());

        // ตีกลับซ้ำแล้วยกเลิกใบ ก็ไม่เตือน
        $this->reject();
        $this->assertNull($this->gr->fresh()->vendor_response_due_at);
        $this->act($this->buyer, '3way-send-to-vendor', ['contact_note' => 'LINE', 'vendor_response_due_at' => today()->toDateString()]);
        $this->gr->fresh()->void('ทดสอบ', $this->buyer->id);
        $this->travel(2)->days();
        $this->assertSame(2, $run());
    }

    public function test_rejection_rules_and_permissions(): void
    {
        foreach ([['discrepancy_type' => ''], ['discrepancy_type' => 'ผิด'], ['missing_documents' => []], ['missing_documents' => ['x']], ['discrepancy_type' => 'other', 'hold_reason' => '']] as $bad) {
            $this->reject($bad)->assertSessionHas('error');
        }
        $this->act($this->buyer, '3way-send-to-vendor', ['contact_note' => 'LINE'])->assertSessionHas('error');
        $this->assertSame(['pending', 'none', 0], [$this->gr->fresh()->three_way_match_status, $this->gr->fresh()->vendor_return_status, $this->gr->invoiceRevisions()->count()]);

        // กดยืนยันแต่ยอดไม่ตรง ระบบพักจ่ายพร้อมสาเหตุให้เอง
        $this->act($this->finance, '3way-match', ['invoice_no' => 'INV-1', 'invoice_amount' => 999, 'action' => 'match', 'items_checked' => 1]);
        $this->assertSame(['on_hold', 'wrong_amount'], [$this->gr->fresh()->three_way_match_status, $this->gr->fresh()->invoice_discrepancy_type]);

        $this->act($this->finance, '3way-send-to-vendor', ['contact_note' => 'LINE'])->assertSessionHas('error');
        $this->act($this->buyer, '3way-send-to-vendor', ['contact_note' => 'LINE', 'vendor_response_due_at' => today()->subDay()->toDateString()])->assertSessionHas('error');
        $this->act($this->buyer, '3way-send-to-vendor', [])->assertSessionHas('error');
        $this->assertSame('pending_purchasing', $this->gr->fresh()->vendor_return_status);
    }

    public function test_index_queue_lists_only_problem_invoices(): void
    {
        $normal = $this->receipt();
        $this->reject();
        $this->actingAs($this->buyer)->get(route('goods-receipt.index'))->assertOk()->assertSee($normal->reference_no)->assertSee($this->gr->reference_no);
        foreach ([['filter' => 'billing_issues'], ['vendor_return_status' => 'pending_purchasing'], ['three_way_match_status' => 'on_hold']] as $query) {
            $this->get(route('goods-receipt.index', $query))->assertOk()->assertDontSee($normal->reference_no)->assertSee($this->gr->reference_no);
        }
        $this->act($this->buyer, '3way-resubmit', ['invoice_no' => 'INV-2', 'invoice_amount' => 1070]);
        $this->get(route('goods-receipt.index', ['filter' => 'billing_issues']))->assertSee($this->gr->reference_no);
    }
}
