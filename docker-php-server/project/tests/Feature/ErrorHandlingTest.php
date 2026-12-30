<?php

namespace Tests\Feature;

use App\Models\AuthPage;
use App\Models\DailyIncidentReport;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** หน้าและลิงก์ที่เคยขึ้น error 500 ระหว่างตรวจความพร้อมก่อนส่งลูกค้ารีวิว */
class ErrorHandlingTest extends TestCase
{
    use DatabaseTransactions;

    private function owner(): User
    {
        return User::where('type', 'owner')->where('parent_id', 1)->firstOrFail();
    }

    public function test_installer_updater_is_closed_to_everyone(): void
    {
        $this->assertFalse(filter_var(config('installer.updaterEnabled'), FILTER_VALIDATE_BOOLEAN));
        foreach (['update', 'update/overview', 'update/database', 'update/final'] as $uri) {
            $this->get($uri)->assertNotFound();
            $this->actingAs($this->owner())->get($uri)->assertNotFound();
            auth()->logout();
        }
    }

    public function test_broken_document_link_is_not_found_with_a_thai_page(): void
    {
        config(['app.debug' => false]);
        $this->actingAs($this->owner());
        $this->get(route('quotation.document', '97'))->assertNotFound()
            ->assertSee('ไม่พบหน้าที่ต้องการ')->assertDontSee('DecryptException');
        $this->get('/no-such-page')->assertNotFound()->assertSee('ไม่พบหน้าที่ต้องการ');
    }

    public function test_heavy_exports_ask_for_a_period_first(): void
    {
        $this->actingAs($this->owner());
        foreach (['attendance.export-excel', 'payroll.export-excel', 'social-security.export'] as $route) {
            $this->from(route('dashboard'))->get(route($route))->assertRedirect(route('dashboard'));
            $this->assertStringContainsString('กรุณาเลือก', (string) session('error'), $route);
        }
        $this->get(route('payroll.export-excel', ['salary_month' => '2026-12']))->assertOk();
        $this->get(route('attendance.export-excel', ['date_from' => '2026-12-01', 'date_to' => '2026-12-31']))->assertOk();
        $this->get(route('social-security.export', ['year' => 2026]))->assertOk();
    }

    public function test_invoice_of_a_deleted_client_can_still_be_edited(): void
    {
        $owner = $this->owner();
        $invoice = Invoice::forceCreate([
            'invoice_prefix_id' => 9100, 'client_id' => 999999999,
            'invoice_date' => '2026-12-01', 'due_date' => '2026-12-31', 'parent_id' => $owner->id,
        ]);

        $this->actingAs($owner)->get(route('invoice.edit', encrypt($invoice->id)))->assertOk();
    }

    public function test_incident_report_without_a_guard_can_still_be_edited(): void
    {
        $owner = $this->owner();
        $report = DailyIncidentReport::forceCreate(['parent_id' => $owner->id, 'guard_id' => null, 'report_date' => '2026-12-01']);

        $this->actingAs($owner)->get(route('daily-incident-report.edit', encrypt($report->id)))->assertOk();
    }

    public function test_auth_page_opens_and_saves_without_an_existing_record(): void
    {
        $owner = $this->owner();
        \Spatie\Permission\Models\Permission::findOrCreate('manage auth page', 'web');
        $owner->givePermissionTo('manage auth page');
        AuthPage::where('parent_id', $owner->id)->delete();

        $this->actingAs($owner)->get(route('authPage.index'))->assertOk();
        $page = AuthPage::where('parent_id', $owner->id)->firstOrFail();
        $this->put(route('authPage.update', encrypt($page->id)), ['title' => ['หัวข้อ'], 'description' => ['รายละเอียด'], 'section' => '1'])
            ->assertRedirect(route('authPage.index'));
        $this->get(route('authPage.index'))->assertOk()->assertSee('หัวข้อ');
    }
}
