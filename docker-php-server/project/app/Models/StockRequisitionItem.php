<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRequisitionItem extends Model
{
    protected $fillable = [
        'stock_requisition_id',
        'stock_item_id',
        'quantity',
        'unit',
        'unit_price',
        'remark',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function stockRequisition()
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
