<?php

namespace Tests\Feature;

use App\Models\ApprovalDelegate;
use App\Models\ApprovalMatrixRule;
use App\Models\Expense;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * กล่องรออนุมัติต้องใช้ได้กับผู้ใช้ทั่วไป ไม่ใช่เฉพาะ owner ซึ่งข้ามการตรวจสิทธิ์รายโมดูล
 */
class ApprovalInboxAuthorityTest extends TestCase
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
            'name' => 'Approval ' . $type,
            'email' => uniqid('approval-') . '@example.test',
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

    private function expense(): Expense
    {
        return Expense::forceCreate([
            'title' => 'Approval test',
            'amount' => 500,
            'date' => now()->toDateString(),
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
            'approval_status' => 'pending',
        ]);
    }

    /** @return list<int> */
    private function pendingIds(User $user): array
    {
        return array_column(ApprovalService::pendingItems($user, (int) $this->owner->id), 'record_id');
    }

    public function test_every_module_config_names_itself(): void
    {
        foreach (ApprovalService::modules() as $key => $config) {
            $this->assertSame($key, $config['module']);
        }
    }

    public function test_staff_can_open_the_inbox_and_see_only_what_they_may_approve(): void
    {
        $expense = $this->expense();
        $approver = $this->user('staff', null, ['approve expense']);
        $other = $this->user('staff');

        $this->actingAs($approver)->get(route('approval-inbox.index'))->assertOk();
        $this->actingAs($other)->get(route('approval-inbox.index'))->assertOk();
        $this->assertSame([$expense->id], $this->pendingIds($approver));
        $this->assertSame([], $this->pendingIds($other));
    }

    public function test_staff_decision_requires_authority(): void
    {
        $expense = $this->expense();
        $url = route('approval-inbox.decide', ['module' => 'expense', 'id' => encrypt($expense->id)]);

        $this->actingAs($this->user('staff'))->post($url, ['action' => 'approve'])->assertSessionHas('error');
        $this->assertSame('pending', $expense->fresh()->approval_status);

        $approver = $this->user('staff', null, ['approve expense']);
        $this->actingAs($approver)->post($url, ['action' => 'approve'])->assertSessionHas('success');
        $this->assertSame('approved', $expense->fresh()->approval_status);
        $this->assertDatabaseHas('approval_decisions', [
            'module' => 'expense', 'record_id' => $expense->id, 'action' => 'approved', 'decided_by' => $approver->id,
        ]);
    }

    public function test_matrix_rule_and_delegation_apply_to_the_right_module(): void
    {
        $expense = $this->expense();
        $approver = $this->user('staff', null, ['approve expense']);
        $delegate = $this->user('staff');
        $delegation = ApprovalDelegate::create([
            'parent_id' => $this->owner->id, 'from_user_id' => $approver->id,
            'to_user_id' => $delegate->id, 'modules' => ['leave'],
        ]);
        $this->assertSame([], $this->pendingIds($delegate));
        $delegation->update(['modules' => ['expense']]);
        $this->assertSame([$expense->id], $this->pendingIds($delegate));

        ApprovalMatrixRule::forceCreate([
            'parent_id' => $this->owner->id, 'module' => 'expense', 'permission' => 'approve large expense',
        ]);
        $this->assertSame([], $this->pendingIds($approver));
        $this->assertSame([$expense->id], $this->pendingIds($this->user('staff', null, ['approve large expense'])));
    }
}
