<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'type',
        'stock_condition',
        'address',
        'is_active',
        'parent_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static $types = [
        'center' => 'ศูนย์กลาง',
        'client_site' => 'Site ลูกค้า',
    ];

    public static $stockConditions = [
        'new' => 'คลังสินค้ามือหนึ่ง',
        'second_hand' => 'คลังสินค้ามือสอง',
        'mixed' => 'คลังรวม',
    ];

    public function scopeCondition($query, string $condition)
    {
        return $query->where('stock_condition', $condition);
    }

    /** คลังที่เก็บสินค้าสภาพนี้ได้ รวมคลังรวมที่ใช้ช่วงเปลี่ยนผ่าน */
    public function scopeAccepting($query, string $condition)
    {
        return $query->whereIn('stock_condition', [$condition, 'mixed']);
    }

    public function accepts(string $condition): bool
    {
        return in_array($this->stock_condition ?? 'new', [$condition, 'mixed'], true);
    }

    public static function forDropdown(?int $parentId = null, ?string $condition = null)
    {
        $pid = $parentId ?? (function_exists('parentId') ? parentId() : 0);
        return static::where('parent_id', $pid)
            ->where('is_active', true)
            ->when($condition, fn ($q) => $q->accepting($condition))
            ->orderBy('name')
            ->get()
            ->pluck('name', 'id')
            ->toArray();
    }

    public static function generateCode(int $parentId): string
    {
        $count = static::where('parent_id', $parentId)->count();
        $next = $count + 1;
        return 'WH-' . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    public function stockItems()
    {
        return $this->hasMany(StockItem::class);
    }
}
