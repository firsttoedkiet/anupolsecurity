<?php

namespace Tests\Feature;

use App\Models\ContractAddendum;
use App\Models\ContractUser;
use App\Models\SecurityEmploymentContract;
use App\Models\User;
use App\Models\WageRateAgreement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** VOID-06: สัญญาพนักงาน สัญญาเพิ่มเติม และข้อตกลงอัตราค่าจ้าง ยกเลิกแล้วต้องกู้คืนได้ครบ */
class ContractGroupVoidTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', [
            'manage employee contract', 'delete employee contract', 'manage minimum wage rate', 'manage contract addendum',
        ]);
        $this->actingAs($this->owner);
    }

    /** @return array{0: Model, 1: string, 2: string} */
    private function document(string $module): array
    {
        if ($module === 'wage-rate-agreement') {
            $model = WageRateAgreement::create([
                'parent_id' => $this->owner->id, 'agreement_no' => 'WRA-VOID', 'headcount' => 3, 'monthly_rate_per_guard' => 15000,
                'total_monthly_amount' => 45000, 'status' => 'approved', 'created_by' => $this->owner->id,
            ]);

            return [$model, route('marketing.revisions.void', ['wage_rate_agreement', $model->id]), route('marketing.wage-rates.index')];
        }
        $contract = SecurityEmploymentContract::forceCreate([
            'parent_id' => $this->owner->id, 'contract_no' => uniqid('C-'), 'contract_date' => '2026-01-01', 'status' => 'published',
            'contractor_company_name' => 'ผู้รับจ้าง', 'contractor_address' => 'กรุงเทพฯ', 'contractor_rep_name' => 'ตัวแทน',
            'employer_company_name' => 'ผู้ว่าจ้าง', 'employer_address' => 'กรุงเทพฯ', 'employer_rep_name' => 'ตัวแทน',
            'site_location_detail' => 'ไซต์', 'contract_start_date' => '2026-01-01', 'contract_end_date' => '2026-12-31',
        ]);
        $model = ContractAddendum::create([
            'parent_id' => $this->owner->id, 'security_employment_contract_id' => $contract->id, 'addendum_no' => 'ADD-VOID',
            'effective_date' => '2026-12-01', 'headcount_delta' => 1, 'old_headcount' => 3, 'new_headcount' => 4,
            'monthly_rate_delta' => 100, 'new_monthly_total' => 1000, 'status' => 'approved',
        ]);

        return [$model, route('marketing.revisions.void', ['contract_addendum', $model->id]), route('marketing.addendums.index')];
    }

    /** @return array<string, list<string>> */
    public function marketingModules(): array
    {
        return ['wage rate' => ['wage-rate-agreement'], 'addendum' => ['contract-addendum']];
    }

    /** @dataProvider marketingModules */
    public function test_marketing_document_is_voided_and_restored_with_its_status(string $module): void
    {
        [$model, $url, $index] = $this->document($module);

        $this->post($url, ['reason' => ' '])->assertSessionHas('error');
        $this->assertFalse($model->fresh()->isVoided());

        $this->post($url, ['reason' => 'พิมพ์ผิด'])->assertRedirect($index)->assertSessionHas('success');
        $this->assertNull($model::find($model->id));
        $this->assertDatabaseHas('document_revisions', ['document_id' => $model->id, 'action' => 'void', 'reason' => 'พิมพ์ผิด']);
        $this->get(route('void-manage.index', ['module' => $module]))->assertOk()->assertSee('พิมพ์ผิด');

        $this->post(route('void-manage.restore', [$module, encrypt($model->id)]), ['reason' => 'ใช้ต่อ'])->assertSessionHas('success');
        $this->assertSame('approved', $model::findOrFail($model->id)->status);
    }

    /** @dataProvider marketingModules */
    public function test_marketing_document_needs_permission_to_void(string $module): void
    {
        [$model, $url] = $this->document($module);
        $this->actingAs($this->makeAccount('พนักงาน', 'staff', (int) $this->owner->id));

        $this->post($url, ['reason' => 'ลอง'])->assertForbidden();
        $this->assertFalse($model->fresh()->isVoided());
    }

    public function test_employee_contract_can_be_restored_by_who_can_void_it(): void
    {
        $contract = ContractUser::forceCreate([
            'parent_id' => $this->owner->id, 'contract_number' => 'FM-CON-VOID', 'user_id' => $this->owner->id, 'title_prefix' => 'นาย',
            'position_type' => 'patrol', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'hourly_rate' => 50,
        ]);
        $this->delete(route('contract-user.destroy', encrypt($contract->id)), ['reason' => 'ออกผิดคน'])->assertSessionHas('success');

        $this->get(route('void-manage.index', ['module' => 'contract-user']))->assertOk()->assertSee('FM-CON-VOID')->assertSee('ออกผิดคน');
        $this->post(route('void-manage.restore', ['contract-user', encrypt($contract->id)]), ['reason' => 'ใช้ต่อ'])->assertSessionHas('success');
        $this->assertNotNull(ContractUser::find($contract->id));
    }
}
