<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\HasRunningNumber;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    use AuditableChanges, HasRunningNumber, RecordsApprovalDecisions, Voidable;

    protected static array $runningNumbers = ['document_no' => 'generateDocumentNo', 'reference_no' => 'generateReferenceNo'];

    protected $fillable = [
        'document_no',
        'reference_no',
        'department',
        'requester_id',
        'stock_requisition_id',
        'requester_name',
        'request_date',
        'purchase_reason',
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
        'preparer_signed_at' => 'datetime',
        'reviewer_signed_at' => 'datetime',
        'approver_signed_at' => 'datetime',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอหัวหน้าคลังอนุมัติ',
        'submitted' => 'อนุมัติแล้ว',
        'rejected' => 'ส่งกลับแก้ไข',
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

    public function preparerSigner()
    {
        return $this->belongsTo(User::class, 'preparer_signed_by');
    }

    public function reviewerSigner()
    {
        return $this->belongsTo(User::class, 'reviewer_signed_by');
    }

    public function approverSigner()
    {
        return $this->belongsTo(User::class, 'approver_signed_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** ผู้สร้างใบหรือผู้ขอซื้อ อนุมัติหรือส่งกลับใบของตนเองไม่ได้ */
    public function isMaker(int $userId): bool
    {
        return in_array($userId, [(int) $this->created_by, (int) $this->requester_id], true);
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

    /** เรียงตามยอดรวม VAT ที่แสดงในรายการ (คำนวณจากรายการสินค้า ไม่มีคอลัมน์ในตาราง) สูตรตรงกับ grand_total */
    public function scopeOrderByGrandTotal($query, string $dir = 'desc')
    {
        $dir = $dir === 'asc' ? 'asc' : 'desc';
        $subTotal = '(select coalesce(sum(i.quantity * i.unit_price), 0) from purchase_request_items i where i.purchase_request_id = purchase_requests.id)';

        return $query
            ->orderByRaw("round({$subTotal} * if(purchase_requests.is_vat_applicable, ?, 1), 2) {$dir}", [1 + (float) config('vat.rate', 0.07)])
            ->orderBy('purchase_requests.id', $dir);
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $prefix = 'FM-PC-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('document_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        $prefix = 'PRPC-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('reference_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }
}
