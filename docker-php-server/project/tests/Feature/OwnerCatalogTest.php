<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\User;
use App\Support\AccountTypeCatalog;
use App\Support\DocumentTypeCatalog;
use App\Support\LeadChannelCatalog;
use App\Support\LeaveTypeCatalog;
use App\Support\PaymentMethodCatalog;
use App\Support\PlaceTypeCatalog;
use App\Support\ThaiBankCatalog;
use App\Support\WorkScheduleCatalog;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** SET-22/25/31/37/40/43: เจ้าของบริษัทต้องเห็นรายการที่ตัวเองตั้งไว้ เหมือนที่พนักงานเห็น */
class OwnerCatalogTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ', ['edit expense', 'manage expense']);
        $row = [['value' => 'custom', 'label' => 'รายการของบริษัท']];
        $this->setCatalogs((int) $this->owner->id, [
            'leave_types' => $row, 'document_types' => $row, 'account_types' => $row, 'payment_methods' => $row,
            'lead_channels' => $row, 'place_types' => ['รายการของบริษัท'], 'banks' => ['รายการของบริษัท'],
            'work_days' => ['รายการของบริษัท'], 'work_hours' => ['รายการของบริษัท'],
        ]);
    }

    /** @return array<string, string> */
    private function lists(): array
    {
        return array_map(static fn (array $list): string => implode('|', $list), [
            'leave' => LeaveTypeCatalog::options(), 'document' => DocumentTypeCatalog::options(),
            'account' => AccountTypeCatalog::options(), 'payment' => PaymentMethodCatalog::options(),
            'lead' => LeadChannelCatalog::options(), 'place' => PlaceTypeCatalog::options(),
            'bank' => ThaiBankCatalog::options(), 'days' => WorkScheduleCatalog::days(), 'hours' => WorkScheduleCatalog::hours(),
        ]);
    }

    public function test_owner_second_owner_and_employee_see_the_same_company_lists(): void
    {
        $second = $this->makeOwner('เจ้าของร่วม');
        $second->forceFill(['tenant_root_user_id' => $this->owner->id])->save();
        $employee = $this->makeAccount('พนักงาน', 'employee', (int) $this->owner->id);

        foreach ([$employee, $this->owner, $second] as $user) {
            $this->actingAs($user);
            foreach ($this->lists() as $name => $list) {
                $this->assertStringContainsString('รายการของบริษัท', $list, "{$user->name}: {$name}");
            }
        }
    }

    public function test_another_owner_keeps_the_defaults(): void
    {
        $this->actingAs($this->makeOwner('บริษัทอื่น'));

        $this->assertSame(LeaveTypeCatalog::DEFAULTS, LeaveTypeCatalog::options());
    }

    public function test_old_expense_keeps_its_removed_type_when_edited(): void
    {
        $expense = Expense::forceCreate([
            'title' => 'รายการเก่า', 'account_type' => 'removed_type', 'amount' => 100, 'date' => '2026-12-01',
            'parent_id' => $this->owner->id,
        ]);
        $this->actingAs($this->owner);

        $this->get(route('expense.edit', encrypt($expense->id)))->assertOk()
            ->assertSee('<option value="removed_type" selected="selected">', false);

        $data = ['title' => 'แก้ชื่อ', 'date' => '2026-12-01', 'amount' => 100];
        $this->put(route('expense.update', encrypt($expense->id)), $data + ['account_type' => 'removed_type'])->assertSessionMissing('error');
        $this->assertSame(['แก้ชื่อ', 'removed_type'], [$expense->fresh()->title, $expense->fresh()->account_type]);

        $this->put(route('expense.update', encrypt($expense->id)), $data + ['account_type' => 'never_existed'])->assertSessionHas('error');
        $this->assertArrayNotHasKey('removed_type', AccountTypeCatalog::options());
    }
}
