<?php

namespace Tests\Feature;

use App\Models\ApprovalDelegate;
use App\Models\Expense;
use App\Models\Leave;
use App\Models\User;
use App\Services\ApprovalService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Support\CompanyFixtures;
use Tests\TestCase;

/** APV-03, UX-12: กดจากกล่องรออนุมัติแล้วต้องเปิดใบลาและค่าใช้จ่ายใบนั้นได้ เฉพาะผู้ที่เกี่ยวข้อง */
class ApprovalSourceDocumentTest extends TestCase
{
    use DatabaseTransactions;
    use CompanyFixtures;

    private User $owner;
    private User $requester;
    private User $approver;
    private Leave $leave;
    private Expense $expense;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = $this->makeOwner('เจ้าของ ก');
        $this->requester = $this->makeAccount('ผู้ขอ', 'staff', (int) $this->owner->id);
        $this->approver = $this->makeAccount('ผู้อนุมัติ', 'staff', (int) $this->owner->id);
        $this->allow($this->approver, ['leave approve', 'approve expense']);
        $this->leave = Leave::forceCreate([
            'guard_id' => $this->requester->id, 'parent_id' => $this->owner->id, 'leave_type' => 'personal', 'leave_unit' => 'day',
            'start_date' => '2026-12-31', 'end_date' => '2027-01-01', 'total_days' => 2, 'reason' => 'ลาข้ามปี', 'status' => 'Pending',
        ]);
        $this->expense = Expense::forceCreate([
            'title' => 'ค่าน้ำมันทดสอบ', 'amount' => 789, 'date' => '2026-12-31', 'notes' => 'หมายเหตุทดสอบ',
            'parent_id' => $this->owner->id, 'created_by' => $this->requester->id, 'approval_status' => 'pending',
        ]);
    }

    /** @return array<string, string> */
    private function urls(): array
    {
        return [
            'leave' => route('leave.show', encrypt($this->leave->id)),
            'expense' => route('expense.show', encrypt($this->expense->id)),
        ];
    }

    public function test_inbox_links_open_the_matching_documents(): void
    {
        $this->actingAs($this->approver);
        $links = array_column(ApprovalService::pendingItems($this->approver, (int) $this->owner->id), 'view_url', 'module');

        $this->get($links['leave'])->assertOk()->assertSee('ลาข้ามปี')->assertSee('31/12/2569')->assertSee('01/01/2570');
        $this->get($links['expense'])->assertOk()->assertSee('ค่าน้ำมันทดสอบ')->assertSee('789')->assertSee('31/12/2569')->assertSee('ผู้ขอ');
    }

    public function test_requester_and_delegate_can_open_but_unrelated_staff_cannot(): void
    {
        $delegate = $this->makeAccount('ผู้รับมอบ', 'staff', (int) $this->owner->id);
        ApprovalDelegate::create(['parent_id' => $this->owner->id, 'from_user_id' => $this->approver->id, 'to_user_id' => $delegate->id]);
        $colleague = $this->makeAccount('เพื่อนร่วมงาน', 'staff', (int) $this->owner->id);
        $this->allow($colleague, ['manage leave']);

        foreach ($this->urls() as $url) {
            $this->actingAs($this->requester)->get($url)->assertOk();
            $this->actingAs($delegate)->get($url)->assertOk();
            $this->actingAs($colleague)->get($url)->assertForbidden();
        }
    }

    public function test_other_company_and_unreadable_ids_are_not_found(): void
    {
        $urls = $this->urls();
        $this->actingAs($this->makeOwner('เจ้าของ ข'));
        foreach ([...$urls, url('leave/1'), url('expense/1')] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_leave_list_shows_buddhist_years(): void
    {
        $this->allow($this->owner, ['manage leave']);
        $this->actingAs($this->owner)->get(route('leave.index'))->assertOk()->assertSee('31/12/2569')->assertSee('01/01/2570');
    }
}
