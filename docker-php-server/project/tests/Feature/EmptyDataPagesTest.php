<?php

namespace Tests\Feature;

use App\Models\JobApplication;
use App\Models\User;
use App\Support\TwoFaPolicy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** หน้าที่เคยล้มเมื่อข้อมูลไม่ครบ และการค้นข้อมูลที่เข้ารหัส */
class EmptyDataPagesTest extends TestCase
{
    use CompanyFixtures, DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeAccount('เจ้าของทดสอบ', 'owner', 1);
        $this->owner->assignRole('owner');
    }

    public function test_client_site_returns_an_empty_list_without_a_client(): void
    {
        foreach (['/client-site', '/client-site?client_id=999999999'] as $url) {
            $this->actingAs($this->owner)->getJson($url)->assertOk()->assertJsonStructure(['location_option']);
        }
    }

    public function test_logged_history_follows_the_menu_rule_without_a_subscription(): void
    {
        $this->allow($this->owner, ['manage logged history']);
        $this->owner->forceFill(['subscription' => null])->save();

        foreach (['off' => 200, 'on' => 302] as $feature => $status) {
            DB::table('settings')->updateOrInsert(['name' => 'pricing_feature', 'parent_id' => 1], ['value' => $feature]);
            $this->actingAs($this->owner->fresh())->get('/logged/history')->assertStatus($status);
        }
    }

    public function test_rehire_check_finds_an_encrypted_id_card(): void
    {
        $this->allow($this->owner, ['manage job application', 'create job application']);
        $this->actingAs($this->owner)->post('/job-application', [
            'first_name' => 'QA', 'last_name' => 'Applicant', 'email' => uniqid() . '@example.test', 'position' => 'Guard',
            'phone_number' => '0000000000', 'id_card_number' => '0000000000000', 'application_date' => '2026-12-25',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $job = JobApplication::where('parent_id', $this->owner->id)->sole();
        $this->assertNotSame('0000000000000', $job->getRawOriginal('id_card_number'));
        $job->forceFill(['status' => 'accepted', 'rehire_review' => 'blacklist'])->save();

        $this->actingAs($this->owner)->postJson('/rehire/check', ['number' => '0000000000000'])
            ->assertOk()->assertJsonPath('labels.1', 'บัญชีดำ');
        $this->postJson('/rehire/check', ['number' => '1111111111111'])->assertOk()->assertJsonCount(0, 'labels');
    }

    public function test_two_factor_policy_ignores_letter_case(): void
    {
        $staff = $this->makeAccount('การเงินทดสอบ', 'staff', (int) $this->owner->id);
        $staff->assignRole(Role::where('guard_name', 'web')->whereRaw('LOWER(name) = ?', ['finance'])->firstOrFail());
        DB::table('general_settings')->insert(['parent_id' => $this->owner->id, 'twofa_required_roles' => '["FINANCE"]']);

        $this->assertTrue(TwoFaPolicy::requires($staff->fresh(), (int) $this->owner->id));
        $this->assertFalse(TwoFaPolicy::requires($this->owner, (int) $this->owner->id));
    }
}
