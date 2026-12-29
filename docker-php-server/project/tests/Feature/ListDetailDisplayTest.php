<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\UsageHistory;
use App\Support\DocumentCenterRegistry;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** VOID-02, LOG-02, LOG-03, UX-02, UX-11: เวลา ตัวกรอง คำแนะนำ และปี พ.ศ. บนหน้ารายการ */
class ListDetailDisplayTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_voided_list_shows_when_the_item_was_voided(): void
    {
        $owner = $this->makeOwner('เจ้าของ ก', ['manage expense', 'delete expense']);
        $expense = Expense::forceCreate(['title' => 'ค่าทดสอบยกเลิก', 'amount' => 10, 'date' => '2026-12-01', 'parent_id' => $owner->id]);
        $this->actingAs($owner);
        Carbon::setTestNow('2026-12-29 14:35:00');
        $expense->void('บันทึกซ้ำ', (int) $owner->id);

        $html = $this->get(route('void-manage.index', ['module' => 'expense']))->assertOk()->assertSee('ค่าทดสอบยกเลิก')->getContent();
        $this->assertSame(2, substr_count($html, '29/12/2569 14:35'), 'วันที่ยกเลิกและประวัติต้องมีเวลา');
    }

    public function test_usage_history_shows_time_and_filters_downloads(): void
    {
        $admin = $this->makeAccount('ผู้ดูแล', 'super admin', 0);
        foreach (['download' => 'ดาวน์โหลดไฟล์ทดสอบ', 'view' => 'เปิดดูทดสอบ'] as $action => $description) {
            UsageHistory::forceCreate(['user_id' => $admin->id, 'parent_id' => $admin->id, 'action' => $action, 'module' => 'documents',
                'description' => $description, 'created_at' => '2026-12-29 09:07:00', 'updated_at' => '2026-12-29 09:07:00']);
        }
        $this->actingAs($admin);

        $this->get(route('logged.history', ['search' => 'ทดสอบ']))->assertOk()->assertSee('29/12/2569 09:07')
            ->assertSee('<option value="download"', false)->assertSee('เปิดดูทดสอบ');
        $this->get(route('logged.history', ['action' => 'download', 'search' => 'ทดสอบ']))->assertOk()
            ->assertSee('ดาวน์โหลดไฟล์ทดสอบ')->assertDontSee('เปิดดูทดสอบ');
    }

    public function test_leave_form_has_its_own_help_banner(): void
    {
        $owner = $this->makeOwner('เจ้าของ ก', ['manage leave', 'create leave']);
        $this->actingAs($owner);

        $form = $this->get(route('leave.create'))->assertOk()->assertSee('การยื่นใบลา')->getContent();
        $this->assertStringContainsString('id="contextual-help-leave-form"', $form);
        $this->assertStringContainsString('d-print-none', $form);
        // ฟอร์มเปิดซ้อนบนหน้ารายการลา id ต้องไม่ชนกัน
        $this->assertStringNotContainsString('id="contextual-help-body"', $form);
        $this->get(route('leave.index'))->assertOk()->assertSee('id="contextual-help-body"', false);
    }

    public function test_withdrawal_period_in_the_document_centre_is_in_buddhist_years(): void
    {
        $record = (object) ['id' => 7, 'start_date' => Carbon::parse('2026-12-31'), 'end_date' => Carbon::parse('2027-01-02'), 'tier' => null];
        $this->assertSame('WD-7 · 31/12/2569–02/01/2570', DocumentCenterRegistry::recordLabel('withdraw_money', $record));

        $record->start_date = $record->end_date = null;
        $this->assertSame('WD-7', DocumentCenterRegistry::recordLabel('withdraw_money', $record));
    }

    public function test_buddhist_date_keeps_the_leap_day(): void
    {
        $this->assertSame('29/02/2571', btDate('2028-02-29'));
        $this->assertSame('31/12/2569 23:59', btDate('2026-12-31 23:59:00', 'd/m/Y H:i'));
        $this->assertSame('01/01/70', btDate(Carbon::parse('2027-01-01'), 'd/m/y'));
        $this->assertSame('', btDate(null));
    }
}
