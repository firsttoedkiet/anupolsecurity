<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\HasRunningNumber;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class StockRequisition extends Model
{
    use AuditableChanges, HasRunningNumber, RecordsApprovalDecisions, Voidable;

    protected static array $runningNumbers = ['requisition_no' => 'generateRequisitionNo'];

    public const PAYMENT_PAYROLL = 'payroll_deduction';
    public const PAYMENT_CASH = 'cash';
    public const PAYMENT_NONE = 'no_charge';

    protected static function booted(): void
    {
        static::saving(fn (self $requisition) => $requisition->alignPaymentMethod());
    }

    protected $fillable = [
        'requisition_no',
        'requester_id',
        'requester_name',
        'requester_position',
        'requester_affiliation',
        'purpose',
        'purpose_other',
        'requisition_scope',
        'delivery_method',
        'allow_partial_issue',
        'warehouse_id',
        'client_location_id',
        'security_employment_contract_id',
        'quotation_id',
        'is_out_of_contract',
        'over_contract_reason',
        'site_survey_info_id',
        'requisition_date',
        'status',
        'approved_by',
        'approved_at',
        'warehouse_checked_by',
        'warehouse_checked_at',
        'warehouse_check_signature',
        'warehouse_check_note',
        'head_approved_by',
        'head_approved_at',
        'head_signature',
        'head_approval_note',
        'requires_executive_approval',
        'executive_threshold_amount',
        'executive_approved_by',
        'executive_approved_at',
        'executive_signature',
        'executive_approval_note',
        'billing_type',
        'payment_method',
        'cash_payment_status',
        'cash_paid_amount',
        'cash_paid_at',
        'cash_received_by',
        'cash_receipt_no',
        'cash_receipt_attachment',
        'resignation_balance_flagged_at',
        'is_payroll_deductible',
        'payroll_deduction_status',
        'disbursed_by',
        'disbursed_at',
        'stock_ready_notified_at',
        'received_by',
        'received_at',
        'recorded_by',
        'recorded_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'discrepancy_status',
        'discrepancy_type',
        'discrepancy_notes',
        'discrepancy_received_items',
        'discrepancy_notified_at',
        'discrepancy_reported_by',
        'discrepancy_reported_at',
        'discrepancy_checked_by',
        'discrepancy_checked_at',
        'discrepancy_check_note',
        'discrepancy_resolved_by',
        'discrepancy_resolved_at',
        'signed_attachment',
        'requester_signature',
        'approver_issue_signature',
        'approver_disburse_signature',
        'material_receiver_signature',
        'recorder_signature',
        'received_attachment',
        'parent_id',
        'payroll_deduction_mode',
        'payroll_deduction_installments',
        'payroll_period',
        'payroll_notified_at',
        'payroll_verified_by',
        'hr_reviewed_by',
        'hr_reviewed_at',
        'hr_review_status',
        'hr_review_note',
        'total_cost_amount',
        'total_profit_amount',
        'created_by',
    ];

    protected $casts = [
        'requisition_date' => 'date',
        'approved_at' => 'datetime',
        'warehouse_checked_at' => 'datetime',
        'recorder_signed_at' => 'datetime',
        'approver_disburse_signed_at' => 'datetime',
        'head_approved_at' => 'datetime',
        'executive_approved_at' => 'datetime',
        'requires_executive_approval' => 'boolean',
        'is_out_of_contract' => 'boolean',
        'cash_paid_amount' => 'decimal:2',
        'cash_paid_at' => 'datetime',
        'resignation_balance_flagged_at' => 'datetime',
        'hr_reviewed_at' => 'datetime',
        'executive_threshold_amount' => 'decimal:2',
        'discrepancy_received_items' => 'array',
        'discrepancy_notified_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'stock_ready_notified_at' => 'datetime',
        'received_at' => 'datetime',
        'recorded_at' => 'datetime',
        'rejected_at' => 'datetime',
        'allow_partial_issue' => 'boolean',
        'discrepancy_reported_at' => 'datetime',
        'discrepancy_checked_at' => 'datetime',
        'discrepancy_resolved_at' => 'datetime',
        'payroll_notified_at' => 'datetime',
        'total_cost_amount' => 'decimal:2',
        'total_profit_amount' => 'decimal:2',
    ];

    public static $deliveryMethods = [
        'office' => 'รับที่ออฟฟิศ',
        'post' => 'ส่งไปรษณีย์',
        'courier' => 'ฝากส่ง / พนักงานส่งของ',
    ];

    public static $purposes = [
        'operational' => 'สำหรับใช้ในการปฏิบัติงาน',
        'new_unit' => 'สำหรับเปิดหน่วยงาน',
        'replacement' => 'สำหรับทดแทนการชำรุดและเสื่อมสภาพ',
        'other' => 'อื่นๆ',
    ];

    /** ประเภทใบเบิก: ของติดตัวพนักงาน หรือของใช้ประจำหน่วยงาน */
    public static array $requisitionScopes = [
        'personal' => 'อุปกรณ์ประจำตัว',
        'site' => 'อุปกรณ์หน้างาน',
    ];

    public static array $paymentMethods = [
        self::PAYMENT_PAYROLL => 'หักเงินเดือน',
        self::PAYMENT_CASH => 'ชำระเงินสด',
        self::PAYMENT_NONE => 'ไม่คิดค่าใช้จ่าย',
    ];

    public static array $hrReviewStatuses = [
        'acknowledged' => 'HR รับทราบแล้ว',
        'flagged' => 'HR แจ้งปัญหา',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอดำเนินการ',
        'submitted' => 'รออนุมัติ',
        'pending_executive_approval' => 'รอผู้บริหารอนุมัติ',
        'approved' => 'อนุมัติแล้ว',
        'partially_disbursed' => 'จ่ายบางส่วนแล้ว',
        'disbursed' => 'จัดส่งสินค้าแล้ว',
        'completed' => 'จัดส่งสินค้าสำเร็จ',
        'rejected' => 'ไม่อนุมัติ/ส่งกลับแก้ไข',
    ];

    public static $billingTypes = [
        'chargeable' => 'คิดค่าใช้จ่าย',
        'no_charge' => 'ไม่คิดค่าใช้จ่าย',
    ];

    public static $payrollDeductionStatuses = [
        'none' => '-',
        'pending_deduction' => 'ยังไม่หักเงินเดือน',
        'partially_deducted' => 'หักเงินเดือนบางส่วน',
        'deducted' => 'หักเงินเดือน',
        'not_charged' => 'ไม่มียอดหัก',
    ];

    /**
     * ล้างผลอนุมัติทุกชั้น ใช้เมื่อเนื้อหาใบเบิกเปลี่ยนและต้องอนุมัติใหม่
     */
    public function clearApprovals(): void
    {
        foreach ([
            'warehouse_checked_by', 'warehouse_checked_at', 'warehouse_check_signature', 'warehouse_check_note',
            'head_approved_by', 'head_approved_at', 'head_signature', 'head_approval_note',
            'executive_approved_by', 'executive_approved_at', 'executive_signature', 'executive_approval_note',
            'approved_by', 'approved_at', 'stock_ready_notified_at',
        ] as $column) {
            $this->setAttribute($column, null);
        }
        // เบิกเกินสัญญาต้องผ่านผู้บริหารเสมอ
        $this->requires_executive_approval = (bool) $this->is_out_of_contract;
        if ($this->cash_payment_status === 'unpaid') {
            $this->cash_payment_status = null;
        }
    }

    /**
     * วิธีชำระต้องตรงกับประเภทคิดเงินเสมอ ไม่ว่าใบถูกสร้างจากเว็บ มือถือ สัญญา หรือ Excel
     * ใบเงินสดไม่เข้าระบบหักเงินเดือน
     */
    private function alignPaymentMethod(): void
    {
        // แถวที่โหลดมาบางคอลัมน์ ไม่มีข้อมูลพอตัดสิน
        if ($this->exists && !array_key_exists('payment_method', $this->attributes)) {
            return;
        }
        $isFree = $this->billing_type === 'no_charge'
            || (empty($this->billing_type) && $this->payment_method !== self::PAYMENT_CASH
                && $this->is_payroll_deductible !== null && !$this->is_payroll_deductible);
        if ($isFree) {
            $this->payment_method = self::PAYMENT_NONE;
            if ($this->cash_payment_status === 'unpaid') {
                $this->cash_payment_status = null;
            }
        } elseif ($this->payment_method === self::PAYMENT_CASH) {
            $this->is_payroll_deductible = false;
        } else {
            $this->payment_method = self::PAYMENT_PAYROLL;
        }
    }

    public function isCash(): bool
    {
        return $this->payment_method === self::PAYMENT_CASH;
    }

    public function isSiteScope(): bool
    {
        return $this->requisition_scope === 'site';
    }

    public function requisitionScopeLabel(): string
    {
        return __(self::$requisitionScopes[$this->requisition_scope ?: 'personal'] ?? $this->requisition_scope);
    }

    public function paymentMethodLabel(): string
    {
        return __(self::$paymentMethods[$this->payment_method ?: self::PAYMENT_PAYROLL] ?? $this->payment_method);
    }

    /** บันทึกรับเงินสดได้ตั้งแต่อนุมัติแล้วจนปิดใบ */
    public function awaitsCashPayment(): bool
    {
        return $this->isCash() && $this->cash_payment_status !== 'paid'
            && in_array($this->status, ['approved', 'partially_disbursed', 'disbursed', 'completed'], true);
    }

    /** ยอดเงินสดที่ต้องรับ: ก่อนจ่ายของครบใช้ยอดทั้งใบ หลังจ่ายครบใช้ยอดที่ได้รับจริง */
    public function cashDueAmount(): float
    {
        if (in_array($this->status, ['disbursed', 'completed'], true)) {
            return $this->chargeableAmount();
        }

        return round((float) $this->items->sum(
            fn ($i) => $this->isLineChargeable($i) ? (int) $i->quantity * (float) $i->unit_price : 0.0
        ), 2);
    }

    /** ขั้นอนุมัติที่ใบนี้รออยู่: staff | head | executive หรือ null เมื่อไม่ได้รออนุมัติ */
    public function approvalStage(): ?string
    {
        return match (true) {
            in_array($this->status, ['pending', 'submitted'], true) => $this->warehouse_checked_at === null ? 'staff' : 'head',
            $this->status === 'pending_executive_approval' => 'executive',
            default => null,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->approvalStage()) {
            'staff' => __('รอเจ้าหน้าที่คลังตรวจ'),
            'head' => __('รอหัวหน้าคลังอนุมัติ'),
            default => __(self::$statuses[$this->status] ?? $this->status),
        };
    }

    /** ร่างใบเบิกเปิดหน่วยงานที่สร้างจากสัญญา รอฝ่ายปฏิบัติการตรวจและส่ง */
    public function isContractDraft(): bool
    {
        // ใบเบิกของประจำตัวก็อ้างสัญญาได้ แต่ไม่ใช่งานส่งมอบของฝ่ายปฏิบัติการ
        return $this->status === 'draft' && $this->isSiteScope() && (int) $this->security_employment_contract_id > 0;
    }

    public function canPrintDeliveryNote(): bool
    {
        return in_array($this->status, ['approved', 'partially_disbursed', 'disbursed', 'completed'], true);
    }

    /** @return list<string> */
    public static function editableStatuses(): array
    {
        return ['draft', 'submitted', 'approved', 'rejected'];
    }

    public function canEdit(): bool
    {
        // รับเงินสดแล้ว แก้รายการไม่ได้ เพราะยอดจะไม่ตรงกับใบเสร็จ
        return in_array($this->status, self::editableStatuses(), true) && $this->cash_payment_status !== 'paid';
    }

    public function canDelete(): bool
    {
        return in_array($this->status, ['draft', 'submitted', 'rejected'], true);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(StockRequisitionItem::class);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }

    public function securityEmploymentContract()
    {
        return $this->belongsTo(SecurityEmploymentContract::class);
    }

    public function deductionSchedules()
    {
        return $this->hasMany(StockRequisitionDeductionSchedule::class)->orderBy('scheduled_date')->orderBy('id');
    }

    public function cashReceiver()
    {
        return $this->belongsTo(User::class, 'cash_received_by');
    }

    public function hrReviewer()
    {
        return $this->belongsTo(User::class, 'hr_reviewed_by');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function assetInspections()
    {
        return $this->hasMany(AssetInspection::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function warehouseChecker()
    {
        return $this->belongsTo(User::class, 'warehouse_checked_by');
    }

    public function recorderSigner()
    {
        return $this->belongsTo(User::class, 'recorder_signed_by');
    }

    public function headApprover()
    {
        return $this->belongsTo(User::class, 'head_approved_by');
    }

    public function executiveApprover()
    {
        return $this->belongsTo(User::class, 'executive_approved_by');
    }

    public function disburser()
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function payrollVerifier()
    {
        return $this->belongsTo(User::class, 'payroll_verified_by');
    }

    public function receipts()
    {
        return $this->hasMany(StockRequisitionReceipt::class, 'stock_requisition_id')->orderBy('round_no');
    }

    /**
     * ข้อ 10: ตรวจว่าบรรทัดนี้คิดเงินพนักงานหรือไม่ (ถ้า null ใช้ค่าของทั้งใบเพื่อให้ใบเก่าคงเดิม)
     */
    public function isLineChargeable(StockRequisitionItem $item): bool
    {
        if ($item->is_chargeable !== null) {
            return (bool) $item->is_chargeable;
        }
        if (!empty($this->billing_type)) {
            return $this->billing_type !== 'no_charge';
        }
        if ($this->is_payroll_deductible !== null) {
            return (bool) $this->is_payroll_deductible;
        }

        return $this->purpose !== 'new_unit';
    }

    /**
     * ข้อ 10: คำนวณ billing_type / is_payroll_deductible ของใบจากบรรทัด (มีอย่างน้อย 1 บรรทัดคิดเงิน = chargeable)
     */
    public function syncBillingFromItems(): void
    {
        $this->loadMissing('items');
        $anyChargeable = $this->items->contains(fn (StockRequisitionItem $item) => $this->isLineChargeable($item));
        $this->billing_type = $anyChargeable ? 'chargeable' : 'no_charge';
        $this->is_payroll_deductible = $anyChargeable && !$this->isCash();
    }

    /** จำนวนสะสมที่เคยยืนยันรับและบันทึกในรอบการรับ (stock_requisition_receipt_items) แล้ว */
    public function confirmedReceiptQtyFor(int $stockRequisitionItemId): int
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('stock_requisition_receipt_items')) {
            return 0;
        }

        return (int) StockRequisitionReceiptItem::where('stock_requisition_item_id', $stockRequisitionItemId)
            ->whereHas('receipt', fn ($q) => $q->where('stock_requisition_id', $this->id))
            ->sum('quantity');
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    /**
     * จำนวนที่จ่ายจริงของรายการ ใบเก่าที่จ่ายก่อนมี disbursed_qty จะเป็น 0 ทุกบรรทัด จึงใช้จำนวนที่ขอ
     */
    public function issuedQtyFor(StockRequisitionItem $item): int
    {
        $hasIssuedQty = $this->status === 'partially_disbursed' || $this->items->contains(fn ($i) => (int) $i->disbursed_qty > 0);

        return $hasIssuedQty ? (int) $item->disbursed_qty : (int) $item->quantity;
    }

    /**
     * จำนวนที่คิดเงินกับผู้เบิก = จำนวนที่จ่าย หักส่วนที่แจ้งว่าไม่ได้รับและคลังยังไม่จ่ายทดแทน
     */
    public function chargeableQtyFor(StockRequisitionItem $item): int
    {
        return max(0, $this->issuedQtyFor($item) - (int) $item->shortage_qty);
    }

    /** ผู้เบิกยืนยันรับของที่จ่ายมาแล้วครบทุกชิ้น (ใบที่จ่ายบางส่วนอาจยังมีของรอจ่าย) */
    public function isIssuedStockReceived(): bool
    {
        return $this->items->every(fn ($i) => (int) $i->disbursed_qty === 0
            // นับเฉพาะที่ผู้รับยืนยันแล้ว เพราะ received_qty เปลี่ยนตามผลตรวจของคลังได้โดยยังไม่หักเงิน
            || $this->confirmedReceiptQtyFor((int) $i->id) + (int) $i->shortage_qty >= (int) $i->disbursed_qty);
    }

    public function awaitsReceiptConfirmation(): bool
    {
        if (in_array($this->discrepancy_status, ['open', 'reported'], true)) {
            return false;
        }

        return $this->status === 'disbursed'
            || ($this->status === 'partially_disbursed' && !$this->isIssuedStockReceived());
    }

    public function hasOpenDiscrepancy(): bool
    {
        return in_array($this->discrepancy_status, ['open', 'reported'], true);
    }

    /** ผู้เบิกแจ้งของขาดหรือผิดแล้ว แต่คลังยังไม่ตรวจและยืนยันจำนวน */
    public function needsDiscrepancyCheck(): bool
    {
        return $this->hasOpenDiscrepancy() && $this->discrepancy_checked_at === null;
    }

    public function chargeableAmount(): float
    {
        return round((float) $this->items->sum(
            fn ($i) => $this->isLineChargeable($i) ? ($this->chargeableQtyFor($i) * (float) $i->unit_price) : 0.0
        ), 2);
    }

    /** การเงินตรวจยอดและเลือกงวดของของที่จ่ายล่าสุดแล้ว */
    public function isPayrollVerifiedByFinance(): bool
    {
        return $this->payroll_notified_at !== null && trim((string) $this->payroll_period) !== '';
    }

    /** ใบนี้รอการเงินตรวจยอดหักเงินเดือน ใช้เงื่อนไขเดียวกับคิวงานและตัวกรอง */
    public function canFinanceVerifyPayroll(): bool
    {
        return $this->exists && static::whereKey($this->id)->awaitingFinancePayroll()->exists();
    }

    /**
     * WPF-07: จ่ายของคิดเงินแล้วแต่การเงินยังไม่ตรวจยอด และยังมียอดที่ยังไม่ได้หัก
     * ใบที่แจ้งของขาดค้างอยู่ต้องรอคลังแก้ก่อน เพราะยอดยังเปลี่ยนได้
     */
    public function scopeAwaitingFinancePayroll($query)
    {
        return $query->whereIn('status', ['disbursed', 'partially_disbursed', 'completed'])
            ->where('payment_method', '!=', self::PAYMENT_CASH)
            ->whereIn('payroll_deduction_status', ['pending_deduction', 'partially_deducted'])
            ->where(fn ($q) => $q->where('billing_type', '!=', 'no_charge')->orWhereNull('billing_type'))
            ->where(fn ($q) => $q->whereNull('payroll_notified_at')->orWhereNull('payroll_period')->orWhere('payroll_period', ''))
            ->where(fn ($q) => $q->whereNull('discrepancy_status')->orWhereNotIn('discrepancy_status', ['open', 'reported']))
            ->where(fn ($q) => $q
                ->whereHas('receipts', fn ($r) => $r->where('amount', '>', 0)->whereNull('charge_date'))
                ->orWhereHas('items', fn ($i) => $i
                    ->where(fn ($c) => $c->where('is_chargeable', true)->orWhereNull('is_chargeable'))
                    ->whereRaw('COALESCE(disbursed_qty, 0) - COALESCE(shortage_qty, 0) > (SELECT COALESCE(SUM(ri.quantity), 0) FROM stock_requisition_receipt_items ri WHERE ri.stock_requisition_item_id = stock_requisition_items.id)')));
    }

    public static function generateRequisitionNo(int $parentId): string
    {
        $prefix = 'REQ-' . (date('Y') + 543) . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('requisition_no', $prefix, $parentId), 5, '0', STR_PAD_LEFT);
    }
}
