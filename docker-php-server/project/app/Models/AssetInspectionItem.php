<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetInspectionItem extends Model
{
    protected $fillable = [
        'asset_inspection_id',
        'stock_item_id',
        'quantity_normal',
        'quantity_damaged',
        'quantity_repair',
        'quantity_disposed',
        'notes',
    ];

    protected $casts = [
        'quantity_normal' => 'integer',
        'quantity_damaged' => 'integer',
        'quantity_repair' => 'integer',
        'quantity_disposed' => 'integer',
    ];

    public function assetInspection()
    {
        return $this->belongsTo(AssetInspection::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function getQuantityRemainingAttribute(): int
    {
        return max(0, $this->quantity_normal + $this->quantity_damaged + $this->quantity_repair);
    }

    public function getQuantityTotalAttribute(): int
    {
        return $this->quantity_normal + $this->quantity_damaged + $this->quantity_repair + $this->quantity_disposed;
    }
}
