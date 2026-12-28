<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Models\Concerns\AuditableChanges;

class StockMovement extends Model
{
    use AuditableChanges;
    protected $fillable = [
        'type',
        'stock_item_id',
        'quantity',
        'to_warehouse_id',
        'to_stock_item_id',
        'note',
        'reference',
        'parent_id',
        'created_by',
        'stock_requisition_id',
        'goods_receipt_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public static $types = [
        'receive' => 'รับเข้า',
        'issue' => 'จ่ายออก',
        'transfer' => 'โอนระหว่างคลัง',
        'adjustment' => 'ปรับยอดตรวจนับ',
    ];

    public function stockItem()
    {
        return $this->belongsTo(StockItem::class);
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function toStockItem()
    {
        return $this->belongsTo(StockItem::class, 'to_stock_item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function stockRequisition()
    {
        return $this->belongsTo(StockRequisition::class);
    }

    public function goodsReceipt()
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    /**
     * ตรวจสอบว่ารายการเคลื่อนไหวสามารถแก้ไข/ลบด้วยมือได้หรือไม่
     */
    public function isManualEditable(): bool
    {
        return $this->goods_receipt_id === null
            && $this->stock_requisition_id === null
            && $this->type !== 'adjustment'
            && $this->reference_type !== 'stock_count';
    }

    /**
     * รายการที่บันทึกจากหน้าระบบด้วยมือ (แก้ไข/ลบได้ ไม่ผูกใบรับหรือใบเบิก)
     */
    public function getIsStandaloneManualAttribute(): bool
    {
        return $this->isManualEditable();
    }
}
