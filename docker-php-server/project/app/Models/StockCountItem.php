<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCountItem extends Model
{
    protected $fillable = [
        'stock_count_id',
        'stock_item_id',
        'item_condition',
        'system_qty',
        'counted_qty',
        'diff_qty',
        'proposed_adjust_qty',
        'adjustment_reason',
        'lot_no',
        'unit_cost',
        'variance_value',
    ];

    protected $casts = [
        'stock_count_id' => 'integer',
        'stock_item_id' => 'integer',
        'system_qty' => 'integer',
        'counted_qty' => 'integer',
        'diff_qty' => 'integer',
        'proposed_adjust_qty' => 'integer',
        'unit_cost' => 'decimal:2',
        'variance_value' => 'decimal:2',
    ];

    public function stockCount()
    {
        return $this->belongsTo(StockCount::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }
}
