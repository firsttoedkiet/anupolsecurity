<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use AuditableChanges, Voidable;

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
        'notes',
        'proposer',
        'status',
        'signed_attachment',
        'order_approver_signature',
        'reject_reason',
        'purchase_request_id',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'order_date' => 'date',
        'delivery_date' => 'date',
        'is_vat_applicable' => 'boolean',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'pending' => 'รอเอกสารที่เซ็นแล้ว',
        'submitted' => 'ส่งแล้ว',
        'rejected' => 'ปฏิเสธ',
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
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $prefix = 'FM-PC-' . date('m') . '-';

            $values = static::where('parent_id', $parentId)
                ->where('document_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('document_no');

            $max = 0;
            foreach ($values as $value) {
                if (preg_match('#^' . preg_quote($prefix, '#') . '(\d+)$#', (string) $value, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }

            return $prefix . str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
        }, 3);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $prefix = 'POPC-' . date('m') . '-';

            $values = static::where('parent_id', $parentId)
                ->where('reference_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->pluck('reference_no');

            $max = 0;
            foreach ($values as $value) {
                if (preg_match('#^' . preg_quote($prefix, '#') . '(\d+)$#', (string) $value, $m)) {
                    $max = max($max, (int) $m[1]);
                }
            }

            return $prefix . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
        }, 3);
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
