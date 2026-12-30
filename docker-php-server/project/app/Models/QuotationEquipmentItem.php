<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * อุปกรณ์ในใบเสนอราคา
 *
 * unit_price / total_price คือราคาขาย แสดงบนเอกสารลูกค้าได้
 * cost_unit_price / cost_total_price คือต้นทุนภายใน ห้ามแสดงบนเอกสารลูกค้า
 */
class QuotationEquipmentItem extends Model
{
    public const TYPE_SITE = 'site';

    public const TYPE_PERSONAL = 'personal';

    protected $fillable = [
        'quotation_id',
        'stock_item_id',
        'equipment_type',
        'item_name',
        'quantity',
        'unit',
        'unit_price',
        'total_price',
        'cost_unit_price',
        'cost_total_price',
        'remarks',
        'sort_order',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
        'cost_unit_price' => 'decimal:2',
        'cost_total_price' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    /**
     * แยกข้อความจำนวนแบบเดิม เช่น "4 ชุด" เป็น [4, 'ชุด'] ส่วน "ตาม TOR กำหนด" เป็น [0, 'ตาม TOR กำหนด']
     *
     * @return array{0: int, 1: string}
     */
    public static function parseQuantityText(string $text): array
    {
        $text = trim($text);
        if (preg_match('/^([\d,]+)\s*(.*)$/u', $text, $m)) {
            return [(int) str_replace(',', '', $m[1]), mb_substr(trim($m[2]) ?: 'ชิ้น', 0, 50)];
        }

        return [0, mb_substr($text, 0, 50)];
    }

    /** จำนวน 0 คือรายการที่ระบุจำนวนเป็นข้อความ เช่น "ตาม TOR กำหนด" ซึ่งเก็บไว้ในช่องหน่วย */
    public function hasNumericQuantity(): bool
    {
        return (int) $this->quantity > 0;
    }

    public function quantityText(): string
    {
        return $this->hasNumericQuantity() ? number_format((int) $this->quantity) . ' ' . $this->unit : (string) $this->unit;
    }

    /** @return array<string, string> */
    public static function typeLabels(): array
    {
        return [
            self::TYPE_SITE => __('อุปกรณ์หน้างาน'),
            self::TYPE_PERSONAL => __('อุปกรณ์ประจำตัว'),
        ];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class);
    }
}
