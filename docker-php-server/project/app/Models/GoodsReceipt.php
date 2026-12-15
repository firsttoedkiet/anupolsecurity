<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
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
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();
        $running = $count + 1;
        return 'GRPC-' . $month . '-' . str_pad((string) $running, 4, '0', STR_PAD_LEFT);
    }
}
