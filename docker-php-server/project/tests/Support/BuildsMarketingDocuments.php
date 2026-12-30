<?php

namespace Tests\Support;

use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\SecurityEmploymentContract;
use App\Models\StockCategory;
use App\Models\StockItem;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warehouse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;

/** ข้อมูลตั้งต้นของชุดทดสอบใบเสนอราคาและสัญญา (ข้อ #15–#21) */
trait BuildsMarketingDocuments
{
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
            'name' => $type . ' ' . uniqid(), 'email' => uniqid('w3') . '@example.test', 'password' => bcrypt('x'),
            'type' => $type, 'parent_id' => $parentId ?? $this->owner->id, 'lang' => 'thai', 'is_active' => 1,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    /** ใบเสนอราคาหนึ่งรายการ ยอดรวมสุทธิ = $monthly + VAT 7% */
    private function quotation(float $monthly = 50000, array $data = []): Quotation
    {
        $quotation = Quotation::create($data + [
            'parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT'), 'client_id' => 0, 'quotation_date' => now()->toDateString(),
            'customer_name' => 'บริษัท ลูกค้าทดสอบ จำกัด', 'office_address' => '99 กรุงเทพ', 'work_location' => 'นิคมระยอง', 'tax_id' => '0105555555555',
            'contact_person' => 'คุณผู้จัดการ', 'approval_status' => 'draft', 'customer_status' => 'pending', 'revision_no' => 1, 'vat_included' => true,
        ]);
        QuotationItem::create([
            'quotation_id' => $quotation->id, 'position' => 'รปภ.', 'working_day' => 'จันทร์ - อาทิตย์', 'working_hours' => '07.00-19.00 น.',
            'day_shift_count' => 1, 'night_shift_count' => 1, 'total_count' => 2, 'price_per_person' => $monthly / 2, 'price_per_month' => $monthly,
        ]);

        return $quotation->load('items');
    }

    private function contractFor(Quotation $quotation, array $data = []): SecurityEmploymentContract
    {
        $contract = SecurityEmploymentContract::forceCreate($data + [
            'parent_id' => $this->owner->id, 'quotation_id' => $quotation->id, 'contract_no' => uniqid('CT'), 'contract_date' => '2026-12-01',
            'contractor_company_name' => 'Anupol', 'contractor_address' => 'Khon Kaen', 'contractor_rep_name' => 'ผู้มีอำนาจลงนาม',
            'employer_company_name' => $quotation->customer_name, 'employer_address' => '99 กรุงเทพ', 'employer_rep_name' => 'คุณเจ้าของ',
            'site_location_detail' => 'นิคมระยอง', 'contract_start_date' => '2027-01-01', 'contract_end_date' => '2027-12-31',
            'renewal_period_months' => 12, 'vat_rate' => 7, 'status' => 'draft',
            'executive_approval_status' => 'draft', 'customer_sign_status' => 'pending',
        ]);
        $contract->items()->create(['position' => 'รปภ.', 'working_hours' => '07.00-19.00 น.', 'day_shift_count' => 1, 'night_shift_count' => 1, 'total_count' => 2, 'price_per_person' => $quotation->total_amount / 2, 'price_per_month' => $quotation->total_amount, 'sort_order' => 1]);
        $contract->applyQuotationPricing($quotation);
        $contract->save();

        return $contract;
    }

    private function sign(User $marketing, SecurityEmploymentContract $contract)
    {
        $contract->forceFill(['executive_approval_status' => 'approved', 'customer_sign_status' => 'sent_to_client'])->save();

        return $this->actingAs($marketing)->post(route('marketing.workflow.contract.customer-sign', $contract->id), [
            'decision' => 'signed',
            'signed_attachment' => UploadedFile::fake()->create('signed.pdf', 20, 'application/pdf'),
        ])->assertSessionHasNoErrors();
    }

    private function stockItem(string $name, float $cost = 0, float $price = 0): StockItem
    {
        $warehouse = Warehouse::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'คลัง W3'], ['code' => uniqid('W'), 'is_active' => true]);
        $category = StockCategory::firstOrCreate(['parent_id' => $this->owner->id, 'name' => 'อุปกรณ์ W3']);

        return StockItem::create([
            'equipment_code' => uniqid('EQ'), 'name' => $name, 'stock_category_id' => $category->id, 'warehouse_id' => $warehouse->id,
            'quantity' => 50, 'unit_price' => $cost, 'purchase_price' => $cost, 'selling_price' => $price, 'parent_id' => $this->owner->id,
        ]);
    }

    private function setting(string $name, string $value): void
    {
        DB::table('settings')->updateOrInsert(['name' => $name, 'parent_id' => $this->owner->id], ['value' => $value]);
    }

    private function pdfHtml(Quotation $quotation): string
    {
        return view('quotation.document-pdf', ['quotation' => Quotation::withTrashed()->find($quotation->id), 'settings' => settings(), 'isPdf' => true])->render();
    }

    /** การแจ้งเตือนที่ส่งถึงทั้งบทบาท */
    private function notified(string $role, string $type, int $relatedId)
    {
        return UserNotification::where('parent_id', $this->owner->id)->where('role_name', $role)->where('type', $type)->where('related_id', $relatedId);
    }

    /** @return list<string> */
    private function logged(string $subjectType, int $subjectId): array
    {
        return DB::table('marketing_workflow_logs')->where('subject_type', $subjectType)->where('subject_id', $subjectId)->orderBy('id')->pluck('action')->all();
    }
}
