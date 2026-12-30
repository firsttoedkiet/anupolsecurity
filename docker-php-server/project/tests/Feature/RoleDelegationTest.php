<?php

namespace Tests\Feature;

use App\Models\ApprovalDecision;
use App\Models\Quotation;
use App\Models\RoleDelegation;
use App\Models\StockRequisition;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\ApprovalService;
use App\Services\ExecutiveLineAlertService;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Services\RoleDelegationService;
use App\Services\StockRequisitionAccess;
use App\Services\WarehouseApprovalGuardService;
use App\Services\Warehouse\WarehouseNotifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** Feedback #22: มอบหมายบทบาทชั่วคราว */
class RoleDelegationTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $away;
    private User $cover;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก', ['manage role delegation', 'approve role delegation']);
        $this->away = $this->member('ผู้ลา', 'Operations', ['manage op site survey', 'manage user']);
        $this->cover = $this->member('ผู้รับมอบ', 'Marketing', ['manage marketing workspace']);
    }

    /** @param list<string> $permissions */
    private function member(string $name, string $role, array $permissions = [], ?User $owner = null): User
    {
        $user = $this->makeAccount($name, $role, (int) ($owner ?? $this->owner)->id);
        $user->assignRole($this->role($role, $permissions));

        return $user->fresh();
    }

    /** @param list<string> $permissions */
    private function role(string $name, array $permissions = []): Role
    {
        $role = Role::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['parent_id' => $this->owner->id]);
        foreach ($permissions as $permission) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']));
        }
        $this->app[PermissionRegistrar::class]->forgetCachedPermissions();

        return $role;
    }

    /** @param array<string, mixed> $over */
    private function payload(User $from, User $to, array $over = []): array
    {
        return $over + [
            'delegator_id' => $from->id, 'delegatee_id' => $to->id, 'role_id' => $from->roles->first()->id,
            'starts_at' => now()->subMinute()->format('Y-m-d H:i:s'), 'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ];
    }

    private function delegate(User $from, User $to, array $over = []): RoleDelegation
    {
        $this->actingAs($this->owner)->post(route('role-delegation.store'), $this->payload($from, $to, $over))->assertSessionHasNoErrors()->assertRedirect();

        return RoleDelegation::query()->latest('id')->firstOrFail();
    }

    private function bells(User $user, string $type): int
    {
        return UserNotification::query()->where('user_id', $user->id)->where('type', $type)->count();
    }

    public function test_both_roles_work_together_and_end_exactly_on_time(): void
    {
        $this->assertFalse($this->cover->can('manage op site survey'));
        $delegation = $this->delegate($this->away, $this->cover);

        $this->assertTrue($this->cover->can('manage op site survey'));
        $this->assertTrue($this->cover->can('manage marketing workspace'));
        $this->assertTrue(MarketingWorkflowLogService::isOperationsStaff($this->cover));
        $this->assertTrue(MarketingWorkflowLogService::isMarketingStaff($this->cover));
        $this->assertTrue($this->cover->hasEffectiveRole('Operations'));
        $this->assertFalse($this->cover->hasRole('Operations'), 'ต้องไม่เขียนบทบาทถาวร');
        $this->assertFalse($this->cover->can('manage user'), 'สิทธิ์จัดการผู้ใช้ไม่ถูกส่งต่อ');
        $this->assertSame(1, $this->bells($this->cover, 'role_delegation_granted'));

        $this->travelTo($delegation->ends_at->copy()->addMinute());
        $this->assertFalse($this->cover->can('manage op site survey'), 'หมดเวลาแล้วต้องใช้ไม่ได้ทันทีแม้งานตามเวลายังไม่รัน');
        $this->assertFalse(MarketingWorkflowLogService::isOperationsStaff($this->cover));

        Artisan::call('delegations:sync-status');
        Artisan::call('delegations:sync-status');
        $this->assertSame(RoleDelegation::EXPIRED, $delegation->fresh()->status);
        $this->assertSame([1, 1], [$this->bells($this->cover, 'role_delegation_expired'), $this->bells($this->away, 'role_delegation_expired')]);
    }

    public function test_scheduled_delegation_starts_by_itself(): void
    {
        $delegation = $this->delegate($this->away, $this->cover, ['starts_at' => now()->addHour()->format('Y-m-d H:i:s')]);
        $this->assertSame(RoleDelegation::SCHEDULED, $delegation->status);
        $this->assertFalse($this->cover->can('manage op site survey'));

        $this->travel(61)->minutes();
        $this->assertTrue($this->cover->can('manage op site survey'));
        Artisan::call('delegations:sync-status');
        $this->assertSame(RoleDelegation::ACTIVE, $delegation->fresh()->status);
        $this->assertSame(1, $this->bells($this->cover, 'role_delegation_started'));
    }

    public function test_staff_request_needs_approval_by_someone_with_authority(): void
    {
        $this->actingAs($this->away)->post(route('role-delegation.store'), $this->payload($this->away, $this->cover))->assertSessionHas('success');
        $delegation = RoleDelegation::query()->latest('id')->firstOrFail();
        $this->assertSame(RoleDelegation::PENDING, $delegation->status);
        $this->assertFalse($this->cover->can('manage op site survey'));
        $this->assertSame(1, $this->bells($this->owner, 'role_delegation_requested'));

        $this->post(route('role-delegation.approve', $delegation->id))->assertSessionHasErrors();
        $this->actingAs($this->cover)->post(route('role-delegation.approve', $delegation->id))->assertSessionHasErrors();
        $this->assertSame(RoleDelegation::PENDING, $delegation->fresh()->status);

        $this->actingAs($this->owner)->post(route('role-delegation.approve', $delegation->id))->assertSessionHasNoErrors();
        $this->assertSame((int) $this->owner->id, (int) $delegation->fresh()->approved_by);
        $this->assertTrue($this->cover->can('manage op site survey'));

        $this->actingAs($this->away)->post(route('role-delegation.revoke', $delegation->id))->assertSessionHasNoErrors();
        $this->assertFalse($this->cover->can('manage op site survey'));
    }

    public function test_no_escalation_chaining_self_or_cross_company(): void
    {
        $third = $this->member('คนที่สาม', 'Finance');
        $ceo = $this->member('ผู้บริหาร', 'CEO', ['approve quotation']);
        $otherOwner = $this->makeOwner('เจ้าของ ข');
        $outsider = $this->member('คนนอก', 'Finance', [], $otherOwner);
        $this->delegate($this->away, $this->cover);
        $operations = $this->away->roles->first()->id;
        $before = RoleDelegation::query()->count();

        $attempts = [
            [$this->cover, $this->payload($this->cover, $third, ['role_id' => $ceo->roles->first()->id])],
            [$this->cover, $this->payload($this->cover, $third, ['role_id' => $operations])],
            [$this->cover, $this->payload($ceo, $third)],
            [$this->cover, $this->payload($this->cover, $this->cover)],
            [$this->owner, $this->payload($this->cover, $outsider)],
            [$this->owner, $this->payload($outsider, $this->cover)],
            [$this->owner, $this->payload($this->away, $third, ['ends_at' => now()->subHour()->format('Y-m-d H:i:s')])],
        ];
        foreach ($attempts as $i => [$actor, $payload]) {
            $this->actingAs($actor)->post(route('role-delegation.store'), $payload)->assertSessionHasErrors();
            $this->assertSame($before, RoleDelegation::query()->count(), "ครั้งที่ {$i}");
        }
    }

    public function test_manager_cannot_grant_a_role_to_themselves_without_another_approver(): void
    {
        $ceo = $this->member('ผู้บริหาร', 'CEO', ['approve quotation']);
        $hr = $this->member('ฝ่ายบุคคล', 'HR');
        $this->allow($hr, ['manage role delegation']);

        $this->actingAs($hr)->post(route('role-delegation.store'), $this->payload($ceo, $hr))->assertSessionHasNoErrors();
        $delegation = RoleDelegation::query()->latest('id')->firstOrFail();
        $this->assertSame(RoleDelegation::PENDING, $delegation->status);
        $this->post(route('role-delegation.approve', $delegation->id))->assertSessionHasErrors();
        $this->assertFalse($hr->can('approve quotation'));

        $ownerRole = $this->owner->roles->firstWhere('name', 'owner')->id;
        $this->post(route('role-delegation.store'), $this->payload($this->owner, $this->cover, ['role_id' => $ownerRole]))->assertSessionHasErrors('role_id');
    }

    public function test_at_most_two_delegations_at_the_same_moment(): void
    {
        $a = $this->member('ก', 'Finance');
        $b = $this->member('ข', 'HR');
        $day = fn (int $d) => now()->addDays($d)->format('Y-m-d H:i:s');
        $this->delegate($a, $this->cover, ['starts_at' => $day(1), 'ends_at' => $day(3)]);
        $this->delegate($b, $this->cover, ['starts_at' => $day(5), 'ends_at' => $day(7)]);
        // ทับทั้งสองช่วงแต่ไม่เคยพร้อมกันเกินสอง
        $this->delegate($this->away, $this->cover, ['starts_at' => $day(1), 'ends_at' => $day(7)]);

        $c = $this->member('ค', 'Purchasing');
        $this->post(route('role-delegation.store'), $this->payload($c, $this->cover, ['starts_at' => $day(2), 'ends_at' => $day(4)]))->assertSessionHasErrors('delegatee_id');
        $this->post(route('role-delegation.store'), $this->payload($c, $this->cover, ['starts_at' => $day(8), 'ends_at' => $day(9)]))->assertSessionHasNoErrors();
    }

    public function test_access_ends_when_the_delegator_loses_the_role_or_account(): void
    {
        $this->delegate($this->away, $this->cover);
        $this->away->forceFill(['is_active' => 0])->save();
        app(RoleDelegationService::class)->forget();
        $this->assertFalse($this->cover->can('manage op site survey'));

        $this->away->forceFill(['is_active' => 1])->save();
        $this->away->syncRoles([]);
        app(RoleDelegationService::class)->forget();
        $this->assertFalse($this->cover->can('manage op site survey'));
    }

    public function test_maker_still_cannot_approve_own_requisition_and_tiers_are_combined(): void
    {
        $head = $this->member('หัวหน้าคลัง', 'Warehouse Head', ['approve stock requisition']);
        $staff = $this->member('เจ้าหน้าที่คลัง', 'Warehouse', ['disburse stock requisition']);
        $this->delegate($head, $staff);
        $access = app(StockRequisitionAccess::class);
        $this->assertEqualsCanonicalizing(['staff', 'head'], $access->approvalTiers($staff));

        $make = fn (array $over) => StockRequisition::forceCreate($over + [
            'parent_id' => $this->owner->id, 'requisition_no' => uniqid('RQ'), 'purpose' => 'ทดสอบ', 'status' => 'pending',
            'requester_id' => $this->away->id, 'created_by' => $this->away->id, 'requisition_date' => now()->toDateString(),
        ])->fresh();
        $this->assertTrue($access->canDecide($staff, $make([])));
        $this->assertTrue($access->canDecide($staff, $make(['warehouse_checked_by' => $head->id, 'warehouse_checked_at' => now()])));
        $this->assertFalse($access->canDecide($staff, $make(['warehouse_checked_by' => $staff->id, 'warehouse_checked_at' => now()])), 'คนเดียวผ่านสองขั้นไม่ได้');
        $own = $make(['requester_id' => $staff->id, 'created_by' => $staff->id]);
        $this->assertFalse($access->canDecide($staff, $own));

        $this->expectException(\InvalidArgumentException::class);
        app(WarehouseApprovalGuardService::class)->assertCanSign($own, 'approver_disburse', (int) $staff->id, 'approve stock requisition');
    }

    public function test_delegated_executive_approval_is_recorded_on_behalf_and_not_for_own_documents(): void
    {
        $ceo = $this->member('ผู้บริหาร', 'CEO', ['approve quotation']);
        $this->delegate($ceo, $this->cover);
        $this->assertFalse(MarketingWorkflowLogService::isExecutiveOnly($this->cover));
        $make = fn (int $creator) => Quotation::forceCreate([
            'parent_id' => $this->owner->id, 'quotation_prefix_id' => uniqid('QT-'), 'client_id' => 0, 'customer_name' => 'ตัวอย่าง',
            'quotation_date' => now()->toDateString(), 'approval_status' => 'pending_executive', 'created_by' => $creator,
        ]);
        $own = $make((int) $this->cover->id);
        $other = $make((int) $this->away->id);
        $config = ApprovalService::configForModel($other);

        $this->assertFalse(ApprovalService::eligibility($this->cover, $config, $own, (int) $this->owner->id)['can']);
        $this->assertSame(['can' => true, 'on_behalf_of' => (int) $ceo->id], ApprovalService::eligibility($this->cover, $config, $other, (int) $this->owner->id));

        $review = fn (Quotation $q) => $this->actingAs($this->cover)->post(route('marketing.workflow.quotation.executive-review', $q->id), ['decision' => 'approve']);
        $review($own);
        $this->assertSame('pending_executive', $own->fresh()->approval_status);
        $review($other);
        $this->assertSame('approved', $other->fresh()->approval_status);
        $this->assertSame((int) $ceo->id, (int) ApprovalDecision::query()->where('module', 'quotation')->where('record_id', $other->id)->value('on_behalf_of'));
        $this->assertDatabaseHas('marketing_workflow_logs', ['subject_type' => 'quotation', 'subject_id' => $other->id, 'action' => 'executive_approve']);
        $this->assertStringContainsString($ceo->name, (string) \App\Models\MarketingWorkflowLog::query()->where('subject_id', $other->id)->where('action', 'executive_approve')->value('note'));
    }

    public function test_notifications_follow_the_delegated_role(): void
    {
        $ceo = $this->member('ผู้บริหาร', 'CEO', ['approve quotation']);
        $this->cover->forceFill(['line_user_id' => 'U-cover'])->save();
        $delegation = $this->delegate($ceo, $this->cover);
        $line = app(ExecutiveLineAlertService::class);
        $this->assertSame(['U-cover'], $line->resolveExecutiveRecipients((int) $this->owner->id)->pluck('line_user_id')->all());
        $line->saveConfig((int) $this->owner->id, [], null, false);
        $this->assertCount(0, $line->resolveExecutiveRecipients((int) $this->owner->id));

        app(WarehouseNotifier::class)->sendToPermissions((int) $this->owner->id, ['approve quotation'], 'ทดสอบ', 'ทดสอบ');
        $this->assertSame(1, $this->bells($this->cover, 'warehouse'));
        $this->assertContains('CEO', app(\App\Services\Marketing\UserNotificationService::class)->resolveRoleNames($this->cover));
        $this->travelTo($delegation->ends_at->copy()->addMinute());
        $this->assertNotContains('CEO', app(\App\Services\Marketing\UserNotificationService::class)->resolveRoleNames($this->cover));
    }

    public function test_mobile_api_lists_delegations_and_drops_them_on_expiry(): void
    {
        $delegation = $this->delegate($this->away, $this->cover);
        Sanctum::actingAs($this->cover);
        $user = $this->getJson('/api/me')->assertOk()->json('user');
        $this->assertContains('manage op site survey', $user['effective_permissions']);
        $this->assertContains('manage op site survey', $user['permissions']);
        $this->assertSame([[$delegation->id, 'ผู้ลา', 'Operations']], array_map(fn ($d) => [$d['id'], $d['delegator_name'], $d['role_name']], $user['active_delegations']));

        $this->travelTo($delegation->ends_at->copy()->addMinute());
        $user = $this->getJson('/api/me')->assertOk()->json('user');
        $this->assertNotContains('manage op site survey', $user['effective_permissions']);
        $this->assertSame([], $user['active_delegations']);
    }

    public function test_page_shows_badge_and_switches_view_only(): void
    {
        $delegation = $this->delegate($this->away, $this->cover);
        $this->actingAs($this->cover)->get(route('role-delegation.index'))->assertOk()->assertSee('ผู้ลา')->assertSee('switch-context');
        $this->post(route('role-delegation.switch-context'), ['delegation_id' => $delegation->id])->assertRedirect();
        $this->get(route('role-delegation.index'))->assertSee('แทน ผู้ลา');
        $this->assertTrue($this->cover->can('manage marketing workspace'));
        $this->get(route('dashboard'))->assertOk();

        $client = $this->makeClient($this->owner, 'ลูกค้า');
        $this->actingAs($client)->get(route('role-delegation.index'))->assertForbidden();
    }
}
