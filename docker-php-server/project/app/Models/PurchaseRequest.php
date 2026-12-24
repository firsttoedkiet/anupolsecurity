<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    protected $fillable = [
        'document_no',
        'reference_no',
        'department',
        'requester_id',
        'stock_requisition_id',
        'requester_name',
        'request_date',
        'is_vat_applicable',
        'status',
        'signed_attachment',
        'preparer_signature',
        'reviewer_signature',
        'approver_signature',
        'reject_reason',
        'cancel_reason',
        'cancelled_by',
        'cancelled_at',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'is_vat_applicable' => 'boolean',
        'cancelled_at' => 'datetime',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอเอกสารที่เซ็นแล้ว',
        'submitted' => 'ส่งแล้ว',
        'rejected' => 'ปฏิเสธ',
        'cancelled' => 'ยกเลิก',
    ];

    public function stockRequisition()
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    public function getVatAmountAttribute(): float
    {
        if (!$this->is_vat_applicable) {
            return 0.0;
        }
        $rate = (float) config('vat.rate', 0.07);

        return round($this->total_amount * $rate, 2);
    }

    public function getGrandTotalAttribute(): float
    {
        return round($this->total_amount + $this->vat_amount, 2);
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();
        $running = $count + 1;
        return 'FM-PC-' . $month . '-' . str_pad((string) $running, 4, '0', STR_PAD_LEFT);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();
        $running = $count + 1;
        return 'PRPC-' . $month . '-' . str_pad((string) $running, 4, '0', STR_PAD_LEFT);
    }
}
