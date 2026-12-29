<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CreditNoteTaxInvoice;
use App\Models\InvoiceNew;
use App\Models\PurchaseRequest;
use App\Models\Receipt;
use App\Models\User;
use App\Services\WarehouseApprovalGuardService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * CEO เซ็นช่องผู้มีอำนาจลงนามก่อนอนุมัติ การเงินเซ็นช่องของตัวเอง และลายเซ็นถูกล็อกหลังอนุมัติ
 */
class FinanceSignatureTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->owner = $this->user('owner', [], 0);
        $this->client = $this->user('client');
        Client::create(['user_id' => $this->client->id, 'parent_id' => $this->owner->id, 'address' => 'ขอนแก่น', 'tax_id' => '0000000000000']);
    }

    public function documents(): array
    {
        return [
            'ใบแจ้งหนี้' => ['invoice-new', 'invoice-new', InvoiceNew::class, 'invoice_submitter', ['invoice_prefix_id' => 990001, 'invoice_date' => '2026-12-28']],
            'ใบเสร็จ' => ['receipt', 'receipt', Receipt::class, 'recipient', ['receipt_prefix_id' => 990001, 'receipt_date' => '2026-12-28', 'actual_received_amount' => 100, 'payment_received_date' => '2026-12-28']],
            'ใบลดหนี้' => ['credit-note-tax-invoice', 'credit note tax invoice', CreditNoteTaxInvoice::class, 'recipient', ['credit_note_prefix_id' => 990001, 'receipt_date' => '2026-12-28']],
        ];
    }

    private function user(string $type, array $permissions = [], ?int $parentId = null): User
    {
        $user = User::forceCreate([
            'name' => 'Sign ' . $type . ' ' . uniqid(), 'email' => uniqid('sign-') . '@example.test', 'password' => '!', 'type' => $type,
            'lang' => 'thai', 'parent_id' => $parentId ?? $this->owner->id, 'is_active' => 1, 'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function document(string $class, array $extra): Model
    {
        return $class::forceCreate($extra + [
            'parent_id' => $this->owner->id, 'client_id' => $this->client->id, 'customer_name' => 'QA', 'status' => 'pending', 'ref_no' => uniqid('QA-'),
        ])->fresh();
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(120, 50);
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagesetthickness($image, 3);
        imageline($image, 5, 40, 110, 8, imagecolorallocate($image, 0, 0, 0));
        ob_start();
        imagepng($image);

        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    /** @dataProvider documents */
    public function test_finance_and_ceo_sign_their_own_slots(string $route, string $permission, string $class, string $financeSlot, array $extra): void
    {
        $document = $this->document($class, $extra);
        $url = route("$route.signatures", encrypt($document->id));
        // บัญชีทดสอบมีคำต่อท้าย และการเงินไม่มีสิทธิ์แก้ไขทั้งใบ
        $finance = $this->user('Test - Finance2', ["show $permission"]);
        $ceo = $this->user('CEO', ["show $permission"]);

        $this->actingAs($finance)->get(route("$route.show", encrypt($document->id)))->assertOk()
            ->assertSee('href="#signatures"', false)
            ->assertSee('name="signature_' . $financeSlot . '"', false)
            ->assertDontSee('name="signature_authorized_signatory"', false);
        $this->get(route("$route.edit", encrypt($document->id)))->assertRedirect();
        $this->post($url, ['signature_' . $financeSlot => $this->png()])->assertSessionMissing('error');
        $this->post($url, ['signature_authorized_signatory' => $this->png()])->assertSessionHas('error');
        $this->assertNull($document->fresh()->sign_authorized_signatory);

        // ผู้มีสิทธิ์แก้ไขก็เซ็นแทน CEO ไม่ได้
        $this->actingAs($this->user('manager', ["show $permission", "edit $permission"]))
            ->post($url, ['signature_authorized_signatory' => $this->png()])->assertSessionHas('error');

        $this->actingAs($ceo)->post($url, ['signature_' . $financeSlot => $this->png()])->assertSessionHas('error');
        $this->post($url, ['signature_authorized_signatory' => $this->png()])->assertSessionMissing('error');

        $document->refresh();
        $this->assertSame([$finance->id, $ceo->id], [$document->signature_log[$financeSlot]['user_id'], $document->signature_log['authorized_signatory']['user_id']]);
        $this->get(route("$route.show", encrypt($document->id)))->assertSee($finance->name)->assertSee(basename($document->sign_authorized_signatory));
    }

    /** @dataProvider documents */
    public function test_no_way_to_approve_before_the_ceo_signs(string $route, string $permission, string $class, string $financeSlot, array $extra): void
    {
        $document = $this->document($class, $extra);
        $id = encrypt($document->id);
        $this->actingAs($this->user('manager', ["show $permission", "create $permission", "edit $permission"]));

        $this->putJson(route("$route.approve", $id))->assertStatus(422)->assertJsonPath('status', 'error');
        if (\Route::has("$route.bulk-approve")) {
            $this->postJson(route("$route.bulk-approve"), ['ids' => [$id]])->assertStatus(422);
        }
        $form = ['client_id' => $this->client->id, 'customer_name' => 'QA', 'status' => 'completed', 'invoice_date' => '2026-12-28', 'receipt_date' => '2026-12-28',
            'groups' => [['description' => 'QA', 'children' => [['description' => 'QA', 'quantity' => 1, 'unit_price' => 100]]]]];
        $this->put(route("$route.update", $id), $form)->assertSessionHas('error');
        if ($route === 'credit-note-tax-invoice') {
            $this->post(route("$route.complete", $id), ['attachment' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHas('error');
        }
        $this->assertSame('pending', $document->fresh()->status);

        $document->forceFill(['sign_authorized_signatory' => 'upload/x.png'])->save();
        $this->putJson(route("$route.approve", $id))->assertOk();
        $this->assertSame('completed', $document->fresh()->status);
    }

    /** @dataProvider documents */
    public function test_signatures_are_locked_after_approval_but_empty_slots_stay_open(string $route, string $permission, string $class, string $financeSlot, array $extra): void
    {
        $document = $this->document($class, ['status' => 'completed', 'sign_authorized_signatory' => 'upload/ceo.png'] + $extra);
        $url = route("$route.signatures", encrypt($document->id));

        $this->actingAs($this->user('CEO', ["show $permission", "edit $permission"]));
        $this->post($url, ['signature_clear_authorized_signatory' => 1])->assertSessionHas('error');
        $this->post($url, ['signature_authorized_signatory' => $this->png()])->assertSessionHas('error');
        $this->assertSame('upload/ceo.png', $document->fresh()->sign_authorized_signatory);

        $this->post($url, ['signature_' . $financeSlot => $this->png()])->assertSessionMissing('error');
        $signed = $document->fresh()->{'sign_' . $financeSlot};
        $this->assertNotNull($signed);
        $this->post($url, ['signature_clear_' . $financeSlot => 1])->assertSessionHas('error');
        $this->assertSame($signed, $document->fresh()->{'sign_' . $financeSlot});
    }

    public function test_purchase_request_print_shows_who_signed_and_when(): void
    {
        $signer = $this->user('Warehouse Head', ['manage purchase request']);
        Storage::disk('public')->put('upload/pr.png', 'x');
        $request = PurchaseRequest::create([
            'parent_id' => $this->owner->id, 'document_no' => uniqid('PR-'), 'reference_no' => uniqid('REF-'), 'requester_name' => 'QA', 'request_date' => '2026-12-28', 'status' => 'pending', 'approver_signature' => 'upload/pr.png',
        ]);
        app(WarehouseApprovalGuardService::class)->recordSigner($request, 'approver', $signer->id);
        $request->save();

        $this->actingAs($signer)->get(route('purchase-request.print', encrypt($request->id)))->assertOk()
            ->assertSee($signer->name)->assertSee(btDate(now()));
    }
}
