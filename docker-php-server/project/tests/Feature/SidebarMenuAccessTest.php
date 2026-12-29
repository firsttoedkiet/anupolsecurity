<?php

namespace Tests\Feature;

use App\Models\ApprovalDelegate;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * หน้าที่ผู้ใช้เปิดได้ต้องมีทางเข้าในเมนู: จัดการรายการที่ถูกยกเลิก และกล่องรออนุมัติของผู้รับมอบสิทธิ์
 */
class SidebarMenuAccessTest extends TestCase
{
    use DatabaseTransactions;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->user('owner', 0);
    }

    private function user(string $type, ?int $parentId = null, array $permissions = []): User
    {
        $user = User::forceCreate([
            'name' => 'Menu ' . $type,
            'email' => uniqid('menu-') . '@example.test',
            'password' => '!',
            'type' => $type,
            'lang' => 'thai',
            'parent_id' => $parentId ?? $this->owner->id,
            'is_active' => 1,
            'email_verified_at' => now(),
        ]);
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }

        return $user;
    }

    private function menu(User $user): string
    {
        $this->actingAs($user);

        return view('admin.menu')->render();
    }

    private function delegateTo(User $user, array $attributes = []): void
    {
        ApprovalDelegate::create($attributes + [
            'parent_id' => $this->owner->id,
            'from_user_id' => $this->owner->id,
            'to_user_id' => $user->id,
            'modules' => ['expense'],
        ]);
    }

    private function inboxLink(): string
    {
        return 'href="' . route('approval-inbox.index') . '"';
    }

    private function voidLink(): string
    {
        return 'href="' . route('void-manage.index') . '"';
    }

    public function test_void_manage_link_matches_who_can_open_the_page(): void
    {
        // สิทธิ์ลบใบเสนอราคาอย่างเดียว ไม่มีสิทธิ์อื่นในหมวดจัดการธุรกิจ
        $allowed = $this->user('staff', null, ['delete quotation']);
        $this->assertStringContainsString($this->voidLink(), $this->menu($allowed));
        $this->actingAs($allowed)->get(route('void-manage.index'))->assertOk();
    }

    public function test_void_manage_link_is_hidden_from_users_who_would_get_403(): void
    {
        $denied = $this->user('staff');
        $this->assertStringNotContainsString($this->voidLink(), $this->menu($denied));
        $this->actingAs($denied)->get(route('void-manage.index'))->assertForbidden();
    }

    public function test_active_delegate_without_own_permissions_sees_the_inbox(): void
    {
        $delegate = $this->user('staff');
        $this->assertStringNotContainsString($this->inboxLink(), $this->menu($delegate));

        $this->delegateTo($delegate);

        $this->assertStringContainsString($this->inboxLink(), $this->menu($delegate));
        $this->actingAs($delegate)->get(route('approval-inbox.index'))->assertOk();
    }

    public function test_expired_future_or_other_tenant_delegation_does_not_show_the_inbox(): void
    {
        $delegate = $this->user('staff');
        $this->delegateTo($delegate, ['ends_at' => now()->subDay()]);
        $this->delegateTo($delegate, ['starts_at' => now()->addDay()]);
        $this->delegateTo($delegate, ['parent_id' => $this->user('owner', 0)->id]);

        $this->assertStringNotContainsString($this->inboxLink(), $this->menu($delegate));
    }
}
