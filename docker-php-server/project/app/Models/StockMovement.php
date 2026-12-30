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
        'unit_sale_price',
        'total_sale_amount',
        'counterparty_name',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_sale_price' => 'decimal:2',
        'total_sale_amount' => 'decimal:2',
    ];

    public static $types = [
        'receive' => 'รับเข้า',
        'issue' => 'จ่ายออก',
        'transfer' => 'โอนระหว่างคลัง',
        'sell' => 'ขายออก',
        'dispose' => 'ตัดจำหน่าย',
        'adjustment' => 'ปรับยอดตรวจนับ',
    ];

    /** ประเภทที่ทำให้ยอดของสินค้าต้นทางลดลงโดยไม่ไปคลังอื่น */
    public const OUTBOUND_TYPES = ['issue', 'sell', 'dispose'];

    /** ประเภทที่บันทึกด้วยมือได้ (ปรับยอดมาจากใบตรวจนับเท่านั้น) */
    public static function manualTypes(): array
    {
        return array_diff_key(self::$types, ['adjustment' => true]);
    }

    public function badgeClass(): string
    {
        return match ($this->type) {
            'receive' => 'bg-success',
            'issue' => 'bg-warning',
            'sell' => 'bg-primary',
            'dispose' => 'bg-danger',
            default => 'bg-info',
        };
    }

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

    /**
     * ข้อความแสดง "ต้นทาง" ให้สื่อความหมายตรงกับประเภทการเคลื่อนไหว
     */
    public function originLabel(): string
    {
        if ($this->type === 'receive') {
            $vendor = trim((string) ($this->goodsReceipt?->purchaseOrder?->to ?? ''));
            if ($vendor !== '') {
                return $vendor;
            }
            if (($this->reference_type ?? null) === 'uniform_return' || str_starts_with((string) ($this->reference ?? ''), 'URN')) {
                return __('รับคืนชุดมือสอง');
            }

            return __('รับเข้าคลัง (ภายนอก/ปรับเพิ่ม)');
        }

        return $this->stockItem?->warehouse?->name ?? '—';
    }

    /**
     * ข้อความแสดง "ปลายทาง" ให้สื่อความหมายตรงกับประเภทการเคลื่อนไหว
     */
    public function destinationLabel(): string
    {
        if ($this->type === 'transfer') {
            return $this->toWarehouse?->name ?? '—';
        }

        if ($this->type === 'receive' || $this->type === 'adjustment') {
            return $this->stockItem?->warehouse?->name ?? '—';
        }

        if ($this->type === 'issue') {
            $req = $this->stockRequisition;
            if ($req !== null) {
                $name = trim((string) ($req->requester_name ?: ($req->requester?->name ?? '')));
                $affiliation = trim((string) ($req->requester_affiliation ?? ''));
                $parts = array_values(array_filter([$name, $affiliation], fn (string $v) => $v !== ''));
                if ($parts !== []) {
                    return implode(' — ', $parts);
                }

                return __('ผู้ขอเบิก');
            }

            return __('เบิกใช้งาน/จ่ายออก');
        }

        if ($this->type === 'sell' || $this->type === 'dispose') {
            $name = trim((string) $this->counterparty_name);

            return $name !== '' ? $name : ($this->type === 'sell' ? __('ผู้ซื้อทั่วไป') : __('ตัดจำหน่าย'));
        }

        return $this->toWarehouse?->name ?? '—';
    }
}
