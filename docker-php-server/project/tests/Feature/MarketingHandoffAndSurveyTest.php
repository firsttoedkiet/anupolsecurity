<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientLocation;
use App\Models\PersonnelRequest;
use App\Models\SecurityEmploymentContract;
use App\Models\SiteSurveyInfo;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MarketingHandoffAndSurveyTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::where('type', 'owner')->first()
            ?? User::factory()->create([
                'type' => 'owner',
                'parent_id' => 0,
            ]);

        foreach ([
            'manage client',
            'create client',
            'manage security employment contract',
            'create security employment contract',
            'edit security employment contract',
            'manage site survey info',
            'create site survey info',
            'edit site survey info',
            'manage client user assignment',
            'create client user assignment',
            'edit client user assignment',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            if (!$this->owner->can($perm)) {
                $this->owner->givePermissionTo($perm);
            }
        }

        Role::firstOrCreate([
            'name' => 'client',
            'guard_name' => 'web',
            'parent_id' => $this->owner->id,
        ]);

        $this->actingAs($this->owner);
    }

    public function test_client_create_notifies_operations_and_hr(): void
    {
        $uniqueName = 'Handoff Client ' . Str::random(6);

        $response = $this->post(route('client.store'), [
            'name' => $uniqueName,
            'email' => '',
            'phone_number' => '0891112222',
            'address' => '101 Handoff Rd, Khon Kaen',
            'tax_id' => '0105558888888',
            'contract_start_date' => '2026-01-01',
            'contract_end_date' => '2026-12-31',
            'contract_status' => 'Runing',
        ]);

        $response->assertRedirect(route('client.index'));

        $user = User::where('name', $uniqueName)->latest('id')->first();
        $this->assertNotNull($user);
        $client = Client::where('user_id', $user->id)->first();
        $this->assertNotNull($client);

        $this->assertDatabaseHas('user_notifications', [
            'parent_id' => $this->owner->id,
            'role_name' => 'Operations',
            'type' => 'new_client_created',
            'related_type' => Client::class,
            'related_id' => $client->id,
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'parent_id' => $this->owner->id,
            'role_name' => 'HR',
            'type' => 'new_client_created',
            'related_type' => Client::class,
            'related_id' => $client->id,
        ]);
    }

    public function test_contract_confirm_and_open_site_creates_personnel_request_and_notifies_op_and_hr(): void
    {
        [$user, $client, $location] = $this->makeTestClientAndLocation('OpenSite');

        $contract = SecurityEmploymentContract::create([
            'parent_id' => $this->owner->id,
            'client_id' => $client->id,
            'employer_client_location_id' => $location->id,
            'contract_no' => 'OS-' . Str::random(6),
            'contract_date' => '2026-01-01',
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Khon Kaen',
            'contractor_rep_name' => 'Rep A',
            'employer_company_name' => $user->name,
            'employer_address' => $client->address,
            'employer_rep_name' => 'Boss OpenSite',
            'site_location_detail' => 'Site Open',
            'contract_start_date' => '2026-02-01',
            'contract_end_date' => '2027-01-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'status' => SecurityEmploymentContract::STATUS_DRAFT,
        ]);

        $contract->items()->create([
            'working_hours' => '07.00-19.00',
            'position' => 'Guard',
            'day_shift_count' => 2,
            'night_shift_count' => 2,
            'total_count' => 4,
            'price_per_person' => 16500,
            'price_per_month' => 66000,
            'sort_order' => 0,
        ]);

        $this->post(route('security-employment-contract.confirm-open-site', $contract->id))->assertSessionHas('error');
        $this->assertSame(SecurityEmploymentContract::STATUS_DRAFT, $contract->fresh()->status);

        $contract->forceFill(['executive_approval_status' => 'approved', 'customer_sign_status' => 'signed'])->save();
        $res = $this->post(route('security-employment-contract.confirm-open-site', $contract->id));
        $res->assertSessionHas('success');

        $contract->refresh();
        $this->assertSame(SecurityEmploymentContract::STATUS_PUBLISHED, $contract->status);

        $pr = PersonnelRequest::where('security_employment_contract_id', $contract->id)->first();
        $this->assertNotNull($pr);
        $this->assertSame($client->id, (int) $pr->client_id);
        $this->assertSame($location->id, (int) $pr->client_location_id);
        $this->assertSame(4, (int) $pr->qty_security_guard_male);
        $this->assertSame('07.00-19.00', $pr->shift_info);
        $this->assertEquals(16500.00, (float) $pr->wage_rate);

        $this->assertDatabaseHas('user_notifications', [
            'parent_id' => $this->owner->id,
            'role_name' => 'Operations',
            'type' => 'new_site_opened',
            'related_type' => SecurityEmploymentContract::class,
            'related_id' => $contract->id,
        ]);

        $this->assertDatabaseHas('user_notifications', [
            'parent_id' => $this->owner->id,
            'role_name' => 'HR',
            'type' => 'new_site_opened',
            'related_type' => SecurityEmploymentContract::class,
            'related_id' => $contract->id,
        ]);
    }

    public function test_op_mark_schedule_complete_updates_location_and_notifies_marketing(): void
    {
        [, , $location] = $this->makeTestClientAndLocation('OpSchedule');

        $res = $this->post(route('client-user-assignment.mark-schedule-complete', $location->id));
        $res->assertSessionHas('success');

        $location->refresh();
        $this->assertSame('op_scheduled', $location->handoff_status);
        $this->assertNotNull($location->op_scheduled_at);
        $this->assertSame($this->owner->id, (int) $location->op_scheduled_by);

        $this->assertDatabaseHas('user_notifications', [
            'parent_id' => $this->owner->id,
            'role_name' => 'Marketing',
            'type' => 'op_schedule_complete',
            'related_type' => ClientLocation::class,
            'related_id' => $location->id,
        ]);
    }

    public function test_site_survey_workflow_requested_to_scheduled_to_returned_notifies_marketing(): void
    {
        [, $client, $location] = $this->makeTestClientAndLocation('Survey');

        $survey = SiteSurveyInfo::create([
            'parent_id' => $this->owner->id,
            'client_id' => $client->id,
            'client_location_id' => $location->id,
            'survey_no' => 'SV-TEST-' . Str::random(5),
            'establishment_name' => 'Test Survey Factory',
            'status' => SiteSurveyInfo::STATUS_REQUESTED,
            'requested_by' => $this->owner->id,
        ]);

        // Step 1: requested -> scheduled
        $scheduleRes = $this->post(route('site-survey-info.accept-schedule', $survey->id), [
            'appointment_at' => '2026-12-25 10:00:00',
            'surveyor_name' => 'OP Officer',
        ]);
        $scheduleRes->assertSessionHas('success');

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_SCHEDULED, $survey->status);
        $this->assertNotNull($survey->appointment_at);
        $this->assertSame($this->owner->id, (int) $survey->assigned_to);

        $scheduledNotif = UserNotification::where('parent_id', $this->owner->id)
            ->where('role_name', 'Marketing')
            ->where('type', 'site_survey_scheduled')
            ->where('related_id', $survey->id)
            ->first();
        $this->assertNotNull($scheduledNotif);
        $this->assertStringContainsString('/site-survey-info/' . $survey->id, (string) $scheduledNotif->action_url);

        // Step 2: scheduled -> returned
        $resultRes = $this->post(route('site-survey-info.submit-result', $survey->id), [
            'guard_headcount' => 6,
            'shift_info' => 'Day 3 / Night 3',
            'equipment_notes' => 'Radios x6, Flashlights x6',
            'survey_result_notes' => 'Site ready for guard deployment',
        ]);
        $resultRes->assertSessionHas('success');

        $survey->refresh();
        $this->assertSame(SiteSurveyInfo::STATUS_RETURNED, $survey->status);
        $this->assertNotNull($survey->surveyed_at);
        $this->assertSame(6, (int) $survey->guard_headcount);
        $this->assertSame('Day 3 / Night 3', $survey->shift_info);
        $this->assertSame('Site ready for guard deployment', $survey->survey_result_notes);

        $returnedNotif = UserNotification::where('parent_id', $this->owner->id)
            ->where('role_name', 'Marketing')
            ->where('type', 'site_survey_returned')
            ->where('related_id', $survey->id)
            ->first();
        $this->assertNotNull($returnedNotif);
        $this->assertStringContainsString('/site-survey-info/' . $survey->id, (string) $returnedNotif->action_url);
    }

    public function test_handoff_index_page_loads(): void
    {
        $res = $this->get(route('marketing.handoff.index'));
        $res->assertOk();
    }

    /**
     * @return array{0: User, 1: Client, 2: ClientLocation}
     */
    private function makeTestClientAndLocation(string $prefix): array
    {
        $user = User::create([
            'name' => $prefix . ' Corp ' . Str::random(5),
            'email' => null,
            'phone_number' => '0800000099',
            'password' => Hash::make(Str::random(32)),
            'type' => 'client',
            'lang' => 'thai',
            'parent_id' => $this->owner->id,
        ]);

        $client = Client::create([
            'user_id' => $user->id,
            'client_id' => random_int(100000, 999999),
            'parent_id' => $this->owner->id,
            'address' => '123 Test Rd',
            'tax_id' => '0105551234567',
        ]);

        $location = ClientLocation::create([
            'client_id' => $client->id,
            'parent_id' => $this->owner->id,
            'site_name' => $prefix . ' Site',
            'location' => '123 Test Rd - ' . $prefix . ' Site',
        ]);

        return [$user, $client, $location];
    }
}
