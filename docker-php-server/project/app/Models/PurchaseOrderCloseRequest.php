<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderCloseRequest extends Model
{
    protected $fillable = [
        'parent_id',
        'purchase_order_id',
        'reason',
        'status',
        'requested_by',
        'requested_at',
        'head_approved_by',
        'head_approved_at',
        'head_note',
        'executive_approved_by',
        'executive_approved_at',
        'executive_note',
        'rejected_by',
        'rejected_at',
        'reject_reason',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'purchase_order_id' => 'integer',
        'requested_by' => 'integer',
        'requested_at' => 'datetime',
        'head_approved_by' => 'integer',
        'head_approved_at' => 'datetime',
        'executive_approved_by' => 'integer',
        'executive_approved_at' => 'datetime',
        'rejected_by' => 'integer',
        'rejected_at' => 'datetime',
    ];

    public static array $statuses = [
        'pending_head' => 'รอหัวหน้าคลังอนุมัติ',
        'pending_executive' => 'รอผู้บริหารอนุมัติ',
        'approved' => 'อนุมัติปิดใบสั่งซื้อแล้ว',
        'rejected' => 'ไม่อนุมัติปิดใบสั่งซื้อ',
        'cancelled' => 'ยกเลิกคำขอปิด',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function headApprover()
    {
        return $this->belongsTo(User::class, 'head_approved_by');
    }

    public function executiveApprover()
    {
        return $this->belongsTo(User::class, 'executive_approved_by');
    }

    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending_head', 'pending_executive'], true);
    }
}
