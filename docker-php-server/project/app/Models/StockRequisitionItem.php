<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockRequisitionItem extends Model
{
    protected $fillable = [
        'stock_requisition_id',
        'stock_item_id',
        'contract_equipment_item_id',
        'quantity',
        'disbursed_qty',
        'received_qty',
        'shortage_qty',
        'unit',
        'unit_price',
        'is_chargeable',
        'unit_cost_snapshot',
        'remark',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'disbursed_qty' => 'integer',
        'received_qty' => 'integer',
        'shortage_qty' => 'integer',
        'unit_price' => 'decimal:2',
        'is_chargeable' => 'boolean',
        'unit_cost_snapshot' => 'decimal:2',
    ];

    public function stockRequisition()
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function contractEquipmentItem()
    {
        return $this->belongsTo(ContractEquipmentItem::class);
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
