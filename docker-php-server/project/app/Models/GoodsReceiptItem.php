<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReceiptItem extends Model
{
    protected $fillable = [
        'goods_receipt_id',
        'purchase_order_item_id',
        'stock_item_id',
        'item_name',
        'unit',
        'order_quantity',
        'received_quantity',
        'quarantine_qty',
        'inspection_status',
        'unit_price',
        'notes',
    ];

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function purchaseOrderItem()
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    /** จำนวนที่ผู้ขายยังไม่ส่งในใบรับนี้ ไม่รวมของที่ส่งแล้วแต่ไม่ผ่านตรวจ */
    public function undeliveredQty(): float
    {
        return max(0, (float) $this->backorder_qty - (float) $this->claim_qty - (float) $this->quarantine_qty);
    }

    public function getAmountAttribute(): float
    {
        return (float) ($this->received_quantity * $this->unit_price);
    }

    /**
     * จำนวนที่รับแล้วต่อรายการ PO (จาก GR ที่ยืนยันแล้ว)
     */
    public static function getReceivedByPoItem(int $purchaseOrderId): array
    {
        return static::whereHas('goodsReceipt', fn ($q) => $q->where('purchase_order_id', $purchaseOrderId)->where('status', 'received'))
            ->whereNotNull('purchase_order_item_id')
            ->selectRaw('purchase_order_item_id, SUM(received_quantity) as total')
            ->groupBy('purchase_order_item_id')
            ->pluck('total', 'purchase_order_item_id')
            ->toArray();
    }
}
