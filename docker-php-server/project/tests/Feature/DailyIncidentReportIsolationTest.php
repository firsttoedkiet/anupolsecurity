<?php

namespace Tests\Feature;

use App\Models\DailyIncidentReport;
use App\Models\Guard;
use App\Models\GuardType;
use App\Models\Scheduling;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** รายงานเหตุการณ์ประจำวันต้องดึงหรืออ้างถึง รปภ. ของอีกบริษัทไม่ได้ แม้เดาเลข id ถูก */
class DailyIncidentReportIsolationTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $own;
    private User $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', [
            'manage daily incident report', 'create daily incident report', 'edit daily incident report',
        ]);
        $this->own = $this->guardOf($this->owner, 'หัวหน้าชุด ก', 'ลูกค้า ก');
        $this->foreign = $this->guardOf($this->makeOwner('เจ้าของ ข'), 'หัวหน้าชุด ข', 'ลูกค้า ข');
        $this->actingAs($this->owner);
    }

    private function guardOf(User $company, string $position, string $clientName): User
    {
        $user = $this->makeAccount('รปภ. ' . $company->name, 'security guard', (int) $company->id);
        $type = GuardType::forceCreate(['name' => $position, 'parent_id' => $company->id]);
        Guard::forceCreate(['user_id' => $user->id, 'parent_id' => $company->id, 'guard_id' => 1, 'guard_type' => $type->id]);
        Scheduling::forceCreate([
            'guard_id' => $user->id, 'client' => $this->makeClient($company, $clientName)->id, 'parent_id' => $company->id,
            'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);

        return $user;
    }

    /** @return array<string, mixed> */
    private function form(int $guardId): array
    {
        return [
            'guard_id' => $guardId, 'report_date' => '2026-12-29', 'unit_name' => 'หน่วยงาน', 'reporter_name' => 'ผู้รายงาน',
            'duty_start_time' => '08:00', 'duty_end_time' => '20:00',
        ];
    }

    public function test_guard_details_are_returned_only_for_own_guards(): void
    {
        $this->getJson(route('daily-incident-report.guard-details', $this->own->id))
            ->assertOk()->assertExactJson(['unit_name' => 'ลูกค้า ก', 'position' => 'หัวหน้าชุด ก']);
        $this->getJson(route('daily-incident-report.guard-details', $this->foreign->id))
            ->assertOk()->assertExactJson(['unit_name' => '', 'position' => '']);
    }

    public function test_report_cannot_be_saved_for_a_foreign_guard(): void
    {
        $this->post(route('daily-incident-report.store'), $this->form($this->foreign->id))
            ->assertSessionHas('error', __('Guard not found.'));
        $this->assertSame(0, DailyIncidentReport::where('parent_id', $this->owner->id)->count());

        $this->post(route('daily-incident-report.store'), $this->form($this->own->id))->assertSessionHas('success');
        $report = DailyIncidentReport::where('parent_id', $this->owner->id)->sole();

        $this->put(route('daily-incident-report.update', encrypt($report->id)), $this->form($this->foreign->id))
            ->assertSessionHas('error', __('Guard not found.'));
        $this->assertSame($this->own->id, (int) $report->fresh()->guard_id);
        $this->put(route('daily-incident-report.update', encrypt($report->id)), $this->form($this->own->id))
            ->assertSessionHas('success');
    }
}
