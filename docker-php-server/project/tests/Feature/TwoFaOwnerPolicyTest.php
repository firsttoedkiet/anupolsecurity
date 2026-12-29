<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\TwoFaPolicy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PragmaRX\Google2FAQRCode\Google2FA;
use Spatie\Permission\Models\Role;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/**
 * SYS-02.8: เจ้าของบริษัทต้องถูกบังคับ 2FA ตามที่ตั้งไว้เหมือนพนักงาน
 * ใช้เจ้าของที่ parent_id ชี้ไปที่ผู้ดูแลแพลตฟอร์ม และบทบาท owner อยู่ใต้ผู้ดูแลแพลตฟอร์ม เหมือนข้อมูลจริง
 */
class TwoFaOwnerPolicyTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findByName('owner', 'web')->forceFill(['parent_id' => 1])->save();
        $this->owner = $this->makeOwner('เจ้าของ ก', ['manage general settings page']);
    }

    private function requireOwner2fa(): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['twofa_required_roles' => ['', 'owner']])
            ->assertRedirect(route('general-settings.index'));
    }

    public function test_owner_role_can_be_chosen_on_the_screen(): void
    {
        $this->actingAs($this->owner)->get(route('general-settings.index'))
            ->assertOk()
            ->assertSee('name="twofa_required_roles[]"' . "\n" . str_repeat(' ', 40) . 'value="owner"', false);
    }

    public function test_required_owner_is_sent_to_settings_and_can_enroll(): void
    {
        $this->requireOwner2fa();

        $this->assertTrue(TwoFaPolicy::requires($this->owner));
        $this->get(route('home'))->assertRedirect(route('setting.index'))->assertSessionHas('error');
        $this->get(route('general-settings.index'))->assertRedirect(route('setting.index'));
        $this->get(route('setting.index'))->assertOk()->assertSee(route('setting.twofa.enable'));
    }

    /** รูปที่หาไม่เจอถูกส่งต่อมาหน้าตั้งค่า จึงโหลดหน้านี้ซ้ำหลัง QR แสดงแล้ว รหัสจาก QR เดิมต้องยังใช้ได้ */
    public function test_shown_qr_still_works_after_the_page_loads_again(): void
    {
        $this->requireOwner2fa();
        $this->get(route('setting.index'))->assertOk();
        $shown = session('2fa_secret');
        $this->get(route('setting.index'))->assertOk();

        $this->post(route('setting.twofa.enable'), ['otp' => (new Google2FA())->getCurrentOtp($shown)])
            ->assertSessionHasNoErrors()->assertSessionHas('success')->assertSessionMissing('2fa_secret');

        $this->assertSame($shown, $this->owner->fresh()->twofa_secret);
        $this->get(route('general-settings.index'))->assertOk();
    }

    public function test_owner_with_2fa_goes_to_otp(): void
    {
        $this->requireOwner2fa();
        $this->owner->forceFill(['twofa_secret' => 'JBSWY3DPEHPK3PXP'])->save();

        $this->actingAs($this->owner->fresh())->get(route('general-settings.index'))->assertRedirect(route('otp.show'));
    }

    public function test_setting_of_one_company_does_not_reach_another_owner(): void
    {
        $this->requireOwner2fa();
        $other = $this->makeOwner('เจ้าของ ข', ['manage general settings page']);

        $this->actingAs($other)->get(route('general-settings.index'))->assertOk();
        $this->assertFalse(TwoFaPolicy::requires($other));
    }
}
