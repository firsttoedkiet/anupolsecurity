<?php

namespace App\Services;

use App\Models\StockRequisition;
use App\Models\User;
use App\Support\AccountType;

/**
 * ใครเบิกของบนเว็บได้ และเห็นหรือแก้ใบไหนได้
 *
 * พนักงานทุกคนเบิกให้ตัวเองได้โดยไม่ต้องมีสิทธิ์เพิ่ม ส่วนการดูใบของทุกคนและเบิกแทนคนอื่นยังใช้สิทธิ์เดิม
 */
class StockRequisitionAccess
{
    public function canCreate(User $user): bool
    {
        return $user->can('create stock requisition') || $this->isStaff($user);
    }

    public function canOpenList(User $user): bool
    {
        return $user->can('manage stock requisition') || $this->canCreate($user);
    }

    public function seesOnlyOwn(User $user): bool
    {
        return $this->isFieldStaff($user) || !$user->can('manage stock requisition');
    }

    /** เลือกผู้เบิกเป็นคนอื่น และกำหนดได้ว่าใบนั้นหักเงินเดือนหรือไม่ */
    public function actsForOthers(User $user): bool
    {
        return !$this->isFieldStaff($user) && $user->canAny(['create stock requisition', 'edit stock requisition']);
    }

    public function canView(User $user, StockRequisition $requisition): bool
    {
        return !$this->seesOnlyOwn($user) || $this->isOwn($user, $requisition);
    }

    public function canEdit(User $user, StockRequisition $requisition): bool
    {
        if ($user->can('edit stock requisition') && $this->canView($user, $requisition)) {
            return $requisition->canEdit();
        }

        // Flow 01: ผู้ขอแก้ใบที่ไม่อนุมัติและส่งใหม่ได้ แม้คนอื่นเป็นผู้สร้างใบให้
        return ((int) $requisition->created_by === (int) $user->id && in_array($requisition->status, ['draft', 'rejected'], true))
            || ((int) $requisition->requester_id === (int) $user->id && $requisition->status === 'rejected');
    }

    public function canSubmit(User $user, StockRequisition $requisition): bool
    {
        return $requisition->status === 'draft' && $this->canEdit($user, $requisition);
    }

    /** ผู้ที่เบิกได้เฉพาะของตัวเองกำหนดการหักเงินเดือนเองไม่ได้ */
    public function canSetPayrollDeduction(User $user, StockRequisition $requisition): bool
    {
        return $user->can('edit stock requisition') && $this->actsForOthers($user) && $this->canView($user, $requisition);
    }

    private function isOwn(User $user, StockRequisition $requisition): bool
    {
        return in_array((int) $user->id, [(int) $requisition->requester_id, (int) $requisition->created_by], true);
    }

    /** รปภ. และสายตรวจเบิกและเห็นได้เฉพาะของตัวเอง แม้บทบาทจะมีสิทธิ์จัดการใบเบิก */
    private function isFieldStaff(User $user): bool
    {
        return in_array(AccountType::normalize($user->type), ['security guard', 'security_guard', 'patrol'], true);
    }

    private function isStaff(User $user): bool
    {
        return (int) $user->parent_id > 0 && !in_array($user->type, ['client', 'super admin'], true);
    }
}
