<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'stock_item_id',
        'item_name',
        'unit',
        'quantity',
        'unit_price',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function getAmountAttribute(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
