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

    protected $fillable = [
        'requisition_no',
        'requester_id',
        'requester_name',
        'requester_position',
        'requester_affiliation',
        'purpose',
        'purpose_other',
        'delivery_method',
        'allow_partial_issue',
        'warehouse_id',
        'client_location_id',
        'security_employment_contract_id',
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
        $this->requires_executive_approval = false;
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
        return $this->status === 'draft' && (int) $this->security_employment_contract_id > 0;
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
        return in_array($this->status, self::editableStatuses(), true);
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
        $this->is_payroll_deductible = $anyChargeable;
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
