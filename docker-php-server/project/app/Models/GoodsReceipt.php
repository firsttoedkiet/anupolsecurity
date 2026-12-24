<?php

namespace App\Models;

use App\Models\Concerns\AuditableChanges;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use AuditableChanges, Voidable;

    protected $fillable = [
        'reference_no',
        'purchase_order_id',
        'receipt_date',
        'received_by',
        'warehouse_id',
        'notes',
        'status',
        'signed_attachment',
        'receiver_signature',
        'parent_id',
        'created_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
    ];

    public static $statuses = [
        'draft' => 'แบบร่าง',
        'received' => 'รับของแล้ว',
    ];

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function getTotalReceivedAttribute(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->received_quantity * $i->unit_price);
    }

    public static function generateReferenceNo(int $parentId): string
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($parentId) {
            $prefix = 'GRPC-' . date('m') . '-';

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
