<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** OPS-07: บัญชีของบริษัทหนึ่งต้องเปิด แก้ หรือยกเลิกบัญชีของอีกบริษัทไม่ได้ แม้มีลิงก์ที่เข้ารหัสของรายการนั้น */
class CompanyAccountIsolationTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', [
            'manage user', 'show user', 'edit user', 'show client', 'edit client', 'create client', 'delete client',
            'show guard', 'edit guard', 'delete guard',
        ]);
        $this->other = $this->makeOwner('เจ้าของ ข');
    }

    /** @return array<string, array{string, string}> */
    public function accountPages(): array
    {
        return [
            'ผู้ใช้' => ['users', 'employee'],
            'ลูกค้า' => ['client', 'client'],
            'รปภ.' => ['guard', 'security guard'],
        ];
    }

    private function account(User $company, string $type): User
    {
        return $type === 'client'
            ? $this->makeClient($company, 'บัญชีทดสอบ')
            : $this->makeAccount('บัญชีทดสอบ', $type, (int) $company->id);
    }

    /** @dataProvider accountPages */
    public function test_cannot_open_accounts_of_another_company(string $route, string $type): void
    {
        $foreign = $this->account($this->other, $type);

        $this->actingAs($this->owner);
        $this->get(route("{$route}.show", encrypt($foreign->id)))->assertNotFound();
        $this->get(route("{$route}.edit", encrypt($foreign->id)))->assertNotFound();
    }

    public function test_own_accounts_still_open(): void
    {
        $user = $this->account($this->owner, 'employee');
        $user->assignRole('Marketing');
        $client = $this->account($this->owner, 'client');

        $this->actingAs($this->owner);
        $this->get(route('users.show', encrypt($user->id)))->assertOk();
        $this->get(route('users.edit', encrypt($user->id)))->assertOk();
        $this->get(route('client.show', encrypt($client->id)))->assertOk();
        $this->get(route('client.edit', encrypt($client->id)))->assertOk();
    }

    public function test_cannot_update_accounts_of_another_company(): void
    {
        $user = $this->account($this->other, 'employee');
        $client = $this->account($this->other, 'client');
        $guard = $this->account($this->other, 'security guard');
        $role = \Spatie\Permission\Models\Role::findByName('Marketing', 'web');

        $this->actingAs($this->owner);
        $this->put(route('users.update', encrypt($user->id)), [
            'name' => 'ถูกแก้', 'email' => $user->email, 'role' => $role->id,
        ])->assertNotFound();
        $this->put(route('client.update', encrypt($client->id)), [
            'name' => 'ถูกแก้', 'phone_number' => '1', 'address' => 'x',
            'contract_start_date' => '2026-01-01', 'contract_end_date' => '2026-12-31',
        ])->assertNotFound();
        $this->put(route('guard.update', encrypt($guard->id)), ['first_name' => 'ถูกแก้'])->assertNotFound();

        foreach ([$user, $client, $guard] as $account) {
            $this->assertSame('บัญชีทดสอบ', $account->fresh()->name);
        }
    }

    public function test_cannot_deactivate_client_or_guard_of_another_company(): void
    {
        $client = $this->account($this->other, 'client');
        $guard = $this->account($this->other, 'security guard');

        $this->actingAs($this->owner);
        $this->delete(route('client.destroy', encrypt($client->id)), ['reason' => 'ลอง'])->assertRedirect();
        $this->delete(route('guard.destroy', encrypt($guard->id)), ['reason' => 'ลอง'])->assertRedirect();

        $this->assertSame(1, (int) $client->fresh()->is_active);
        $this->assertSame(1, (int) $guard->fresh()->is_active);
    }

    public function test_super_admin_still_opens_any_company(): void
    {
        $admin = $this->makeAccount('ผู้ดูแลแพลตฟอร์ม', 'super admin', 0);
        $this->allow($admin, ['manage user', 'show user']);

        $this->actingAs($admin)->get(route('users.show', encrypt($this->other->id)))->assertOk();
    }
}
