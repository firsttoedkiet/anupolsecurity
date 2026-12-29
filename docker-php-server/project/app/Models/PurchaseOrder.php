<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\HasRunningNumber;
use App\Models\Concerns\RecordsApprovalDecisions;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use AuditableChanges, HasRunningNumber, RecordsApprovalDecisions, Voidable;

    protected static array $runningNumbers = ['document_no' => 'generateDocumentNo', 'reference_no' => 'generateReferenceNo'];

    protected $fillable = [
        'document_no',
        'reference_no',
        'to',
        'supplier_tax_id',
        'store_address',
        'store_phone',
        'order_date',
        'is_vat_applicable',
        'delivery_date',
        'delivery_location',
        'payment_terms',
        'payment_term_type',
        'credit_days',
        'notes',
        'proposer',
        'status',
        'signed_attachment',
        'order_approver_signature',
        'head_approved_by',
        'head_approved_at',
        'head_approver_signature',
        'executive_approved_by',
        'executive_approved_at',
        'executive_approver_signature',
        'reject_reason',
        'cancel_reason',
        'cancelled_by',
        'cancelled_at',
        'closed_reason',
        'closed_by',
        'closed_at',
        'is_emergency',
        'emergency_reason',
        'emergency_requested_at',
        'emergency_overdue_notified_at',
        'sent_to_vendor_by',
        'sent_to_vendor_at',
        'purchase_request_id',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivery_date' => 'date',
        'is_vat_applicable' => 'boolean',
        'cancelled_at' => 'datetime',
        'closed_at' => 'datetime',
        'closed_by' => 'integer',
        'head_approved_at' => 'datetime',
        'executive_approved_at' => 'datetime',
        'emergency_requested_at' => 'datetime',
        'emergency_approved_at' => 'datetime',
        'sent_to_vendor_at' => 'datetime',
        'emergency_overdue_notified_at' => 'datetime',
        'credit_days' => 'integer',
    ];

    public static $paymentTermTypes = [
        'credit' => 'เครดิต (วางบิล)',
        'cod' => 'ชำระเมื่อรับสินค้า (COD)',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอหัวหน้าคลังอนุมัติ',
        'pending_executive_approval' => 'รอผู้บริหารอนุมัติ',
        'approved' => 'อนุมัติแล้ว (รอคลังส่งผู้ขาย)',
        'emergency_pending_approval' => 'รอการอนุมัติย้อนหลัง',
        'submitted' => 'ส่งแล้ว',
        'closed' => 'ปิดใบสั่งซื้อ',
        'rejected' => 'ปฏิเสธ',
        'cancelled' => 'ยกเลิก',
    ];

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function headApprover()
    {
        return $this->belongsTo(User::class, 'head_approved_by');
    }

    public function closeRequests()
    {
        return $this->hasMany(PurchaseOrderCloseRequest::class)->orderByDesc('id');
    }

    public function pendingCloseRequest(): ?PurchaseOrderCloseRequest
    {
        if ($this->relationLoaded('closeRequests')) {
            return $this->closeRequests->first(fn ($r) => $r->isPending());
        }

        return $this->closeRequests()->whereIn('status', ['pending_head', 'pending_executive'])->first();
    }

    public function emergencyOverdueDays(): int
    {
        if ($this->status !== 'emergency_pending_approval' || !$this->is_emergency || !empty($this->emergency_approved_by)) {
            return 0;
        }
        $requestedAt = $this->emergency_requested_at ?? $this->created_at;
        if (!$requestedAt) {
            return 0;
        }
        $limit = \App\Support\WarehousePolicySettings::emergencyPoApprovalDays((int) $this->parent_id);
        $elapsed = (int) \Carbon\Carbon::parse($requestedAt)->timezone('Asia/Bangkok')->startOfDay()
            ->diffInDays(now()->timezone('Asia/Bangkok')->startOfDay(), false);

        return max(0, $elapsed - $limit);
    }

    public function executiveApprover()
    {
        return $this->belongsTo(User::class, 'executive_approved_by');
    }

    public function sentToVendorBy()
    {
        return $this->belongsTo(User::class, 'sent_to_vendor_by');
    }

    public function orderApproverSigner()
    {
        return $this->belongsTo(User::class, 'order_approver_signed_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getSubTotalAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->quantity * $i->unit_price);
    }

    public function getVatAmountAttribute(): float
    {
        if (!$this->is_vat_applicable) {
            return 0.0;
        }
        $rate = (float) config('vat.rate', 0.07);

        return round($this->sub_total * $rate, 2);
    }

    public function getNetAmountAttribute(): float
    {
        return round($this->sub_total + $this->vat_amount, 2);
    }

    /** เรียงตามยอดรวม VAT ที่แสดงในรายการ (คำนวณจากรายการสินค้า ไม่มีคอลัมน์ในตาราง) สูตรตรงกับ net_amount */
    public function scopeOrderByNetAmount($query, string $dir = 'desc')
    {
        $dir = $dir === 'asc' ? 'asc' : 'desc';
        $subTotal = '(select coalesce(sum(i.quantity * i.unit_price), 0) from purchase_order_items i where i.purchase_order_id = purchase_orders.id)';

        return $query
            ->orderByRaw("round({$subTotal} * if(purchase_orders.is_vat_applicable, ?, 1), 2) {$dir}", [1 + (float) config('vat.rate', 0.07)])
            ->orderBy('purchase_orders.id', $dir);
    }

    public static function generateDocumentNo(int $parentId): string
    {
        $prefix = 'FM-PC-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('document_no', $prefix, $parentId), 2, '0', STR_PAD_LEFT);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        $prefix = 'POPC-' . date('m') . '-';

        return $prefix . str_pad((string) static::nextRunningNumber('reference_no', $prefix, $parentId), 4, '0', STR_PAD_LEFT);
    }

    /**
     * ตรวจสอบว่า PO รับของครบทุกรายการแล้วหรือยัง
     */
    public function isFullyReceived(): bool
    {
        if ($this->items->isEmpty()) {
            return false;
        }
        $receivedByPoItem = GoodsReceiptItem::getReceivedByPoItem($this->id);
        foreach ($this->items as $item) {
            $received = (float) ($receivedByPoItem[$item->id] ?? 0);
            if ($received < (float) $item->quantity) {
                return false;
            }
        }
        return true;
    }
}
