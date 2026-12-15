<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequestItem extends Model
{
    protected $fillable = [
        'purchase_request_id',
        'stock_item_id',
        'item_name',
        'unit',
        'quantity',
        'unit_price',
        'required_date',
    ];

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    protected $casts = [
        'required_date' => 'date',
    ];

    public function purchaseRequest()
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
