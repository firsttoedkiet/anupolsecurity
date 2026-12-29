<?php

namespace Tests\Feature;

use App\Models\GeneralSetting;
use App\Models\User;
use App\Support\TwoFaPolicy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** TOR SYS-02.8: ตำแหน่งที่บริษัทกำหนดต้องเปิดใช้ 2FA ก่อนใช้งาน และปิด (ว่าง) ได้ตลอด */
class TwoFaRequiredRoleTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    private int $parentId;

    protected function setUp(): void
    {
        parent::setUp();

        $ownerRole = \Spatie\Permission\Models\Role::findByName('owner', 'web');
        $ownerRole->givePermissionTo(
            \Spatie\Permission\Models\Permission::firstOrCreate([
                'name' => 'manage general settings page',
                'guard_name' => 'web',
            ])
        );
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->owner = User::find(1);
        $this->owner->forceFill(['twofa_secret' => null, 'is_active' => 1])->save();
        $this->parentId = (int) $this->owner->id;
    }

    private function saveRequiredRoles(array $roles): void
    {
        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['twofa_required_roles' => $roles])
            ->assertRedirect(route('general-settings.index'));
        $this->app[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    private function makeUser(?string $roleName = null, bool $withSecret = false): User
    {
        $user = User::forceCreate([
            'name' => 'Staff ' . uniqid(),
            'email' => 'staff-' . uniqid() . '@example.test',
            'password' => bcrypt('secret-not-used'),
            'type' => 'staff',
            'parent_id' => $this->parentId,
            'lang' => 'english',
            'is_active' => 1,
            'email_verified_at' => now(),
            'twofa_secret' => $withSecret ? 'JBSWY3DPEHPK3PXP' : null,
        ]);

        if ($roleName !== null) {
            \Spatie\Permission\Models\Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $user->assignRole($roleName);
        }

        return $user->fresh();
    }

    public function test_no_enforcement_by_default(): void
    {
        $this->assertSame([], TwoFaPolicy::roles($this->parentId));

        $this->actingAs($this->owner)
            ->get(route('general-settings.index'))
            ->assertOk();
    }

    public function test_admin_can_save_required_roles_from_the_screen(): void
    {
        $this->saveRequiredRoles(['owner', '  finance  ', '', 'owner']);

        $this->assertSame(['owner', 'finance'], TwoFaPolicy::roles($this->parentId));
        $stored = GeneralSetting::query()
            ->where('parent_id', $this->parentId)
            ->value('twofa_required_roles');
        $this->assertSame(json_encode(['owner', 'finance'], JSON_UNESCAPED_UNICODE), $stored);
    }

    public function test_user_with_required_role_without_secret_is_sent_to_settings(): void
    {
        $this->saveRequiredRoles(['finance']);

        $financeUser = $this->makeUser('finance');
        $this->actingAs($financeUser)
            ->get(route('general-settings.index'))
            ->assertRedirect(route('setting.index'))
            ->assertSessionHas('error', __('ความปลอดภัย: ตำแหน่งของคุณต้องเปิดใช้ 2FA — กรุณาตั้งค่าที่หน้าตั้งค่าก่อนใช้งาน'));

        // ผู้ใช้ที่ไม่มีตำแหน่งนี้ยังใช้งานได้ตามปกติ
        $this->actingAs($this->owner)
            ->get(route('general-settings.index'))
            ->assertOk();
    }

    public function test_required_role_user_can_open_the_enrollment_page(): void
    {
        $this->saveRequiredRoles(['finance']);

        $this->actingAs($this->makeUser('finance'))
            ->get(route('setting.index'))
            ->assertOk()
            ->assertSee('2 Factors Authentication');
    }

    public function test_required_role_user_with_secret_goes_to_otp_instead_of_settings(): void
    {
        $this->saveRequiredRoles(['finance']);

        $financeUser = $this->makeUser('finance', true);
        $this->actingAs($financeUser)
            ->get(route('general-settings.index'))
            ->assertRedirect(route('otp.show'));
    }

    public function test_clearing_all_roles_removes_enforcement(): void
    {
        $this->saveRequiredRoles(['finance']);
        $this->assertSame(['finance'], TwoFaPolicy::roles($this->parentId));

        // ฟอร์มส่ง hidden empty value มาด้วยเมื่อไม่ติ๊กเลย
        $this->saveRequiredRoles(['']);

        $this->assertSame([], TwoFaPolicy::roles($this->parentId));
        $this->assertNull(
            GeneralSetting::query()->where('parent_id', $this->parentId)->value('twofa_required_roles')
        );

        $this->actingAs($this->makeUser('finance'))
            ->get(route('home'))
            ->assertOk();
    }

    public function test_raw_json_column_cannot_be_set_directly_from_the_form(): void
    {
        $this->saveRequiredRoles(['finance']);
        $before = GeneralSetting::query()
            ->where('parent_id', $this->parentId)
            ->value('twofa_required_roles');

        $this->actingAs($this->owner)
            ->post(route('general-settings.store'), ['twofa_required_roles' => '["owner"]'])
            ->assertRedirect(route('general-settings.index'));

        $after = GeneralSetting::query()
            ->where('parent_id', $this->parentId)
            ->value('twofa_required_roles');
        $this->assertSame($before, $after);
        $this->assertSame(['finance'], TwoFaPolicy::roles($this->parentId));
    }

    public function test_corrupt_json_means_no_enforcement(): void
    {
        GeneralSetting::query()->updateOrCreate(
            ['parent_id' => $this->parentId],
            ['twofa_required_roles' => '{this-is-not-json']
        );

        $this->assertSame([], TwoFaPolicy::roles($this->parentId));
        $this->actingAs($this->owner)
            ->get(route('general-settings.index'))
            ->assertOk();
    }
}
