<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Role;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** หน้าแก้ผู้ใช้ต้องมีสิทธิ์ 'edit user' และเลือกได้เฉพาะบทบาทของบริษัทตัวเอง */
class UserRoleAssignmentTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $employee;
    private Role $ownRole;
    private Role $newRole;
    private Role $foreignRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', ['manage user', 'show user', 'create user', 'edit user']);
        $other = $this->makeOwner('เจ้าของ ข');
        $this->ownRole = $this->role('ธุรการ', $this->owner);
        $this->newRole = $this->role('หัวหน้าธุรการ', $this->owner);
        $this->foreignRole = $this->role('บทบาทบริษัท ข', $other);
        $this->employee = $this->makeAccount('พนักงาน', 'ธุรการ', (int) $this->owner->id);
        $this->employee->assignRole($this->ownRole);
    }

    private function role(string $name, User $company): Role
    {
        $role = new Role();
        $role->forceFill(['name' => $name, 'guard_name' => 'web', 'parent_id' => $company->id])->save();

        return $role;
    }

    /** @return array<string, mixed> */
    private function form(int $roleId, string $email): array
    {
        return ['name' => 'ชื่อใหม่', 'email' => $email, 'password' => 'secret-1234', 'role' => $roleId, 'is_active' => 1];
    }

    public function test_edit_form_needs_edit_permission(): void
    {
        $viewer = $this->makeAccount('ผู้ดู', 'ธุรการ', (int) $this->owner->id);
        $this->allow($viewer, ['manage user', 'show user']);

        $this->actingAs($viewer)->from(route('users.index'))
            ->get(route('users.edit', encrypt($this->employee->id)))
            ->assertRedirect(route('users.index'))->assertSessionHas('error');

        $this->actingAs($this->owner)->get(route('users.edit', encrypt($this->employee->id)))
            ->assertOk()->assertSee('หัวหน้าธุรการ')->assertDontSee('บทบาทบริษัท ข');
    }

    public function test_update_accepts_own_company_role(): void
    {
        $this->actingAs($this->owner)
            ->put(route('users.update', encrypt($this->employee->id)), $this->form($this->newRole->id, $this->employee->email))
            ->assertSessionHas('success');

        $user = User::find($this->employee->id);
        $this->assertSame('หัวหน้าธุรการ', $user->type);
        $this->assertSame([$this->newRole->id], $user->roles->pluck('id')->all());
    }

    public function test_update_rejects_roles_outside_the_company(): void
    {
        $outside = [
            $this->foreignRole->id,
            Role::findByName('owner', 'web')->id,
            Role::findByName('super admin', 'web')->id,
            999999999,
        ];
        foreach ($outside as $roleId) {
            $this->actingAs($this->owner)
                ->put(route('users.update', encrypt($this->employee->id)), $this->form($roleId, $this->employee->email))
                ->assertRedirect()->assertSessionHas('error', __('Invalid or unknown role.'));

            $user = User::find($this->employee->id);
            $this->assertSame('พนักงาน', $user->name);
            $this->assertSame('ธุรการ', $user->type);
            $this->assertSame([$this->ownRole->id], $user->roles->pluck('id')->all());
        }
    }

    public function test_create_rejects_role_of_another_company(): void
    {
        $email = uniqid('new-') . '@example.test';
        $plan = Subscription::forceCreate(['title' => 'แผนทดสอบ', 'user_limit' => 0]);
        $this->owner->forceFill(['subscription' => $plan->id])->save();

        $this->actingAs($this->owner)
            ->post(route('users.store'), $this->form($this->foreignRole->id, $email))
            ->assertRedirect()->assertSessionHas('error', __('Invalid or unknown role.'));

        $this->assertFalse(User::where('email', $email)->exists());
    }

    /** USR-03: ไม่เลือกบทบาทต้องไม่ได้บทบาทแรกในรายการไปเอง */
    public function test_role_must_be_chosen_and_is_never_preselected(): void
    {
        $this->actingAs($this->owner);
        $this->assertStringContainsString('<option selected="selected" value="">', $this->get(route('users.create'))->assertOk()->getContent());

        $data = ['role' => ''] + $this->form($this->ownRole->id, 'no-role@example.test');
        $this->post(route('users.store'), $data)->assertSessionHas('error', __('Please select a role.'));
        $this->assertDatabaseMissing('users', ['email' => 'no-role@example.test']);
    }

    public function test_edit_form_does_not_swap_a_missing_role_for_the_first_one(): void
    {
        $this->employee->syncRoles([]);
        $this->actingAs($this->owner);

        $html = $this->get(route('users.edit', encrypt($this->employee->id)))->assertOk()->getContent();
        $this->assertStringContainsString('<option selected="selected" value="">', $html);
        $this->put(route('users.update', encrypt($this->employee->id)), ['role' => ''] + $this->form(0, $this->employee->email))
            ->assertSessionHas('error', __('Please select a role.'));
        $this->assertSame('ธุรการ', $this->employee->fresh()->type);
    }
}
