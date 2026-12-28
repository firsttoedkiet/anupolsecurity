<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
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
        'credit_days' => 'integer',
    ];

    public static $paymentTermTypes = [
        'credit' => 'เครดิต (วางบิล / AP)',
        'cod' => 'ชำระเมื่อรับสินค้า (COD)',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอเอกสารที่เซ็นแล้ว',
        'pending_executive_approval' => 'รอผู้บริหารอนุมัติ',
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

    public static function generateDocumentNo(int $parentId): string
    {
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();
        $running = $count + 1;
        return 'FM-PC-' . $month . '-' . str_pad((string) $running, 2, '0', STR_PAD_LEFT);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();
        $running = $count + 1;
        return 'POPC-' . $month . '-' . str_pad((string) $running, 4, '0', STR_PAD_LEFT);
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
