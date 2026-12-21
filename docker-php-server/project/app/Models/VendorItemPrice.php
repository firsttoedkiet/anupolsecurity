<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VendorItemPrice extends Model
{
    protected $fillable = [
        'parent_id',
        'vendor_id',
        'stock_item_id',
        'unit_price',
        'effective_date',
        'purchase_order_id',
        'note',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'vendor_id' => 'integer',
        'stock_item_id' => 'integer',
        'unit_price' => 'decimal:2',
        'effective_date' => 'date',
        'purchase_order_id' => 'integer',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }
}
