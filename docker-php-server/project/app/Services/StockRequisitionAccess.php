<?php

namespace App\Services;

use App\Models\StockRequisition;
use App\Models\User;
use App\Services\Marketing\MarketingWorkflowLogService;
use App\Support\AccountType;

/**
 * ใครเบิกของบนเว็บได้ และเห็นหรือแก้ใบไหนได้
 *
 * พนักงานทุกคนเบิกให้ตัวเองได้โดยไม่ต้องมีสิทธิ์เพิ่ม ส่วนการดูใบของทุกคนและเบิกแทนคนอื่นยังใช้สิทธิ์เดิม
 */
class StockRequisitionAccess
{
    /** ลำดับอนุมัติใบเบิก: เจ้าหน้าที่คลัง → หัวหน้าคลัง → ผู้บริหาร */
    public const TIER_STAFF = 'staff';
    public const TIER_HEAD = 'head';
    public const TIER_EXECUTIVE = 'executive';

    /** ผู้ใช้หนึ่งคนอยู่ได้ขั้นเดียว โดยนับขั้นสูงสุดที่มีสิทธิ์ เพื่อไม่ให้ทำแทนขั้นอื่น */
    public function approvalTier(User $user): ?string
    {
        if ($user->can('executive approve stock requisition')) {
            return self::TIER_EXECUTIVE;
        }
        if ($user->can('approve stock requisition')) {
            return self::TIER_HEAD;
        }

        return $user->canAny(['disburse stock requisition', 'manage stock']) && !$this->isPurchasing($user)
            ? self::TIER_STAFF
            : null;
    }

    /** ใบนี้อยู่ในขั้นที่ผู้ใช้คนนี้ตัดสินได้ และไม่ใช่ใบของตัวเอง */
    public function canDecide(User $user, StockRequisition $requisition): bool
    {
        $stage = $requisition->approvalStage();

        return $stage !== null
            && $this->approvalTier($user) === $stage
            && !$this->isOwn($user, $requisition)
            && !in_array((int) $user->id, [(int) $requisition->warehouse_checked_by, (int) $requisition->head_approved_by], true);
    }

    /** จ่ายของได้เฉพาะเจ้าหน้าที่คลังและหัวหน้าคลังที่มีสิทธิ์ ผู้บริหารอนุมัติอย่างเดียว */
    public function canDisburse(User $user): bool
    {
        return $user->canAny(['disburse stock requisition', 'manage stock'])
            && in_array($this->approvalTier($user), [self::TIER_STAFF, self::TIER_HEAD], true);
    }

    /** Flow 01: ผู้ขอเบิกเท่านั้นที่แนบหลักฐาน ยืนยันรับ หรือแจ้งของไม่ครบได้ บทบาทอื่นทำแทนไม่ได้ */
    public function canActOnReceipt(User $user, StockRequisition $requisition): bool
    {
        return (int) $requisition->requester_id === (int) $user->id
            && (int) $requisition->disbursed_by !== (int) $user->id;
    }

    public function canCreate(User $user): bool
    {
        return $user->can('create stock requisition') || $this->isStaff($user);
    }

    public function canOpenList(User $user): bool
    {
        return $user->can('manage stock requisition') || $this->canCreate($user) || $this->canVerifyPayroll($user) || $this->isHrStaff($user);
    }

    /** Feedback #24: ใบเบิกอุปกรณ์หน้างานเป็นงานของฝ่ายปฏิบัติการ รปภ. และสายตรวจเบิกได้เฉพาะของประจำตัว */
    public function canCreateSiteRequisition(User $user): bool
    {
        return !$this->isFieldStaff($user)
            && !$this->hasFieldRole($user)
            && (MarketingWorkflowLogService::isOperationsStaff($user)
                || $user->can('create site stock requisition'));
    }

    /** Feedback #28: HR เห็นใบเบิกทุกใบของบริษัทแบบอ่านอย่างเดียว */
    public function isHrStaff(User $user): bool
    {
        if ($this->isFieldStaff($user) || $this->hasFieldRole($user)) {
            return false;
        }
        // ไม่ใช้สิทธิ์ manage job application เพราะ CEO ปฏิบัติการ และวิทยากรมีสิทธิ์นี้ด้วย จะเห็นใบเบิกและได้แจ้งเตือนทุกใบ
        if ($user->canAny(['view hr stock requisition', 'manage hr operations'])) {
            return true;
        }

        return $user->getRoleNames()->push((string) $user->type)->contains(function ($name) {
            $name = AccountType::normalize($name);

            return in_array($name, ['hr', 'hr manager', 'human resource', 'ฝ่ายบุคคล'], true)
                || preg_match('/\bhr\b|ฝ่ายบุคคล/iu', $name) === 1;
        });
    }

    public function canHrReview(User $user): bool
    {
        return $this->isHrStaff($user);
    }

    /** รับเงินสดค่าของ: เจ้าหน้าที่คลังหรือการเงิน แต่ไม่ใช่ผู้เบิกเอง */
    public function canReceiveCash(User $user, StockRequisition $requisition): bool
    {
        return ($this->canDisburse($user) || $this->canVerifyPayroll($user)) && !$this->isOwn($user, $requisition);
    }

    /**
     * WPF-07: ฝ่ายการเงินตรวจยอดหักเงินเดือน เห็นใบเบิกทุกใบเพื่อตรวจยอด แต่แก้ใบหรือจ่ายของไม่ได้
     * ไม่ใช้สิทธิ์ manage payroll เพราะหลายบทบาทนอกฝ่ายการเงินมีไว้ รวมถึง HR และ รปภ.
     */
    public function canVerifyPayroll(User $user): bool
    {
        return !$this->isFieldStaff($user)
            && !$this->hasFieldRole($user)
            && (in_array($user->type, ['owner', 'super admin'], true) || $user->can('verify 3way match'));
    }

    public function seesOnlyOwn(User $user): bool
    {
        return $this->isFieldStaff($user) || (!$user->can('manage stock requisition') && !$this->canVerifyPayroll($user) && !$this->isHrStaff($user));
    }

    /** เลือกผู้เบิกเป็นคนอื่น และกำหนดได้ว่าใบนั้นหักเงินเดือนหรือไม่ */
    public function actsForOthers(User $user): bool
    {
        return !$this->isFieldStaff($user) && $user->canAny(['create stock requisition', 'edit stock requisition']);
    }

    public function canView(User $user, StockRequisition $requisition): bool
    {
        return $this->isOperationsHandoff($user, $requisition) || !$this->seesOnlyOwn($user) || $this->isOwn($user, $requisition);
    }

    public function canEdit(User $user, StockRequisition $requisition): bool
    {
        // ร่างอุปกรณ์หน้างานตามสัญญา ฝ่ายปฏิบัติการเป็นผู้ตรวจ แก้ และส่ง หรือผู้ที่เบิกของหน้างานได้แก้ร่างของตัวเอง
        if ($requisition->isContractDraft()) {
            return $this->isOperationsHandoff($user, $requisition)
                || ((int) $requisition->created_by === (int) $user->id && $this->canCreateSiteRequisition($user));
        }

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

    private function isOperationsHandoff(User $user, StockRequisition $requisition): bool
    {
        return $requisition->isContractDraft() && MarketingWorkflowLogService::isOperationsStaff($user);
    }

    /** ฝ่ายจัดซื้อถือสิทธิ์สต็อกเพื่อเปิดใบขอซื้อ แต่ไม่ใช่เจ้าหน้าที่คลัง */
    private function isPurchasing(User $user): bool
    {
        $roles = $user->getRoleNames()->push((string) $user->type);

        return $roles->contains(fn ($name) => preg_match('/purchas|จัดซื้อ/iu', (string) $name) === 1)
            && !$roles->contains(fn ($name) => preg_match('/warehouse|คลัง/iu', (string) $name) === 1);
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

    private function hasFieldRole(User $user): bool
    {
        return $user->getRoleNames()->contains(fn ($name) => in_array(AccountType::normalize($name), ['security guard', 'security_guard', 'patrol'], true));
    }

    private function isStaff(User $user): bool
    {
        return (int) $user->parent_id > 0 && !in_array($user->type, ['client', 'super admin'], true);
    }
}
