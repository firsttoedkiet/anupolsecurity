<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use App\Models\WebsiteQuoteRequest;
use App\Services\Warehouse\RequisitionSigners;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** เกณฑ์ตรวจรับ MWF-01 ถึง MWF-13 (ส่วนที่ชุดทดสอบเดิมยังไม่ครอบคลุม) */
class MarketingWarehouseFixSpecTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->owner = $this->person('owner', [], 0);
        $this->owner->forceFill(['parent_id' => $this->owner->id])->save();
    }

    private function person(string $type, array $permissions = [], ?int $parentId = null): User
    {
        $user = User::create([
            'name' => $type . ' ' . uniqid(), 'email' => uniqid('mwf') . '@example.test', 'password' => bcrypt('x'),
            'type' => $type, 'parent_id' => $parentId ?? $this->owner->id, 'lang' => 'thai', 'is_active' => 1,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function stockItem(string $name, int $quantity = 50): StockItem
    {
        $warehouse = Warehouse::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'คลัง MWF'], ['code' => uniqid('W'), 'is_active' => true]);
        $category = StockCategory::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'อุปกรณ์ MWF']);

        return StockItem::create([
            'equipment_code' => uniqid('EQ'), 'name' => $name, 'stock_category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'unit' => 'ชิ้น', 'quantity' => $quantity, 'purchase_price' => 100, 'selling_price' => 150, 'parent_id' => $this->owner->id,
        ]);
    }

    /** สัญญาที่ส่งให้ลูกค้าแล้ว มาจากลูกค้าเป้าหมาย ใบสำรวจ และใบเสนอราคา */
    private function sentContract(array $equipment = [], array $quotationData = []): SecurityEmploymentContract
    {
        $lead = WebsiteQuoteRequest::forceCreate([
            'name' => 'คุณติดต่อ', 'phone' => '0811111111', 'company_name' => 'บริษัท ลูกค้าใหม่ จำกัด', 'subject' => 'ขอใบเสนอราคา', 'message' => '-', 'place_type' => 'โรงงาน',
            'status' => WebsiteQuoteRequest::STATUS_NEW,
        ]);
        $survey = SiteSurveyInfo::create([
            'parent_id' => $this->owner->id, 'survey_no' => uniqid('SV'), 'website_quote_request_id' => $lead->id, 'status' => 'returned',
            'establishment_name' => 'โรงงานระยอง', 'location' => 'นิคมระยอง', 'latitude' => 12.7, 'longitude' => 101.2,
            'contact_phone' => '0822222222', 'equipment_items' => $equipment,
        ]);
        $quotation = Quotation::create($quotationData + [
            'parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT'), 'client_id' => 0, 'quotation_date' => now()->toDateString(),
            'site_survey_info_id' => $survey->id, 'customer_name' => 'บริษัท ลูกค้าใหม่ จำกัด', 'office_address' => '99 กรุงเทพ',
            'tax_id' => '0105555555555', 'contact_person' => 'คุณผู้จัดการ', 'email' => uniqid('client') . '@example.test',
            'approval_status' => 'approved', 'customer_status' => 'accepted', 'revision_no' => 1,
        ]);
        QuotationItem::create(['quotation_id' => $quotation->id, 'position' => 'รปภ.', 'day_shift_count' => 1, 'night_shift_count' => 1, 'total_count' => 2, 'price_per_person' => 1000, 'price_per_month' => 2000]);

        return SecurityEmploymentContract::forceCreate([
            'parent_id' => $this->owner->id, 'quotation_id' => $quotation->id, 'contract_no' => uniqid('CT'), 'contract_date' => '2026-12-01',
            'contractor_company_name' => 'Anupol', 'contractor_address' => 'Khon Kaen', 'contractor_rep_name' => 'ผู้มีอำนาจลงนาม',
            'employer_company_name' => 'บริษัท ลูกค้าใหม่ จำกัด', 'employer_address' => '99 กรุงเทพ', 'employer_rep_name' => 'คุณเจ้าของ',
            'site_location_detail' => 'นิคมระยอง', 'contract_start_date' => '2027-01-01', 'contract_end_date' => '2027-12-31',
            'renewal_period_months' => 12, 'vat_rate' => 7, 'status' => 'draft',
            'executive_approval_status' => 'approved', 'customer_sign_status' => 'sent_to_client',
        ]);
    }

    private function sign(User $marketing, SecurityEmploymentContract $contract)
    {
        return $this->actingAs($marketing)->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'signed',
            'signed_attachment' => UploadedFile::fake()->create('signed.pdf', 20, 'application/pdf'),
        ]);
    }

    public function test_mwf01_signing_creates_the_client_once_and_links_everything(): void
    {
        $mk = $this->person('Marketing');
        $contract = $this->sentContract();
        $this->sign($mk, $contract)->assertRedirect()->assertSessionHasNoErrors();

        $client = Client::where('parent_id', $this->owner->id)->sole();
        $user = User::findOrFail($client->user_id);
        $this->assertSame(['client', 'บริษัท ลูกค้าใหม่ จำกัด'], [$user->type, $user->name]);
        $this->assertSame(['0105555555555', '99 กรุงเทพ', 'Runing'], [$client->tax_id, $client->address, $client->contract_status]);
        $location = ClientLocation::where('client_id', $client->id)->sole();
        $contract->refresh();
        $this->assertSame([$client->id, $location->id], [(int) $contract->client_id, (int) $contract->employer_client_location_id]);
        $lead = $contract->quotation->siteSurvey->lead;
        $this->assertSame([$client->id, WebsiteQuoteRequest::STATUS_WON, 'signed'], [(int) $lead->converted_client_id, $lead->status, $lead->deal_stage]);

        // ทำซ้ำ หรือเซ็นสัญญาใหม่ของลูกค้าเดิม ต้องไม่ได้ลูกค้าซ้ำ
        app(\App\Services\Marketing\ClientAutoProvisionService::class)->provision($contract->fresh());
        $renewal = $this->sentContract();
        $this->sign($mk, $renewal)->assertSessionHasNoErrors();
        $this->assertSame(1, Client::where('parent_id', $this->owner->id)->count());
        $this->assertSame(1, ClientLocation::where('client_id', $client->id)->count());
        $this->assertSame($client->id, (int) $renewal->fresh()->client_id);
    }

    public function test_mwf01_a_taken_email_is_left_blank(): void
    {
        $contract = $this->sentContract([], ['email' => $this->owner->email]);
        $this->sign($this->person('Marketing'), $contract)->assertSessionHasNoErrors();
        $this->assertNull(User::findOrFail(Client::where('parent_id', $this->owner->id)->sole()->user_id)->email);
    }

    public function test_mwf02_marketing_does_not_see_the_warehouse_menu(): void
    {
        $permissions = ['manage stock requisition', 'create stock requisition', 'manage stock', 'manage stock category'];
        $menu = function (User $user) {
            $this->actingAs($user);

            return view('admin.menu')->render();
        };
        foreach (['Marketing', 'Marketing Manager'] as $type) {
            $this->assertStringNotContainsString(route('stock-category.index'), $menu($this->person($type, $permissions)), $type);
        }
        foreach (['Operations', 'Resource', 'Warehouse Head', 'CEO'] as $type) {
            $this->assertStringContainsString(route('stock-category.index'), $menu($this->person($type, $permissions)), $type);
        }
    }

    public function test_mwf03_marketing_sends_a_draft_that_operations_completes(): void
    {
        $radio = $this->stockItem('วิทยุสื่อสาร');
        $contract = $this->sentContract([
            ['stock_item_id' => $radio->id, 'name' => 'วิทยุสื่อสาร', 'quantity' => 4, 'unit' => 'เครื่อง'],
            ['name' => 'กรวยจราจร', 'quantity' => 2, 'unit' => 'อัน'],
        ]);
        $mk = $this->person('Marketing');
        $op = $this->person('Operations');
        $draftUrl = route('marketing.workflow.contract.handoff-equipment-draft', $contract->id);

        $this->actingAs($mk)->post($draftUrl)->assertSessionHas('error');
        $this->assertSame(0, StockRequisition::where('security_employment_contract_id', $contract->id)->count());
        $this->sign($mk, $contract);
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertOk()->assertSee(route('marketing.workflow.contract.handoff-all', $contract->id));
        $this->actingAs($op)->post($draftUrl)->assertForbidden();

        $this->actingAs($mk)->post($draftUrl)->assertSessionHas('success');
        $this->post($draftUrl)->assertSessionHas('info');
        $draft = StockRequisition::where('security_employment_contract_id', $contract->id)->sole();
        $this->assertSame(['draft', 'new_unit', 'no_charge'], [$draft->status, $draft->purpose, $draft->billing_type]);
        $this->assertSame([[$radio->id, 4]], $draft->items->map(fn ($i) => [(int) $i->stock_item_id, (int) $i->quantity])->all());
        $this->assertTrue(UserNotification::where('type', 'mk_equipment_draft_op')->where('related_id', $draft->id)->exists());
        $this->get(route('marketing.v24.contract.show', $contract->id))->assertOk()->assertSee('ส่งข้อมูลแล้ว รอฝ่ายปฏิบัติการตรวจ');
        $this->get(route('operations.v24.contract.work.equipment', $contract->id))->assertForbidden();

        // ของที่ยังจับคู่กับคลังไม่ได้ต้องแสดงให้ฝ่ายปฏิบัติการเห็น
        $this->actingAs($op)->get(route('operations.v24.contract.work.equipment', $contract->id))->assertOk()->assertSee('กรวยจราจร')->assertSee($draft->requisition_no);
        $this->get(route('operations.v24.surveys.index', ['tab' => 'handoff']))->assertOk();
        $send = route('marketing.workflow.contract.handoff-equipment', $contract->id);
        $this->post($send, ['warehouse_id' => $radio->warehouse_id, 'items' => [['stock_item_id' => $radio->id, 'quantity' => 3, 'unit' => 'เครื่อง']]])->assertSessionHasNoErrors();
        $sent = StockRequisition::where('security_employment_contract_id', $contract->id)->sole();
        $this->assertSame([$draft->id, 'staff', (int) $op->id, 3], [$sent->id, $sent->approvalStage(), (int) $sent->requester_id, (int) $sent->items->sole()->quantity]);

        // ส่งไปแล้ว กดซ้ำต้องไม่เปลี่ยนใบเดิม
        $this->post($send, ['warehouse_id' => $radio->warehouse_id, 'items' => [['stock_item_id' => $radio->id, 'quantity' => 9, 'unit' => 'เครื่อง']]]);
        $this->assertSame(3, (int) $sent->fresh()->items->sole()->quantity);
    }

    public function test_mwf08_signing_needs_the_signed_file(): void
    {
        $mk = $this->person('Marketing');
        $contract = $this->sentContract();
        $url = route('marketing.workflow.contract.customer-sign', $contract->id);
        $this->actingAs($mk)->get(route('marketing.v24.contract.show', $contract->id))->assertOk()->assertSee('data-file-required="1"', false);
        $this->post($url, ['decision' => 'signed'])->assertSessionHasErrors('signed_attachment');
        $this->postJson($url, ['decision' => 'signed'])->assertStatus(422);
        $this->post($url, ['decision' => 'signed', 'signed_attachment' => UploadedFile::fake()->create('a.exe', 5)])->assertSessionHasErrors('signed_attachment');
        $this->assertSame('sent_to_client', $contract->fresh()->customer_sign_status);
        $this->assertSame(0, Client::where('parent_id', $this->owner->id)->count());

        $this->sign($mk, $contract)->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($contract->fresh()->signed_attachment);

        // มีไฟล์ที่อัปโหลดไว้ก่อนแล้ว ไม่ต้องแนบซ้ำ แต่ PDF ที่ระบบสร้างเองใช้แทนไม่ได้
        Storage::disk('public')->put('contracts/signed/old.pdf', 'x');
        Storage::disk('public')->put('upload/security_employment_signed/auto-sec-1.pdf', 'x');
        $auto = $this->sentContract();
        $auto->forceFill(['signed_attachment' => 'upload/security_employment_signed/auto-sec-1.pdf'])->save();
        $this->post(route('marketing.workflow.contract.customer-sign', $auto->id), ['decision' => 'signed'])->assertSessionHasErrors('signed_attachment');
        $auto->forceFill(['signed_attachment' => 'contracts/signed/old.pdf'])->save();
        $this->post(route('marketing.workflow.contract.customer-sign', $auto->id), ['decision' => 'signed'])->assertSessionHasNoErrors();
        $this->assertSame('signed', $auto->fresh()->customer_sign_status);
    }

    public function test_approver_without_a_signature_is_shown_by_name_and_needs_no_note(): void
    {
        $manager = $this->person('Marketing Manager');
        $ceo = $this->person('CEO');
        $quotation = $this->sentContract()->quotation;
        $quotation->update(['approval_status' => 'pending_mk_manager', 'customer_status' => 'pending']);
        $names = fn () => view('quotation.document-pdf', ['quotation' => $quotation->fresh(), 'settings' => settings(), 'isPdf' => true])->render();

        $this->actingAs($manager)->post(route('marketing.workflow.quotation.mk-manager-review', $quotation->id), ['decision' => 'approve'])->assertSessionHas('success');
        $this->assertStringContainsString($manager->name, $names());
        $this->actingAs($ceo)->post(route('marketing.workflow.quotation.executive-review', $quotation->id), ['decision' => 'reject'])->assertSessionHasErrors('executive_note');
        $this->assertStringNotContainsString($ceo->name, $names());
        $this->post(route('marketing.workflow.quotation.executive-review', $quotation->id), ['decision' => 'approve'])->assertSessionHas('success');
        // หนึ่งครั้งในช่องลายเซ็น อีกครั้งใต้ช่อง
        $this->assertSame(2, substr_count($names(), $ceo->name));
        $this->assertSame(2, substr_count(view('quotation.partials.signature-blocks', ['quotation' => $quotation->fresh()])->render(), $ceo->name));

        $contract = $this->sentContract();
        $contract->forceFill(['executive_approval_status' => 'pending_executive', 'customer_sign_status' => 'pending'])->save();
        $this->post(route('marketing.workflow.contract.executive-review', $contract->id), ['decision' => 'approve'])->assertSessionHas('success');
        $contract->refresh();
        $this->assertSame([$ceo->name, null], [$contract->contractor_rep_name, $contract->contractor_signature]);
        foreach ([true, false] as $pdfMode) {
            $this->assertSame(2, substr_count(view('employment-contract.partials.signatures', compact('contract', 'pdfMode'))->render(), $ceo->name));
        }
        $this->assertStringStartsWith('%PDF', Storage::disk('public')->get($contract->signed_attachment));
    }

    public function test_requisition_goes_staff_head_ceo_with_names_when_nobody_has_a_signature(): void
    {
        $item = $this->stockItem('เสื้อสะท้อนแสง', 100);
        $req = StockRequisition::create([
            'requisition_no' => uniqid('REQ'), 'requester_name' => 'ผู้เบิก', 'requester_id' => $this->owner->id, 'purpose' => 'operational',
            'delivery_method' => 'office', 'warehouse_id' => $item->warehouse_id, 'requisition_date' => now()->toDateString(),
            'status' => 'submitted', 'parent_id' => $this->owner->id, 'created_by' => $this->owner->id,
        ]);
        $req->items()->create(['stock_item_id' => $item->id, 'quantity' => 60, 'unit' => 'ตัว', 'unit_price' => 150]);
        $staff = $this->person('Resource', ['disburse stock requisition', 'manage stock', 'manage stock requisition']);
        $head = $this->person('Warehouse Head', ['approve stock requisition', 'manage stock requisition']);
        $ceo = $this->person('CEO', ['executive approve stock requisition', 'manage stock requisition']);

        foreach (['staff' => $staff, 'head' => $head, 'executive' => $ceo] as $tier => $user) {
            $this->actingAs($user)->post(route("stock-requisition.{$tier}-approve", $req->id))->assertSessionHas('success');
        }
        $this->assertSame('approved', $req->fresh()->status);
        $signers = app(RequisitionSigners::class)->for($req->fresh());
        foreach (['staff' => $staff, 'head' => $head, 'executive' => $ceo] as $slot => $user) {
            $this->assertSame([null, $user->name], [$signers[$slot]['src'], $signers[$slot]['text']]);
        }
        $page = $this->get(route('stock-requisition.show', encrypt($req->id)))->assertOk()->getContent();
        $this->assertLessThan(strpos($page, 'id="requisition-signers"'), strpos($page, $item->name));
        $this->get(route('stock-requisition.print', encrypt($req->id)))->assertOk()->assertSee($ceo->name);

        // ผู้บริหารไม่ใช่เจ้าหน้าที่คลัง จึงจ่ายของไม่ได้
        $this->actingAs($ceo)->post(route('stock-requisition.disburse-partial', $req->id), ['delivery_method' => 'office'])->assertForbidden();
    }

    public function test_mwf09_general_requester_sees_if_an_item_is_in_stock_but_not_the_balance(): void
    {
        $this->stockItem('มีของ', 7)->update(['equipment_scope' => 'personal']);
        $this->stockItem('หมดแล้ว', 0)->update(['equipment_scope' => 'personal']);
        Sanctum::actingAs($this->person('security guard'));
        $rows = collect($this->getJson('/api/stock-requisition/form-data')->assertOk()->json('data.stock_items'))->keyBy('name');
        $this->assertSame([true, false], [$rows['มีของ']['in_stock'], $rows['หมดแล้ว']['in_stock']]);
        $this->assertArrayNotHasKey('quantity', $rows['มีของ']);
    }
}
