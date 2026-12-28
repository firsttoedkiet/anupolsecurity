<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequest extends Model
{
    use AuditableChanges, Voidable;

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

            return $prefix . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
        }, 3);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $prefix = 'PRPC-' . date('m') . '-';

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
}
