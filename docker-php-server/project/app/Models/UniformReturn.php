<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UniformReturn extends Model
{
    protected $fillable = [
        'parent_id',
        'return_no',
        'guard_user_id',
        'stock_item_id',
        'second_hand_stock_item_id',
        'quantity',
        'months_worked',
        'original_price',
        'refund_rate',
        'refund_amount',
        'resale_price',
        'accounting_status',
        'returned_at',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'guard_user_id' => 'integer',
        'stock_item_id' => 'integer',
        'second_hand_stock_item_id' => 'integer',
        'quantity' => 'integer',
        'months_worked' => 'integer',
        'original_price' => 'decimal:2',
        'refund_rate' => 'decimal:4',
        'refund_amount' => 'decimal:2',
        'resale_price' => 'decimal:2',
        'returned_at' => 'date',
        'created_by' => 'integer',
    ];

    public static $accountingStatuses = [
        'pending_accounting' => 'รอส่งบัญชี',
        'settled' => 'ส่งบัญชี/เคลียร์ยอดแล้ว',
    ];

    public function guardUser()
    {
        return $this->belongsTo(User::class, 'guard_user_id');
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }

    public function secondHandStockItem()
    {
        return $this->belongsTo(StockItem::class, 'second_hand_stock_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateReturnNo(int $parentId): string
    {
        $month = date('m');
        $count = static::where('parent_id', $parentId)
            ->whereMonth('created_at', (int) $month)
            ->whereYear('created_at', date('Y'))
            ->count();

        return 'URN-' . $month . '-' . str_pad((string) ($count + 1), 4, '0', STR_PAD_LEFT);
    }
}
