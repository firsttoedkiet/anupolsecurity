<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRequisitionReceiptItem extends Model
{
    protected $fillable = [
        'receipt_id',
        'stock_requisition_item_id',
        'quantity',
        'unit_price',
        'is_chargeable',
        'amount',
    ];

    protected $casts = [
        'receipt_id' => 'integer',
        'stock_requisition_item_id' => 'integer',
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'is_chargeable' => 'boolean',
        'amount' => 'decimal:2',
    ];

    public function receipt()
    {
        return $this->belongsTo(StockRequisitionReceipt::class, 'receipt_id');
    }

    public function requisitionItem()
    {
        return $this->belongsTo(StockRequisitionItem::class, 'stock_requisition_item_id');
    }
}
