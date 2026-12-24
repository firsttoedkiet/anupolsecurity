<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRequisition extends Model
{
    protected $fillable = [
        'requisition_no',
        'requester_id',
        'requester_name',
        'requester_position',
        'requester_affiliation',
        'purpose',
        'purpose_other',
        'warehouse_id',
        'client_location_id',
        'security_employment_contract_id',
        'site_survey_info_id',
        'requisition_date',
        'status',
        'approved_by',
        'approved_at',
        'disbursed_by',
        'disbursed_at',
        'received_by',
        'received_at',
        'recorded_by',
        'recorded_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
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
        'created_by',
    ];

    protected $casts = [
        'requisition_date' => 'date',
        'approved_at' => 'datetime',
        'disbursed_at' => 'datetime',
        'received_at' => 'datetime',
        'recorded_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public static $purposes = [
        'operational' => 'สำหรับใช้ในการปฏิบัติงาน',
        'new_unit' => 'สำหรับเปิดหน่วยงาน',
        'replacement' => 'สำหรับทดแทนการชำรุดและเสื่อมสภาพ',
        'other' => 'อื่นๆ',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'submitted' => 'รอเอกสารแนบ',
        'approved' => 'อนุมัติแล้ว',
        'disbursed' => 'จ่ายแล้ว',
        'completed' => 'รับแล้ว',
    ];

    /** @return list<string> */
    public static function editableStatuses(): array
    {
        return ['draft', 'submitted', 'approved'];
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
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        $year = date('Y') + 543; // พ.ศ.
        return 'REQ-' . $year . '-' . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
