<?php

namespace Tests\Feature;

use App\Models\ApprovalDecision;
use App\Models\ApprovalDelegate;
use App\Models\ApprovalMatrixRule;
use App\Models\Expense;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Quotation;
use App\Models\SecurityEmploymentContract;
use App\Models\StockRequisition;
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

    public function test_purchase_request_and_purchase_order_stage_visibility_and_approval(): void
    {
        $pr = PurchaseRequest::forceCreate([
            'document_no' => 'FM-PC-TEST-0001',
            'reference_no' => 'PRPC-TEST-0001',
            'requester_name' => 'Requester',
            'request_date' => now()->toDateString(),
            'status' => 'pending',
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);

        $po = PurchaseOrder::forceCreate([
            'document_no' => 'FM-PO-TEST-0001',
            'reference_no' => 'POPC-TEST-0001',
            'to' => 'Vendor Test',
            'order_date' => now()->toDateString(),
            'status' => 'pending',
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);

        $whHead = $this->user('staff', null, ['approve purchase request', 'approve purchase order']);
        $ceo = $this->user('staff', null, ['executive approve purchase order']);

        // Head sees PR + PO (pending); CEO does not see pending PO yet
        $headItems = ApprovalService::pendingItems($whHead, (int) $this->owner->id);
        $this->assertContains($pr->id, array_column(array_filter($headItems, fn ($i) => $i['module'] === 'purchase-request'), 'record_id'));
        $this->assertContains($po->id, array_column(array_filter($headItems, fn ($i) => $i['module'] === 'purchase-order'), 'record_id'));
        $this->assertSame([], array_values(array_filter(ApprovalService::pendingItems($ceo, (int) $this->owner->id), fn ($i) => $i['module'] === 'purchase-order')));

        // Head approves PR -> submitted
        $this->actingAs($whHead)->post(route('approval-inbox.decide', ['module' => 'purchase-request', 'id' => encrypt($pr->id)]), [
            'action' => 'approve',
        ])->assertSessionHas('success');
        $this->assertSame('submitted', $pr->fresh()->status);

        // Head approves PO -> pending_executive_approval -> now CEO sees it, Head does not
        $this->actingAs($whHead)->post(route('approval-inbox.decide', ['module' => 'purchase-order', 'id' => encrypt($po->id)]), [
            'action' => 'approve',
        ])->assertSessionHas('success');
        $this->assertSame('pending_executive_approval', $po->fresh()->status);
        $this->assertContains($po->id, array_column(array_filter(ApprovalService::pendingItems($ceo, (int) $this->owner->id), fn ($i) => $i['module'] === 'purchase-order'), 'record_id'));
        $this->assertSame([], array_values(array_filter(ApprovalService::pendingItems($whHead, (int) $this->owner->id), fn ($i) => $i['module'] === 'purchase-order')));

        // CEO approves PO -> approved (รอคลังส่งผู้ขาย)
        $this->actingAs($ceo)->post(route('approval-inbox.decide', ['module' => 'purchase-order', 'id' => encrypt($po->id)]), [
            'action' => 'approve',
        ])->assertSessionHas('success');
        $this->assertSame('approved', $po->fresh()->status);
    }

    public function test_stock_requisition_and_marketing_modules_are_registered(): void
    {
        $modules = ApprovalService::modules();
        foreach (['purchase-request', 'purchase-order', 'stock-requisition', 'quotation', 'employment-contract'] as $key) {
            $this->assertArrayHasKey($key, $modules);
        }

        $req = StockRequisition::forceCreate([
            'requisition_no' => 'SR-TEST-0001',
            'requester_name' => 'OP Requester',
            'purpose' => 'operational',
            'requisition_date' => now()->toDateString(),
            'status' => 'submitted',
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);
        $staff = $this->user('staff', null, ['disburse stock requisition']);
        $head = $this->user('staff', null, ['approve stock requisition']);
        $this->assertContains($req->id, array_column(array_filter(ApprovalService::pendingItems($staff, (int) $this->owner->id), fn ($i) => $i['module'] === 'stock-requisition'), 'record_id'));
        $this->assertSame([], array_values(array_filter(ApprovalService::pendingItems($head, (int) $this->owner->id), fn ($i) => $i['module'] === 'stock-requisition')));

        $qt = Quotation::forceCreate([
            'quotation_prefix_id' => 'QT-TEST-0001',
            'client_id' => 0,
            'customer_name' => 'Client Test',
            'approval_status' => 'pending_executive',
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);
        $contract = SecurityEmploymentContract::forceCreate([
            'contract_no' => 'CT-TEST-0001',
            'client_id' => 0,
            'contract_date' => now()->toDateString(),
            'contractor_company_name' => 'Anupol',
            'contractor_address' => 'Bangkok',
            'contractor_rep_name' => 'Rep',
            'employer_company_name' => 'Client Test',
            'employer_address' => 'Rayong',
            'employer_rep_name' => 'Client Rep',
            'site_location_detail' => 'Rayong',
            'contract_start_date' => '2026-02-01',
            'contract_end_date' => '2027-01-31',
            'renewal_period_months' => 12,
            'vat_rate' => 7,
            'executive_approval_status' => 'pending_executive',
            'total_amount' => 100000,
            'parent_id' => $this->owner->id,
            'created_by' => $this->owner->id,
        ]);
        $ceo = $this->user('CEO');
        $ceoItems = ApprovalService::pendingItems($ceo, (int) $this->owner->id);
        $this->assertContains($qt->id, array_column(array_filter($ceoItems, fn ($i) => $i['module'] === 'quotation'), 'record_id'));
        $this->assertContains($contract->id, array_column(array_filter($ceoItems, fn ($i) => $i['module'] === 'employment-contract'), 'record_id'));
    }

    private function decision(array $values = []): ApprovalDecision
    {
        return ApprovalDecision::create($values + [
            'parent_id' => $this->owner->id, 'module' => 'expense', 'record_id' => 1, 'action' => 'rejected',
            'amount' => 500, 'decided_by' => $this->owner->id, 'reason' => 'เหตุผลลับ', 'source' => 'module',
        ]);
    }

    /** @return list<int> */
    private function recentIds(User $user): array
    {
        return ApprovalService::recentDecisions($user, (int) $this->owner->id)->modelKeys();
    }

    /** APV-12: ช่อง "การตัดสินใจล่าสุด" ต้องไม่แสดงผลของผู้อื่นให้ผู้ไม่มีสิทธิ์อนุมัติ */
    public function test_recent_decisions_are_hidden_from_staff_without_authority(): void
    {
        $decision = $this->decision();
        $approver = $this->user('staff', null, ['approve expense']);

        $this->actingAs($this->user('staff'))->get(route('approval-inbox.index'))
            ->assertOk()->assertDontSee('เหตุผลลับ')->assertSee('ยังไม่มีประวัติการตัดสินใจ');
        $this->actingAs($approver)->get(route('approval-inbox.index'))->assertOk()->assertSee('เหตุผลลับ');
        $this->assertSame([$decision->id], $this->recentIds($this->owner));
    }

    public function test_recent_decisions_follow_module_amount_and_delegation(): void
    {
        $small = $this->decision();
        $large = $this->decision(['amount' => 90000]);
        $leave = $this->decision(['module' => 'leave', 'amount' => null]);
        foreach ([[0, 1000, 'approve expense'], [1000.01, null, 'approve large expense']] as [$min, $max, $permission]) {
            ApprovalMatrixRule::forceCreate([
                'parent_id' => $this->owner->id, 'module' => 'expense', 'permission' => $permission,
                'min_amount' => $min, 'max_amount' => $max,
            ]);
        }
        $approver = $this->user('staff', null, ['approve expense']);
        $delegate = $this->user('staff');
        ApprovalDelegate::create([
            'parent_id' => $this->owner->id, 'from_user_id' => $approver->id,
            'to_user_id' => $delegate->id, 'modules' => ['expense'],
        ]);

        $this->assertSame([$small->id], $this->recentIds($approver));
        $this->assertSame([$small->id], $this->recentIds($delegate));
        $this->assertSame([$large->id], $this->recentIds($this->user('staff', null, ['approve large expense'])));
        $this->assertSame([$leave->id], $this->recentIds($this->user('staff', null, ['approve leave'])));
        $this->assertSame([$leave->id, $large->id, $small->id], $this->recentIds($this->owner));
    }

    public function test_own_decisions_stay_visible_but_other_companies_do_not(): void
    {
        $former = $this->user('staff');
        $own = $this->decision(['decided_by' => $former->id]);
        $onBehalf = $this->decision(['on_behalf_of' => $former->id]);
        $this->decision(['parent_id' => $this->owner->id + 100000, 'decided_by' => $former->id]);

        $this->assertSame([$onBehalf->id, $own->id], $this->recentIds($former));
        $this->assertSame([$onBehalf->id, $own->id], $this->recentIds($this->owner));
    }
}
