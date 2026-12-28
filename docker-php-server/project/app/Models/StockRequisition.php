<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class StockRequisition extends Model
{
    use AuditableChanges, Voidable;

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
        'head_approved_by',
        'head_approved_at',
        'head_signature',
        'requires_executive_approval',
        'executive_threshold_amount',
        'executive_approved_by',
        'executive_approved_at',
        'executive_signature',
        'billing_type',
        'payroll_deduction_status',
        'disbursed_by',
        'disbursed_at',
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
        'total_cost_amount',
        'total_profit_amount',
        'created_by',
    ];

    protected $casts = [
        'requisition_date' => 'date',
        'approved_at' => 'datetime',
        'head_approved_at' => 'datetime',
        'executive_approved_at' => 'datetime',
        'requires_executive_approval' => 'boolean',
        'executive_threshold_amount' => 'decimal:2',
        'discrepancy_received_items' => 'array',
        'discrepancy_notified_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'received_at' => 'datetime',
        'recorded_at' => 'datetime',
        'rejected_at' => 'datetime',
        'allow_partial_issue' => 'boolean',
        'discrepancy_reported_at' => 'datetime',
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
        'submitted' => 'รอเอกสารแนบ',
        'pending_executive_approval' => 'รอผู้บริหารอนุมัติ',
        'approved' => 'อนุมัติแล้ว',
        'partially_disbursed' => 'จ่ายบางส่วนแล้ว',
        'disbursed' => 'จ่ายแล้ว',
        'completed' => 'รับแล้ว',
        'rejected' => 'ไม่อนุมัติ/ส่งกลับแก้ไข',
    ];

    public static $billingTypes = [
        'chargeable' => 'หักเงินเดือน / คิดค่าใช้จ่าย',
        'no_charge' => 'ไม่คิดค่าใช้จ่าย (สวัสดิการ/หน้างาน)',
    ];

    public static $payrollDeductionStatuses = [
        'none' => 'ไม่มีการหักเงินเดือน',
        'pending_deduction' => 'รอหักเงินเดือน',
        'deducted' => 'หักเงินเดือนแล้ว',
    ];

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
        return in_array($this->status, self::editableStatuses(), true);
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

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    public static function generateRequisitionNo(int $parentId): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $year = date('Y') + 543; // พ.ศ.
            $prefix = 'REQ-' . $year . '-';

            $values = static::where('parent_id', $parentId)
                ->where('requisition_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('requisition_no');

            $max = 0;
            foreach ($values as $value) {
                if (preg_match('#^' . preg_quote($prefix, '#') . '(\d+)$#', (string) $value, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }

            return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
        }, 3);
    }
}
