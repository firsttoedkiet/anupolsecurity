<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_code',
        'category_id',
        'name',
        'type',
        'size',
        'quantity',
        'unit_price',
        'selling_price',
        'description',
        'brand_model',
        'image',
        'parent_id',
        'warehouse_id',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
    ];

    public static $types = [
        'reusable' => 'ใช้ซ้ำได้',
        'consumable' => 'ใช้แล้วหมด',
    ];

    public function category()
    {
        return $this->belongsTo(StockCategory::class, 'category_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public static function generateEquipmentCode(int $parentId): string
    {
        $maxSeq = static::query()
            ->where('parent_id', $parentId)
            ->where('equipment_code', 'like', 'EQ-%')
            ->pluck('equipment_code')
            ->map(static function ($code): int {
                $code = (string) $code;

                return preg_match('/^EQ-(\d+)$/', $code, $m) ? (int) $m[1] : 0;
            })
            ->max() ?? 0;

        $next = $maxSeq + 1;

        return 'EQ-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function totalValue(): float
    {
        return (float) ($this->quantity * $this->unit_price);
    }
}
